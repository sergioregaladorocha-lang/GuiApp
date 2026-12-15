<?php

// Claves VAPID para las notificaciones push (se definen en el .env)
return [
    'subject' => env('VAPID_SUBJECT', 'mailto:admin@example.com'),
    'public_key' => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),
];
