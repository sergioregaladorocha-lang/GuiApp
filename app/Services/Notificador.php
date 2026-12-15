<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

// Envía notificaciones push a los móviles de una lista de usuarios
class Notificador
{
    public function enviarAUsuarios(iterable $userIds, string $titulo, string $cuerpo, string $url = '/dashboard'): void
    {
        $config = config('webpush');

        // Sin claves configuradas no se envía nada (y la app sigue funcionando)
        if (empty($config['public_key']) || empty($config['private_key'])) {
            return;
        }

        $suscripciones = PushSubscription::whereIn('user_id', collect($userIds)->all())->get();
        if ($suscripciones->isEmpty()) {
            return;
        }

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => $config['subject'],
                    'publicKey' => $config['public_key'],
                    'privateKey' => $config['private_key'],
                ],
            ]);

            $contenido = json_encode([
                'title' => $titulo,
                'body' => $cuerpo,
                'url' => $url,
            ]);

            foreach ($suscripciones as $s) {
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $s->endpoint,
                        'keys' => ['p256dh' => $s->p256dh, 'auth' => $s->auth],
                    ]),
                    $contenido
                );
            }

            foreach ($webPush->flush() as $informe) {
                if ($informe->isSubscriptionExpired()) {
                    // El móvil ya no acepta notificaciones: borramos la suscripción
                    PushSubscription::where('endpoint', $informe->getEndpoint())->delete();
                } elseif (! $informe->isSuccess()) {
                    Log::warning('Notificación push no enviada: ' . $informe->getReason());
                }
            }
        } catch (Throwable $e) {
            // Un fallo al notificar nunca debe romper la acción del usuario
            Log::error('Error enviando notificaciones push: ' . $e->getMessage());
        }
    }
}
