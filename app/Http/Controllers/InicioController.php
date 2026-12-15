<?php

namespace App\Http\Controllers;

use App\Models\Aviso;
use App\Models\Excursion;
use App\Models\Viaje;
use Carbon\CarbonInterface;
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

        // 4) Mis viajes: primero los que aún no han terminado
        $viajes = $user->viajes()
            ->withCount('miembros')
            ->orderByRaw('fecha_fin < ?', [now()->toDateString()])
            ->orderBy('fecha_inicio')
            ->take(6)
            ->get()
            ->map(fn (Viaje $v) => [
                'id' => $v->id,
                'titulo' => $v->titulo,
                'fechas' => $this->rango($v->fecha_inicio, $v->fecha_fin),
                'miembros_count' => $v->miembros_count,
            ]);

        return Inertia::render('Inicio', [
            'nombre' => $user->name,
            'avatar' => $user->avatar ? '/storage/' . $user->avatar : null,
            'hoy' => ucfirst(now()->locale('es')->isoFormat('dddd, D [de] MMMM')),
            'proxima' => $proxima ? [
                'id' => $proxima->id,
                'titulo' => $proxima->titulo,
                'cuando' => $this->cuando($proxima),
                // Para el bloque de fecha: "SÁB" / "03" / "JUL"
                'dia_semana' => $this->corto($proxima->fecha, 'ddd'),
                'dia' => $proxima->fecha->format('d'),
                'mes' => $this->corto($proxima->fecha, 'MMM'),
                'hora' => $proxima->fecha->format('H:i'),
                'punto_encuentro' => $proxima->punto_encuentro,
                'viaje' => $proxima->viaje->titulo,
                'guia' => $proxima->guia->name,
                'soy_guia' => $proxima->guia_id === $user->id,
            ] : null,
            'invitaciones' => $invitaciones,
            'avisos' => $avisos,
            'viajes' => $viajes,
            'num_viajes' => $user->viajes()->count(),
            'vapid_public_key' => config('webpush.public_key'),
        ]);
    }

    // "sáb." -> "SÁB", "jul." -> "JUL"
    private function corto(CarbonInterface $fecha, string $formato): string
    {
        return mb_strtoupper(rtrim($fecha->locale('es')->isoFormat($formato), '.'));
    }

    // "1 – 8 jul" o "28 jun – 3 jul"
    private function rango(CarbonInterface $inicio, CarbonInterface $fin): string
    {
        $mesFin = rtrim($fin->locale('es')->isoFormat('MMM'), '.');

        if ($inicio->isSameMonth($fin)) {
            return $inicio->day . ' – ' . $fin->day . ' ' . $mesFin;
        }

        return $inicio->day . ' ' . rtrim($inicio->locale('es')->isoFormat('MMM'), '.') . ' – ' . $fin->day . ' ' . $mesFin;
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
