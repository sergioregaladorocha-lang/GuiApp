<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Viaje extends Model
{
    protected $table = 'viajes';

    protected $fillable = [
        'creador_id', 'titulo', 'destino', 'fecha_inicio', 'fecha_fin', 'codigo_acceso',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    // Usuario que creó el viaje
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creador_id');
    }

    // Miembros del viaje (tabla inscripciones)
    public function miembros(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'inscripciones', 'viaje_id', 'user_id')
            ->withPivot('observaciones')
            ->withTimestamps();
    }

    public function excursiones(): HasMany
    {
        return $this->hasMany(Excursion::class);
    }
}
