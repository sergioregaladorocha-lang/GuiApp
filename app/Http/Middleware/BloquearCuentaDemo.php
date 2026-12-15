<?php

namespace App\Http\Middleware;

use Closure;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impide que los visitantes estropeen la cuenta de demo:
 * no se puede cambiar el perfil, el email, la contraseña, la verificación
 * en dos pasos ni las passkeys, ni borrar la cuenta.
 * El resto de la app (crear excursiones, chat, gastos...) funciona normal.
 */
class BloquearCuentaDemo
{
    // Rutas que modifican la cuenta
    private const RUTAS_PROTEGIDAS = [
        'settings/*',   // perfil, contraseña y borrar cuenta
        'user/*',       // verificación en dos pasos y passkeys (Fortify)
        'perfil',       // datos y foto de perfil
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $esDemo = $request->user()?->email === DemoSeeder::EMAIL;
        $modifica = ! $request->isMethodSafe(); // POST, PUT, PATCH, DELETE

        if ($esDemo && $modifica && $request->is(...self::RUTAS_PROTEGIDAS)) {
            abort(403, 'La cuenta de demo no se puede modificar.');
        }

        return $next($request);
    }
}
