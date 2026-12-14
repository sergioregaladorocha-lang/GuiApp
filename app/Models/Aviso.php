<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aviso extends Model
{
    protected $table = 'avisos';

    protected $fillable = ['excursion_id', 'mensaje'];

    public function excursion(): BelongsTo
    {
        return $this->belongsTo(Excursion::class);
    }
}
