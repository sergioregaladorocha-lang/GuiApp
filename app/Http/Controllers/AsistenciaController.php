<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Parada;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AsistenciaController extends Controller
{
    // Pantalla "Pasar lista" de una parada (solo el guía)
    public function show(Request $request, Parada $parada)
    {
        $excursion = $parada->excursion;
        abort_unless($excursion->guia_id === $request->user()->id, 403);

        // Participantes que han aceptado ir
        $participantes = $excursion->participantes()
            ->wherePivot('estado', 'aceptado')
            ->orderBy('name')
            ->get(['users.id', 'users.name', 'users.telefono', 'users.avatar']);

        // Observaciones que cada uno puso para este viaje (alergias, movilidad...)
        $observaciones = $excursion->viaje->miembros()
            ->whereIn('users.id', $participantes->pluck('id'))
            ->get(['users.id'])
            ->mapWithKeys(fn ($m) => [$m->id => $m->pivot->observaciones]);

        // Lo que ya se ha marcado en esta parada: [user_id => presente]
        $marcados = $parada->asistencias()->pluck('presente', 'user_id');

        $lista = $participantes->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'telefono' => $p->telefono,
            'avatar' => $p->avatar ? '/storage/' . $p->avatar : null,
            'observaciones' => $observaciones[$p->id] ?? null,
            'presente' => (bool) ($marcados[$p->id] ?? false),
        ]);

        // Paradas de la excursión, para ir a la anterior / siguiente
        $paradas = $excursion->paradas()->get(['id', 'nombre', 'orden']);
        $pos = $paradas->search(fn ($p) => $p->id === $parada->id);

        return Inertia::render('excursiones/PasarLista', [
            'excursion' => ['id' => $excursion->id, 'titulo' => $excursion->titulo],
            'parada' => [
                'id' => $parada->id,
                'nombre' => $parada->nombre,
                'hora' => $parada->hora?->format('H:i'),
                'numero' => $pos + 1,
                'total' => $paradas->count(),
            ],
            'anterior' => $pos > 0 ? $paradas[$pos - 1]->only(['id', 'nombre']) : null,
            'siguiente' => $pos < $paradas->count() - 1 ? $paradas[$pos + 1]->only(['id', 'nombre']) : null,
            'lista' => $lista,
        ]);
    }

    // Marcar a una persona como presente o ausente
    public function marcar(Request $request, Parada $parada)
    {
        $excursion = $parada->excursion;
        abort_unless($excursion->guia_id === $request->user()->id, 403);

        $datos = $request->validate([
            'user_id' => ['required', 'integer'],
            'presente' => ['required', 'boolean'],
        ]);

        // Solo se puede marcar a quien participa en la excursión
        abort_unless(
            $excursion->participantes()
                ->wherePivot('estado', 'aceptado')
                ->whereKey($datos['user_id'])
                ->exists(),
            422
        );

        Asistencia::updateOrCreate(
            ['parada_id' => $parada->id, 'user_id' => $datos['user_id']],
            ['presente' => $datos['presente']]
        );

        return back();
    }

    // Marcar a todos como presentes
    public function marcarTodos(Request $request, Parada $parada)
    {
        $excursion = $parada->excursion;
        abort_unless($excursion->guia_id === $request->user()->id, 403);

        $ids = $excursion->participantes()
            ->wherePivot('estado', 'aceptado')
            ->pluck('users.id');

        foreach ($ids as $id) {
            Asistencia::updateOrCreate(
                ['parada_id' => $parada->id, 'user_id' => $id],
                ['presente' => true]
            );
        }

        return back();
    }
}
