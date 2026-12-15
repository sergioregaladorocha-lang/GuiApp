<?php

namespace App\Http\Controllers;

use App\Models\Excursion;
use App\Models\Parada;
use App\Models\User;
use App\Models\Viaje;
use App\Services\Notificador;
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

        // Miembros del viaje que el guía todavía puede invitar:
        // los que no están en la excursión y los que rechazaron la invitación
        $invitables = [];
        if ($excursion->guia_id === $user->id) {
            $yaDentro = $participantes
                ->whereIn('estado', ['invitado', 'aceptado'])
                ->pluck('id');

            $invitables = $excursion->viaje->miembros()
                ->where('users.id', '!=', $user->id)
                ->whereNotIn('users.id', $yaDentro)
                ->orderBy('name')
                ->get(['users.id', 'users.name'])
                ->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])
                ->values();
        }

        return Inertia::render('excursiones/Show', [
            'excursion' => [
                'id' => $excursion->id,
                'titulo' => $excursion->titulo,
                'descripcion' => $excursion->descripcion,
                'fecha' => $excursion->fecha->format('d/m/Y H:i'),
                'fecha_input' => $excursion->fecha->format('Y-m-d\\TH:i'),
                'punto_encuentro' => $excursion->punto_encuentro,
                'visibilidad' => $excursion->visibilidad,
                'guia' => $excursion->guia->name,
                'viaje' => ['id' => $excursion->viaje->id, 'titulo' => $excursion->viaje->titulo],
            ],
            'paradas' => $excursion->paradas->map(fn (Parada $p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'hora' => $p->hora?->format('H:i'),
                'lat' => $p->lat !== null ? (float) $p->lat : null,
                'lng' => $p->lng !== null ? (float) $p->lng : null,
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
            'invitables' => $invitables,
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

        [$excursion, $invitados] = DB::transaction(function () use ($datos, $viaje, $user) {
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

            return [$excursion, $validos];
        });

        // Aviso a los invitados
        app(Notificador::class)->enviarAUsuarios(
            $invitados,
            'Nueva invitación',
            "{$user->name} te ha invitado a «{$excursion->titulo}».",
            "/excursiones/{$excursion->id}"
        );

        return back();
    }

    // El guía invita a más miembros del viaje a una excursión ya creada
    public function invitar(Request $request, Excursion $excursion)
    {
        $user = $request->user();
        abort_unless($excursion->guia_id === $user->id, 403);

        $datos = $request->validate([
            'invitados' => ['required', 'array', 'min:1'],
            'invitados.*' => ['integer'],
        ], [
            'invitados.required' => 'Elige al menos una persona.',
            'invitados.min' => 'Elige al menos una persona.',
        ]);

        // Solo miembros del viaje, y nunca el propio guía
        $validos = $excursion->viaje->miembros()
            ->whereIn('users.id', $datos['invitados'])
            ->where('users.id', '!=', $user->id)
            ->pluck('users.id');

        $nuevos = [];
        foreach ($validos as $id) {
            $estado = $excursion->participantes()->whereKey($id)->first()?->pivot->estado;

            if ($estado === null) {
                // No estaba: se le invita
                $excursion->participantes()->attach($id, [
                    'viaje_id' => $excursion->viaje_id,
                    'estado' => 'invitado',
                ]);
                $nuevos[] = $id;
            } elseif ($estado === 'rechazado') {
                // La rechazó: se le vuelve a invitar
                $excursion->participantes()->updateExistingPivot($id, ['estado' => 'invitado']);
                $nuevos[] = $id;
            }
            // Si ya está invitado o apuntado, no se hace nada
        }

        app(Notificador::class)->enviarAUsuarios(
            $nuevos,
            'Nueva invitación',
            "{$user->name} te ha invitado a «{$excursion->titulo}».",
            "/excursiones/{$excursion->id}"
        );

        return back();
    }

    // El guía edita la excursión
    public function update(Request $request, Excursion $excursion)
    {
        $user = $request->user();
        abort_unless($excursion->guia_id === $user->id, 403);

        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'fecha' => ['required', 'date'],
            'punto_encuentro' => ['nullable', 'string', 'max:200'],
            'visibilidad' => ['required', 'in:abierta,privada'],
        ]);

        $fechaAntes = $excursion->fecha->copy();
        $puntoAntes = $excursion->punto_encuentro;

        $excursion->update([
            'titulo' => $datos['titulo'],
            'descripcion' => $datos['descripcion'] ?? null,
            'fecha' => $datos['fecha'],
            'punto_encuentro' => $datos['punto_encuentro'] ?? null,
            'visibilidad' => $datos['visibilidad'],
        ]);
        $excursion->refresh();

        // Si cambia el día, las horas de las paradas pasan al nuevo día
        if (! $excursion->fecha->isSameDay($fechaAntes)) {
            foreach ($excursion->paradas as $parada) {
                if ($parada->hora) {
                    $parada->update([
                        'hora' => $excursion->fecha->copy()->setTimeFromTimeString($parada->hora->format('H:i')),
                    ]);
                }
            }
        }

        // Avisar a participantes e invitados de los cambios importantes
        $cambios = [];
        if (! $excursion->fecha->equalTo($fechaAntes)) {
            $cambios[] = 'nueva fecha: ' . $excursion->fecha->format('d/m H:i');
        }
        if ($excursion->punto_encuentro !== $puntoAntes) {
            $cambios[] = 'nuevo punto de encuentro: ' . ($excursion->punto_encuentro ?: 'sin indicar');
        }

        if ($cambios) {
            $avisar = $excursion->participantes()
                ->wherePivotIn('estado', ['invitado', 'aceptado'])
                ->pluck('users.id');

            app(Notificador::class)->enviarAUsuarios(
                $avisar,
                'Cambios en ' . $excursion->titulo,
                ucfirst(implode(' · ', $cambios)) . '.',
                "/excursiones/{$excursion->id}"
            );
        }

        return back();
    }

    // El guía elimina la excursión (se borran también paradas, avisos, asistencias e invitaciones)
    public function destroy(Request $request, Excursion $excursion)
    {
        $user = $request->user();
        abort_unless($excursion->guia_id === $user->id, 403);

        // Antes de borrarla, guardamos a quién hay que avisar
        $avisar = $excursion->participantes()
            ->wherePivotIn('estado', ['invitado', 'aceptado'])
            ->pluck('users.id');
        $titulo = $excursion->titulo;
        $viajeId = $excursion->viaje_id;

        $excursion->delete();

        app(Notificador::class)->enviarAUsuarios(
            $avisar,
            'Excursión cancelada',
            "La excursión «{$titulo}» se ha cancelado.",
            "/viajes/{$viajeId}"
        );

        return redirect("/viajes/{$viajeId}");
    }

    // Apuntarse a una excursión abierta
    public function apuntarse(Request $request, Excursion $excursion)
    {
        $user = $request->user();
        abort_unless($excursion->viaje->miembros()->whereKey($user->id)->exists(), 403);
        abort_unless($excursion->visibilidad === 'abierta', 403);

        $antes = $excursion->participantes()->whereKey($user->id)->first()?->pivot->estado;

        $excursion->participantes()->syncWithoutDetaching([
            $user->id => ['viaje_id' => $excursion->viaje_id, 'estado' => 'aceptado'],
        ]);

        // Aviso al guía (solo si antes no estaba apuntado)
        if ($antes !== 'aceptado' && $excursion->guia_id !== $user->id) {
            app(Notificador::class)->enviarAUsuarios(
                [$excursion->guia_id],
                $excursion->titulo,
                "{$user->name} se ha apuntado a tu excursión.",
                "/excursiones/{$excursion->id}"
            );
        }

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

        // Aviso al guía
        $texto = $datos['estado'] === 'aceptado'
            ? "{$user->name} ha aceptado tu invitación."
            : "{$user->name} ha rechazado tu invitación.";

        app(Notificador::class)->enviarAUsuarios(
            [$excursion->guia_id],
            $excursion->titulo,
            $texto,
            "/excursiones/{$excursion->id}"
        );

        return back();
    }

    // El guía añade una parada (va al final de la lista)
    public function agregarParada(Request $request, Excursion $excursion)
    {
        abort_unless($excursion->guia_id === $request->user()->id, 403);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'hora' => ['nullable', 'date_format:H:i'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $ultimoOrden = Parada::where('excursion_id', $excursion->id)->max('orden') ?? 0;

        $excursion->paradas()->create([
            'nombre' => $datos['nombre'],
            // La hora se guarda en el mismo día de la excursión
            'hora' => isset($datos['hora'])
                ? $excursion->fecha->copy()->setTimeFromTimeString($datos['hora'])
                : null,
            'lat' => $datos['lat'] ?? null,
            'lng' => $datos['lng'] ?? null,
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
