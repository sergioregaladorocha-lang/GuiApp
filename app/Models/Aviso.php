<?php

namespace App\Models;

use App\Services\Notificador;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aviso extends Model
{
    protected $table = 'avisos';

    protected $fillable = ['excursion_id', 'mensaje'];

    // Al crear un aviso, se notifica al móvil de los participantes (menos al guía)
    protected static function booted(): void
    {
        static::created(function (Aviso $aviso) {
            $excursion = $aviso->excursion;

            $destinatarios = $excursion->participantes()
                ->wherePivot('estado', 'aceptado')
                ->pluck('users.id')
                ->reject(fn ($id) => $id === $excursion->guia_id);

            app(Notificador::class)->enviarAUsuarios(
                $destinatarios,
                'Aviso · ' . $excursion->titulo,
                $aviso->mensaje,
                '/excursiones/' . $excursion->id
            );
        });
    }

    public function excursion(): BelongsTo
    {
        return $this->belongsTo(Excursion::class);
    }
}
