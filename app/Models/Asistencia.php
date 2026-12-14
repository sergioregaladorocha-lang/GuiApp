<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asistencia extends Model
{
    protected $table = 'asistencias';

    protected $fillable = ['parada_id', 'user_id', 'presente'];

    protected function casts(): array
    {
        return [
            'presente' => 'boolean',
        ];
    }

    public function parada(): BelongsTo
    {
        return $this->belongsTo(Parada::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
