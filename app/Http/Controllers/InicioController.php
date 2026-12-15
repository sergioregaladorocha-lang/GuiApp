<?php

namespace App\Http\Controllers;

use App\Models\Aviso;
use App\Models\Excursion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InicioController extends Controller
{
    // Página principal: próxima excursión, invitaciones pendientes y últimos avisos
    public function __invoke(Request $request)
    {
        $user = $request->user();

        // Excursiones "mías": las que guío o a las que voy (aceptado)
        $mias = Excursion::query()->where(function (Builder $q) use ($user) {
            $q->where('guia_id', $user->id)
                ->orWhereHas('participantes', fn ($p) => $p
                    ->whereKey($user->id)
                    ->where('participaciones.estado', 'aceptado'));
        });

        // 1) Próxima excursión (desde hoy en adelante)
        $proxima = (clone $mias)
            ->where('fecha', '>=', now()->startOfDay())
            ->with(['viaje:id,titulo', 'guia:id,name'])
            ->orderBy('fecha')
            ->first();

        // 2) Invitaciones pendientes de responder
        $invitaciones = $user->excursiones()
            ->wherePivot('estado', 'invitado')
            ->where('fecha', '>=', now()->startOfDay())
            ->with(['viaje:id,titulo', 'guia:id,name'])
            ->orderBy('fecha')
            ->get()
            ->map(fn (Excursion $e) => [
                'id' => $e->id,
                'titulo' => $e->titulo,
                'fecha' => $e->fecha->format('d/m/Y H:i'),
                'guia' => $e->guia->name,
                'viaje' => $e->viaje->titulo,
            ]);

        // 3) Últimos avisos de mis excursiones
        $avisos = Aviso::whereIn('excursion_id', (clone $mias)->select('excursiones.id'))
            ->with(['excursion:id,titulo,guia_id', 'excursion.guia:id,name'])
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Aviso $a) => [
                'id' => $a->id,
                'mensaje' => $a->mensaje,
                'fecha' => $a->created_at->format('d/m H:i'),
                'excursion_id' => $a->excursion->id,
                'excursion' => $a->excursion->titulo,
                'guia' => $a->excursion->guia->name,
            ]);

        return Inertia::render('Inicio', [
            'nombre' => $user->name,
            'hoy' => ucfirst(now()->locale('es')->isoFormat('dddd, D [de] MMMM')),
            'proxima' => $proxima ? [
                'id' => $proxima->id,
                'titulo' => $proxima->titulo,
                'cuando' => $this->cuando($proxima),
                'punto_encuentro' => $proxima->punto_encuentro,
                'viaje' => $proxima->viaje->titulo,
                'guia' => $proxima->guia->name,
                'soy_guia' => $proxima->guia_id === $user->id,
            ] : null,
            'invitaciones' => $invitaciones,
            'avisos' => $avisos,
            'num_viajes' => $user->viajes()->count(),
            'vapid_public_key' => config('webpush.public_key'),
        ]);
    }

    // "HOY · 08:00", "MAÑANA · 08:00" o "03/07/2027 · 08:00"
    private function cuando(Excursion $e): string
    {
        $hora = $e->fecha->format('H:i');

        if ($e->fecha->isToday()) {
            return "HOY · EMPIEZA A LAS $hora";
        }
        if ($e->fecha->isTomorrow()) {
            return "MAÑANA · A LAS $hora";
        }

        return $e->fecha->format('d/m/Y') . " · $hora";
    }
}
