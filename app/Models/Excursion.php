<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Excursion extends Model
{
    // Laravel lo llamaría "excursions": le decimos el nombre real
    protected $table = 'excursiones';

    protected $fillable = [
        'viaje_id', 'guia_id', 'titulo', 'descripcion', 'fecha', 'punto_encuentro', 'visibilidad',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
        ];
    }

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class);
    }

    // El guía es quien creó la excursión
    public function guia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guia_id');
    }

    // Invitados y apuntados (tabla participaciones)
    // Al añadir uno hay que pasar el viaje_id:
    // $excursion->participantes()->attach($userId, ['viaje_id' => $excursion->viaje_id]);
    public function participantes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'participaciones', 'excursion_id', 'user_id')
            ->withPivot('estado', 'viaje_id')
            ->withTimestamps();
    }

    public function paradas(): HasMany
    {
        return $this->hasMany(Parada::class)->orderBy('orden');
    }

    public function avisos(): HasMany
    {
        return $this->hasMany(Aviso::class)->latest();
    }

    public function esGuia(User $user): bool
    {
        return $this->guia_id === $user->id;
    }
}
