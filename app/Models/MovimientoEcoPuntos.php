<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoEcoPuntos extends Model
{
    protected $table = 'movimientos_ecopuntos';
    protected $guarded = ['id'];
    protected $casts = ['puntos' => 'integer'];

    public function reciclaje(): BelongsTo
    {
        return $this->belongsTo(Reciclaje::class);
    }

    public function canje(): BelongsTo
    {
        return $this->belongsTo(Canje::class);
    }

    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
