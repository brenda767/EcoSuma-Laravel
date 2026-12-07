<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Canje extends Model
{
    protected $table = 'canjes';
    protected $guarded = ['id'];
    protected $casts = ['puntos' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn (Canje $canje) => $canje->folio = (string) Str::uuid());
    }

    public function getFolioPublicoAttribute(): string
    {
        return sprintf('CAN-%04d', $this->getKey());
    }

    public function beneficio(): BelongsTo
    {
        return $this->belongsTo(Beneficio::class);
    }

    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(CentroAcopio::class, 'centro_id');
    }

    public function operador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operador_id');
    }
}
