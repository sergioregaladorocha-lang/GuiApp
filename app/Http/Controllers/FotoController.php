<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use App\Models\Viaje;
use App\Services\Notificador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class FotoController extends Controller
{
    private function esMiembro(Viaje $viaje, int $userId): bool
    {
        return $viaje->miembros()->whereKey($userId)->exists();
    }

    // Galería del viaje
    public function index(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($this->esMiembro($viaje, $user->id), 403);

        $fotos = Foto::where('viaje_id', $viaje->id)
            ->with('user:id,name')
            ->latest('id')
            ->get()
            ->map(fn (Foto $f) => [
                'id' => $f->id,
                'url' => '/storage/' . $f->ruta,
                'miniatura' => '/storage/' . $f->miniatura,
                'autor' => $f->user->name,
                'fecha' => $f->created_at->format('d/m/Y H:i'),
                // Puede borrarla quien la subió o el creador del viaje
                'puedo_borrar' => $f->user_id === $user->id || $viaje->creador_id === $user->id,
            ]);

        return Inertia::render('viajes/Galeria', [
            'viaje' => ['id' => $viaje->id, 'titulo' => $viaje->titulo],
            'fotos' => $fotos,
        ]);
    }

    // Subir fotos (ya llegan reducidas desde el móvil: foto + miniatura)
    public function subir(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($this->esMiembro($viaje, $user->id), 403);

        $request->validate([
            'fotos' => ['required', 'array', 'min:1', 'max:10'],
            'fotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'miniaturas' => ['required', 'array', 'size:' . count($request->file('fotos', []))],
            'miniaturas.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ], [
            'fotos.max' => 'Puedes subir hasta 10 fotos a la vez.',
        ]);

        $carpeta = "viajes/{$viaje->id}/fotos";
        $miniaturas = $request->file('miniaturas');

        foreach ($request->file('fotos') as $i => $archivo) {
            Foto::create([
                'viaje_id' => $viaje->id,
                'user_id' => $user->id,
                'ruta' => $archivo->store($carpeta, 'public'),
                'miniatura' => $miniaturas[$i]->store("{$carpeta}/mini", 'public'),
            ]);
        }

        // Aviso al resto de miembros
        $total = count($request->file('fotos'));
        $otros = $viaje->miembros()->where('users.id', '!=', $user->id)->pluck('users.id');

        app(Notificador::class)->enviarAUsuarios(
            $otros,
            $viaje->titulo,
            $total === 1 ? "{$user->name} ha subido una foto." : "{$user->name} ha subido {$total} fotos.",
            "/viajes/{$viaje->id}/fotos"
        );

        return back();
    }

    // Borrar una foto
    public function eliminar(Request $request, Foto $foto)
    {
        $user = $request->user();
        abort_unless($foto->user_id === $user->id || $foto->viaje->creador_id === $user->id, 403);

        Storage::disk('public')->delete([$foto->ruta, $foto->miniatura]);
        $foto->delete();

        return back();
    }
}
