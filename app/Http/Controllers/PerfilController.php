<?php

namespace App\Http\Controllers;

use App\Models\Excursion;
use App\Models\Viaje;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class PerfilController extends Controller
{
    // Pantalla de perfil
    public function show(Request $request)
    {
        $user = $request->user();
        $hoy = now()->startOfDay();

        // Viajes de los que soy miembro (con mis observaciones de cada uno)
        $viajes = $user->viajes()
            ->orderByDesc('fecha_inicio')
            ->get()
            ->map(fn (Viaje $v) => [
                'id' => $v->id,
                'titulo' => $v->titulo,
                'fechas' => $v->fecha_inicio->format('d/m/Y') . ' – ' . $v->fecha_fin->format('d/m/Y'),
                'estado' => $v->fecha_fin->lt($hoy) ? 'hecho' : ($v->fecha_inicio->gt($hoy) ? 'proximo' : 'en_curso'),
                'soy_creador' => $v->creador_id === $user->id,
                'observaciones' => $v->pivot->observaciones,
            ]);

        // Excursiones que guío o a las que voy (aceptado)
        $excursiones = Excursion::query()
            ->where(function (Builder $q) use ($user) {
                $q->where('guia_id', $user->id)
                    ->orWhereHas('participantes', fn ($p) => $p
                        ->whereKey($user->id)
                        ->where('participaciones.estado', 'aceptado'));
            })
            ->with('viaje:id,titulo')
            ->orderByDesc('fecha')
            ->get()
            ->map(fn (Excursion $e) => [
                'id' => $e->id,
                'titulo' => $e->titulo,
                'viaje' => $e->viaje->titulo,
                'fecha' => $e->fecha->format('d/m/Y'),
                'soy_guia' => $e->guia_id === $user->id,
                'hecha' => $e->fecha->lt($hoy),
            ]);

        return Inertia::render('Perfil', [
            'usuario' => [
                'name' => $user->name,
                'email' => $user->email,
                'telefono' => $user->telefono,
                'avatar' => $user->avatar ? '/storage/' . $user->avatar : null,
            ],
            'stats' => [
                'viajes' => $viajes->count(),
                'excursiones' => $user->excursiones()->wherePivot('estado', 'aceptado')->count(),
                'guia' => $user->excursionesGuiadas()->count(),
            ],
            'viajes' => $viajes,
            'excursiones' => $excursiones,
            'vapid_public_key' => config('webpush.public_key'),
        ]);
    }

    // Guardar teléfono y foto de perfil
    public function actualizar(Request $request)
    {
        $user = $request->user();

        $datos = $request->validate([
            'telefono' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +()-]*$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'quitar_avatar' => ['boolean'],
        ], [
            'telefono.regex' => 'El teléfono solo puede tener números, espacios y los signos + ( ) -.',
            'avatar.image' => 'El archivo tiene que ser una imagen.',
            'avatar.max' => 'La imagen no puede pesar más de 2 MB.',
        ]);

        $user->telefono = $datos['telefono'] ?? null;

        // Quitar la foto actual (si se pide o si se sube una nueva)
        if (($datos['quitar_avatar'] ?? false) || $request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = null;
        }

        // Guardar la nueva foto en storage/app/public/avatars
        if ($request->hasFile('avatar')) {
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        return back();
    }

    // Guardar mis observaciones (alergias, movilidad...) para un viaje
    public function observaciones(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($viaje->miembros()->whereKey($user->id)->exists(), 403);

        $datos = $request->validate([
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $user->viajes()->updateExistingPivot($viaje->id, [
            'observaciones' => $datos['observaciones'] ?? null,
        ]);

        return back();
    }
}
