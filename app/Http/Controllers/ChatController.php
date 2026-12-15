<?php

namespace App\Http\Controllers;

use App\Models\Mensaje;
use App\Models\Viaje;
use App\Services\Notificador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ChatController extends Controller
{
    // Apunta que este usuario tiene el chat abierto ahora mismo
    private function marcarVisto(Viaje $viaje, int $userId): void
    {
        Cache::put("chat_visto:{$viaje->id}:{$userId}", now()->timestamp, 60);
    }

    private function esMiembro(Viaje $viaje, int $userId): bool
    {
        return $viaje->miembros()->whereKey($userId)->exists();
    }

    // Pantalla del chat (últimos 50 mensajes)
    public function show(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($this->esMiembro($viaje, $user->id), 403);
        $this->marcarVisto($viaje, $user->id);

        $mensajes = Mensaje::where('viaje_id', $viaje->id)
            ->with('user:id,name,avatar')
            ->latest('id')
            ->take(50)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (Mensaje $m) => $m->paraChat());

        return Inertia::render('viajes/Chat', [
            'viaje' => ['id' => $viaje->id, 'titulo' => $viaje->titulo],
            'mensajes' => $mensajes,
            'yo' => $user->id,
            'num_miembros' => $viaje->miembros()->count(),
        ]);
    }

    // Mensajes nuevos desde el último que tiene la pantalla (la app pregunta cada pocos segundos)
    public function mensajes(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($this->esMiembro($viaje, $user->id), 403);
        $this->marcarVisto($viaje, $user->id);

        $despues = (int) $request->query('despues', 0);

        $nuevos = Mensaje::where('viaje_id', $viaje->id)
            ->where('id', '>', $despues)
            ->with('user:id,name,avatar')
            ->orderBy('id')
            ->take(100)
            ->get()
            ->map(fn (Mensaje $m) => $m->paraChat());

        return response()->json($nuevos);
    }

    // Enviar un mensaje
    public function enviar(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($this->esMiembro($viaje, $user->id), 403);

        $datos = $request->validate([
            'texto' => ['required', 'string', 'max:1000'],
        ]);

        $mensaje = Mensaje::create([
            'viaje_id' => $viaje->id,
            'user_id' => $user->id,
            'texto' => trim($datos['texto']),
        ]);
        $mensaje->load('user:id,name,avatar');
        $this->marcarVisto($viaje, $user->id);

        // Notificar a los miembros que NO tienen el chat abierto (en los últimos 20 segundos)
        $avisar = $viaje->miembros()
            ->where('users.id', '!=', $user->id)
            ->pluck('users.id')
            ->filter(function ($id) use ($viaje) {
                $visto = Cache::get("chat_visto:{$viaje->id}:{$id}");

                return ! $visto || now()->timestamp - $visto > 20;
            });

        app(Notificador::class)->enviarAUsuarios(
            $avisar,
            $viaje->titulo,
            $user->name . ': ' . Str::limit($mensaje->texto, 100),
            "/viajes/{$viaje->id}/chat"
        );

        return response()->json($mensaje->paraChat(), 201);
    }
}
