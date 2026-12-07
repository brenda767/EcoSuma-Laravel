<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reciclaje extends Model
{
    protected $table = 'reciclajes';
    protected $guarded = ['id'];
    protected $casts = ['gramos' => 'integer', 'piezas' => 'integer', 'tasa_por_kg' => 'integer', 'tasa_por_pieza' => 'integer', 'puntos' => 'integer', 'resuelto_en' => 'datetime'];

    public function cantidad(): float|int
    {
        return $this->unidad === 'pieza' ? $this->piezas : $this->gramos / 1000;
    }

    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(CentroAcopio::class, 'centro_id');
    }
}
