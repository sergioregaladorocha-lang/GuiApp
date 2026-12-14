<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'telefono'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
    // Viajes de los que soy miembro
    public function viajes(): BelongsToMany
    {
        return $this->belongsToMany(Viaje::class, 'inscripciones', 'user_id', 'viaje_id')
            ->withPivot('observaciones')
            ->withTimestamps();
    }

    // Viajes que he creado yo
    public function viajesCreados(): HasMany
    {
        return $this->hasMany(Viaje::class, 'creador_id');
    }

    // Excursiones en las que soy el guía
    public function excursionesGuiadas(): HasMany
    {
        return $this->hasMany(Excursion::class, 'guia_id');
    }

    // Excursiones a las que me han invitado o me he apuntado
    public function excursiones(): BelongsToMany
    {
        return $this->belongsToMany(Excursion::class, 'participaciones', 'user_id', 'excursion_id')
            ->withPivot('estado', 'viaje_id')
            ->withTimestamps();
    }
}
