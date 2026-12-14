<?php

namespace App\Http\Controllers;

use App\Models\Excursion;
use App\Models\Parada;
use App\Models\User;
use App\Models\Viaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ExcursionController extends Controller
{
    // ¿Puede este usuario ver la excursión?
    // Sí si es el guía, si participa (o está invitado) o si es abierta y es miembro del viaje
    private function puedeVer(Excursion $excursion, User $user): bool
    {
        if ($excursion->guia_id === $user->id) {
            return true;
        }

        if ($excursion->participantes()->whereKey($user->id)->exists()) {
            return true;
        }

        return $excursion->visibilidad === 'abierta'
            && $excursion->viaje->miembros()->whereKey($user->id)->exists();
    }

    // Pantalla de la excursión
    public function show(Request $request, Excursion $excursion)
    {
        $user = $request->user();
        abort_unless($this->puedeVer($excursion, $user), 403);

        $excursion->load(['viaje:id,titulo', 'guia:id,name', 'paradas', 'avisos']);

        $participantes = $excursion->participantes()
            ->orderBy('name')
            ->get(['users.id', 'users.name'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'estado' => $p->pivot->estado,
            ]);

        return Inertia::render('excursiones/Show', [
            'excursion' => [
                'id' => $excursion->id,
                'titulo' => $excursion->titulo,
                'descripcion' => $excursion->descripcion,
                'fecha' => $excursion->fecha->format('d/m/Y H:i'),
                'punto_encuentro' => $excursion->punto_encuentro,
                'visibilidad' => $excursion->visibilidad,
                'guia' => $excursion->guia->name,
                'viaje' => ['id' => $excursion->viaje->id, 'titulo' => $excursion->viaje->titulo],
            ],
            'paradas' => $excursion->paradas->map(fn (Parada $p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'hora' => $p->hora?->format('H:i'),
                'orden' => $p->orden,
            ]),
            'avisos' => $excursion->avisos->map(fn ($a) => [
                'id' => $a->id,
                'mensaje' => $a->mensaje,
                'fecha' => $a->created_at->format('d/m H:i'),
            ]),
            'participantes' => $participantes,
            'soy_guia' => $excursion->guia_id === $user->id,
            'mi_estado' => $participantes->firstWhere('id', $user->id)['estado'] ?? null,
        ]);
    }

    // Crear una excursión: quien la crea es el guía
    public function store(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($viaje->miembros()->whereKey($user->id)->exists(), 403);

        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'fecha' => ['required', 'date'],
            'punto_encuentro' => ['nullable', 'string', 'max:200'],
            'visibilidad' => ['required', 'in:abierta,privada'],
            'invitados' => ['array'],
            'invitados.*' => ['integer'],
        ]);

        DB::transaction(function () use ($datos, $viaje, $user) {
            $excursion = $viaje->excursiones()->create([
                'guia_id' => $user->id,
                'titulo' => $datos['titulo'],
                'descripcion' => $datos['descripcion'] ?? null,
                'fecha' => $datos['fecha'],
                'punto_encuentro' => $datos['punto_encuentro'] ?? null,
                'visibilidad' => $datos['visibilidad'],
            ]);

            // Solo se puede invitar a miembros del viaje (y no a uno mismo)
            $validos = $viaje->miembros()
                ->whereIn('users.id', $datos['invitados'] ?? [])
                ->where('users.id', '!=', $user->id)
                ->pluck('users.id');

            foreach ($validos as $id) {
                $excursion->participantes()->attach($id, [
                    'viaje_id' => $viaje->id,
                    'estado' => 'invitado',
                ]);
            }
        });

        return back();
    }

    // Apuntarse a una excursión abierta
    public function apuntarse(Request $request, Excursion $excursion)
    {
        $user = $request->user();
        abort_unless($excursion->viaje->miembros()->whereKey($user->id)->exists(), 403);
        abort_unless($excursion->visibilidad === 'abierta', 403);

        $excursion->participantes()->syncWithoutDetaching([
            $user->id => ['viaje_id' => $excursion->viaje_id, 'estado' => 'aceptado'],
        ]);

        return back();
    }

    // Aceptar o rechazar una invitación
    public function responder(Request $request, Excursion $excursion)
    {
        $datos = $request->validate([
            'estado' => ['required', 'in:aceptado,rechazado'],
        ]);

        $user = $request->user();
        abort_unless($excursion->participantes()->whereKey($user->id)->exists(), 403);

        $excursion->participantes()->updateExistingPivot($user->id, ['estado' => $datos['estado']]);

        return back();
    }

    // El guía añade una parada (va al final de la lista)
    public function agregarParada(Request $request, Excursion $excursion)
    {
        abort_unless($excursion->guia_id === $request->user()->id, 403);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'hora' => ['nullable', 'date_format:H:i'],
        ]);

        $ultimoOrden = Parada::where('excursion_id', $excursion->id)->max('orden') ?? 0;

        $excursion->paradas()->create([
            'nombre' => $datos['nombre'],
            // La hora se guarda en el mismo día de la excursión
            'hora' => isset($datos['hora'])
                ? $excursion->fecha->copy()->setTimeFromTimeString($datos['hora'])
                : null,
            'orden' => $ultimoOrden + 1,
        ]);

        return back();
    }

    // El guía borra una parada
    public function eliminarParada(Request $request, Parada $parada)
    {
        abort_unless($parada->excursion->guia_id === $request->user()->id, 403);

        $parada->delete();

        return back();
    }

    // El guía envía un aviso a la excursión
    public function enviarAviso(Request $request, Excursion $excursion)
    {
        abort_unless($excursion->guia_id === $request->user()->id, 403);

        $datos = $request->validate([
            'mensaje' => ['required', 'string', 'max:500'],
        ]);

        $excursion->avisos()->create($datos);

        return back();
    }
}
