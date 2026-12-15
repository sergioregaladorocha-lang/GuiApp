<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mensaje extends Model
{
    protected $table = 'mensajes';

    protected $fillable = ['viaje_id', 'user_id', 'texto'];

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Formato que recibe la pantalla del chat
    public function paraChat(): array
    {
        return [
            'id' => $this->id,
            'texto' => $this->texto,
            'user_id' => $this->user_id,
            'nombre' => $this->user->name,
            'avatar' => $this->user->avatar ? '/storage/' . $this->user->avatar : null,
            'hora' => $this->created_at->format('H:i'),
            'dia' => $this->created_at->format('d/m/Y'),
        ];
    }
}
