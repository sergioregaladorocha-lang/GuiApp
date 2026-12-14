<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parada extends Model
{
    protected $table = 'paradas';

    protected $fillable = ['excursion_id', 'nombre', 'hora', 'lat', 'lng', 'orden'];

    protected function casts(): array
    {
        return [
            'hora' => 'datetime',
        ];
    }

    public function excursion(): BelongsTo
    {
        return $this->belongsTo(Excursion::class);
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }
}
