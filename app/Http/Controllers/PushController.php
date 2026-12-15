<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\Notificador;
use Illuminate\Http\Request;

class PushController extends Controller
{
    // Guardar la suscripción del móvil del usuario
    public function suscribir(Request $request)
    {
        $datos = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint' => $datos['endpoint']],
            [
                'user_id' => $request->user()->id,
                'p256dh' => $datos['keys']['p256dh'],
                'auth' => $datos['keys']['auth'],
            ]
        );

        return back();
    }

    // Borrar la suscripción de este móvil
    public function desuscribir(Request $request)
    {
        $datos = $request->validate([
            'endpoint' => ['required', 'string', 'max:500'],
        ]);

        PushSubscription::where('user_id', $request->user()->id)
            ->where('endpoint', $datos['endpoint'])
            ->delete();

        return back();
    }

    // Enviarse una notificación de prueba a uno mismo
    public function prueba(Request $request, Notificador $notificador)
    {
        $notificador->enviarAUsuarios(
            [$request->user()->id],
            'GuiApp',
            '¡Las notificaciones funcionan! Así te llegarán los avisos de tus guías.',
            '/dashboard'
        );

        return back();
    }
}
