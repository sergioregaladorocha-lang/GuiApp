<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Gasto extends Model
{
    protected $table = 'gastos';

    protected $fillable = ['viaje_id', 'creado_por', 'pagado_por', 'concepto', 'importe_centimos', 'tipo'];

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class);
    }

    public function pagador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pagado_por');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    // Personas entre las que se reparte, con su parte en céntimos
    public function participantes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'gasto_participantes', 'gasto_id', 'user_id')
            ->withPivot('parte_centimos', 'viaje_id');
    }
}
