<?php

namespace App\Http\Controllers;

use App\Models\Excursion;
use App\Models\Foto;
use App\Models\Gasto;
use App\Models\Mensaje;
use App\Models\Viaje;
use App\Services\Notificador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ViajeController extends Controller
{
    // Pantalla "Mis viajes": los viajes de los que soy miembro
    public function index(Request $request)
    {
        $user = $request->user();

        $viajes = $user->viajes()
            ->withCount(['miembros', 'excursiones'])
            ->orderBy('fecha_inicio')
            ->get()
            ->map(fn (Viaje $v) => [
                'id' => $v->id,
                'titulo' => $v->titulo,
                'destino' => $v->destino,
                'fecha_inicio' => $v->fecha_inicio->format('d/m/Y'),
                'fecha_fin' => $v->fecha_fin->format('d/m/Y'),
                'codigo_acceso' => $v->codigo_acceso,
                'miembros_count' => $v->miembros_count,
                'excursiones_count' => $v->excursiones_count,
                'soy_creador' => $v->creador_id === $user->id,
            ]);

        return Inertia::render('viajes/Index', [
            'viajes' => $viajes,
        ]);
    }

    // Pantalla de un viaje: miembros y excursiones que puedo ver
    public function show(Request $request, Viaje $viaje)
    {
        $user = $request->user();

        // Solo los miembros pueden ver el viaje
        abort_unless($viaje->miembros()->whereKey($user->id)->exists(), 403);

        $miembros = $viaje->miembros()
            ->orderBy('name')
            ->get(['users.id', 'users.name', 'users.avatar'])
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'avatar' => $m->avatar ? '/storage/' . $m->avatar : null,
            ]);

        // Veo las abiertas, las que guío y aquellas en las que participo o estoy invitado
        $excursiones = $viaje->excursiones()
            ->with([
                'guia:id,name',
                'participantes' => fn ($q) => $q->whereKey($user->id),
            ])
            ->where(function ($q) use ($user) {
                $q->where('visibilidad', 'abierta')
                    ->orWhere('guia_id', $user->id)
                    ->orWhereHas('participantes', fn ($p) => $p->whereKey($user->id));
            })
            ->orderBy('fecha')
            ->get()
            ->map(fn (Excursion $e) => [
                'id' => $e->id,
                'titulo' => $e->titulo,
                'fecha' => $e->fecha->format('d/m/Y H:i'),
                // Para el bloque de fecha: "03" / "JUL" y la hora aparte
                'dia' => $e->fecha->format('d'),
                'mes' => mb_strtoupper(rtrim($e->fecha->locale('es')->isoFormat('MMM'), '.')),
                'hora' => $e->fecha->format('H:i'),
                'punto_encuentro' => $e->punto_encuentro,
                'visibilidad' => $e->visibilidad,
                'guia' => $e->guia->name,
                'soy_guia' => $e->guia_id === $user->id,
                // null si no participo; si no: invitado, aceptado o rechazado
                'mi_estado' => $e->participantes->first()?->pivot->estado,
            ]);

        // Mi saldo en los gastos (en céntimos) = lo que he pagado - lo que me toca
        $pagado = Gasto::where('viaje_id', $viaje->id)->where('pagado_por', $user->id)->sum('importe_centimos');
        $meToca = DB::table('gasto_participantes')
            ->where('viaje_id', $viaje->id)
            ->where('user_id', $user->id)
            ->sum('parte_centimos');

        return Inertia::render('viajes/Show', [
            'viaje' => [
                'id' => $viaje->id,
                'titulo' => $viaje->titulo,
                'destino' => $viaje->destino,
                'fecha_inicio' => $viaje->fecha_inicio->format('d/m/Y'),
                'fecha_fin' => $viaje->fecha_fin->format('d/m/Y'),
                'codigo_acceso' => $viaje->codigo_acceso,
            ],
            'miembros' => $miembros,
            'excursiones' => $excursiones,
            'num_mensajes' => Mensaje::where('viaje_id', $viaje->id)->count(),
            'num_fotos' => Foto::where('viaje_id', $viaje->id)->count(),
            'mi_saldo' => (int) $pagado - (int) $meToca,
            'yo' => $user->id,
        ]);
    }

    // Crear un viaje: el creador queda inscrito como miembro
    public function store(Request $request)
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'destino' => ['required', 'string', 'max:150'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ], [
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ]);

        DB::transaction(function () use ($datos, $request) {
            do {
                $codigo = strtoupper(Str::random(8));
            } while (Viaje::where('codigo_acceso', $codigo)->exists());

            $viaje = Viaje::create($datos + [
                'creador_id' => $request->user()->id,
                'codigo_acceso' => $codigo,
            ]);

            $viaje->miembros()->attach($request->user()->id);
        });

        return back();
    }

    // Unirse a un viaje con su código
    public function unirse(Request $request)
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'size:8'],
        ], [
            'codigo.size' => 'El código tiene 8 caracteres.',
        ]);

        $viaje = Viaje::where('codigo_acceso', strtoupper($datos['codigo']))->first();

        if (! $viaje) {
            return back()->withErrors(['codigo' => 'No existe ningún viaje con ese código.']);
        }

        $user = $request->user();
        $cambios = $viaje->miembros()->syncWithoutDetaching([$user->id]);

        // Si es nuevo en el viaje, se avisa a los demás miembros
        if (! empty($cambios['attached'])) {
            $otros = $viaje->miembros()->where('users.id', '!=', $user->id)->pluck('users.id');

            app(Notificador::class)->enviarAUsuarios(
                $otros,
                $viaje->titulo,
                "{$user->name} se ha unido al viaje.",
                "/viajes/{$viaje->id}"
            );
        }

        return redirect("/viajes/{$viaje->id}");
    }
}
