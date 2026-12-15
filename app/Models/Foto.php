<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Foto extends Model
{
    protected $table = 'fotos';

    protected $fillable = ['viaje_id', 'user_id', 'ruta', 'miniatura'];

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
