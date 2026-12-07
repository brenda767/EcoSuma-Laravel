<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Auth\RolEcoSuma;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'google_subject'])]
class User extends Authenticatable
{
    protected $attributes = ['rol' => 'CIUDADANO', 'activo' => true];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'rol' => RolEcoSuma::class,
            'activo' => 'boolean',
            'password_pending' => 'boolean',
            'invitation_attempted_at' => 'datetime',
            'ecopersonaje' => 'array',
            'preferencias' => 'array',
        ];
    }

    public function totalAvisosSinLeer(): int
    {
        return $this->unreadNotifications()->count();
    }

    protected static function booted(): void
    {
        static::creating(function (User $usuario): void {
            $usuario->public_id = (string) Str::uuid();
            $usuario->codigo_ciudadano = $usuario->rol === RolEcoSuma::Ciudadano
                ? sprintf('ECO-%06d', DB::table('numeracion_ciudadana')->insertGetId(['id' => null]))
                : null;
        });
        static::updating(function (User $usuario): void {
            if ($usuario->isDirty(['public_id', 'codigo_ciudadano'])) {
                throw new LogicException('El identificador público es inmutable.');
            }
        });
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(CentroAcopio::class, 'centro_id');
    }

    public function reciclajes(): HasMany
    {
        return $this->hasMany(Reciclaje::class, 'usuario_id');
    }

    public function canjes(): HasMany
    {
        return $this->hasMany(Canje::class, 'usuario_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoEcoPuntos::class, 'usuario_id');
    }
}
