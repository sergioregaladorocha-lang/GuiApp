<?php

use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\ExcursionController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ViajeController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\GastoController;

Route::get('/', fn () => redirect('/dashboard'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Inicio
    Route::get('dashboard', InicioController::class)->name('dashboard');

    // Perfil
    Route::get('perfil', [PerfilController::class, 'show'])->name('perfil');
    Route::post('perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::post('perfil/viajes/{viaje}/observaciones', [PerfilController::class, 'observaciones'])->name('perfil.observaciones');
});

require __DIR__.'/settings.php';

Route::middleware(['auth'])->group(function () {
    // Viajes
    Route::get('viajes', [ViajeController::class, 'index'])->name('viajes.index');
    Route::post('viajes', [ViajeController::class, 'store'])->name('viajes.store');
    Route::post('viajes/unirse', [ViajeController::class, 'unirse'])->name('viajes.unirse');
    Route::get('viajes/{viaje}', [ViajeController::class, 'show'])->name('viajes.show');

    // Excursiones
    Route::post('viajes/{viaje}/excursiones', [ExcursionController::class, 'store'])->name('excursiones.store');
    Route::post('excursiones/{excursion}/apuntarse', [ExcursionController::class, 'apuntarse'])->name('excursiones.apuntarse');
    Route::post('excursiones/{excursion}/responder', [ExcursionController::class, 'responder'])->name('excursiones.responder');
    Route::post('excursiones/{excursion}/invitar', [ExcursionController::class, 'invitar'])->name('excursiones.invitar');
    Route::delete('excursiones/{excursion}', [ExcursionController::class, 'destroy'])->name('excursiones.destroy');
    Route::put('excursiones/{excursion}', [ExcursionController::class, 'update'])->name('excursiones.update');

    // Pantalla de la excursión, paradas y avisos
    Route::get('excursiones/{excursion}', [ExcursionController::class, 'show'])->name('excursiones.show');
    Route::post('excursiones/{excursion}/paradas', [ExcursionController::class, 'agregarParada'])->name('paradas.store');
    Route::delete('paradas/{parada}', [ExcursionController::class, 'eliminarParada'])->name('paradas.destroy');
    Route::post('excursiones/{excursion}/avisos', [ExcursionController::class, 'enviarAviso'])->name('avisos.store');

    // Pasar lista
    Route::get('paradas/{parada}/lista', [AsistenciaController::class, 'show'])->name('asistencia.show');
    Route::post('paradas/{parada}/asistencia', [AsistenciaController::class, 'marcar'])->name('asistencia.marcar');
    Route::post('paradas/{parada}/asistencia/todos', [AsistenciaController::class, 'marcarTodos'])->name('asistencia.todos');

    // Notificaciones push
    Route::post('push/suscribir', [PushController::class, 'suscribir'])->name('push.suscribir');
    Route::post('push/desuscribir', [PushController::class, 'desuscribir'])->name('push.desuscribir');
    Route::post('push/prueba', [PushController::class, 'prueba'])->name('push.prueba');

        // Chat del viaje
    Route::get('viajes/{viaje}/chat', [ChatController::class, 'show'])->name('chat.show');
    Route::get('viajes/{viaje}/chat/mensajes', [ChatController::class, 'mensajes'])->name('chat.mensajes');
    Route::post('viajes/{viaje}/chat', [ChatController::class, 'enviar'])->middleware('throttle:30,1')->name('chat.enviar');

        // Galería de fotos
    Route::get('viajes/{viaje}/fotos', [FotoController::class, 'index'])->name('fotos.index');
    Route::post('viajes/{viaje}/fotos', [FotoController::class, 'subir'])->middleware('throttle:20,1')->name('fotos.subir');
    Route::delete('fotos/{foto}', [FotoController::class, 'eliminar'])->name('fotos.eliminar');

        // Gastos compartidos
    Route::get('viajes/{viaje}/gastos', [GastoController::class, 'index'])->name('gastos.index');
    Route::post('viajes/{viaje}/gastos', [GastoController::class, 'store'])->name('gastos.store');
    Route::post('viajes/{viaje}/gastos/pagar', [GastoController::class, 'pagar'])->name('gastos.pagar');
    Route::delete('gastos/{gasto}', [GastoController::class, 'eliminar'])->name('gastos.eliminar');

    
});