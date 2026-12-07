<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Beneficio extends Model
{
    protected $table = 'beneficios';
    protected $guarded = ['id'];

    public function getNombreAttribute(?string $valor): ?string
    {
        return \App\Support\PresentacionEcoSuma::texto($valor);
    }
    protected $casts = ['puntos' => 'integer', 'stock' => 'integer', 'activo' => 'boolean'];

    public function scopeDisponible(Builder $query): Builder
    {
        $hoy = today()->toDateString();

        return $query->where('activo', true)->where('stock', '>', 0)
            ->where(fn (Builder $q) => $q->whereNull('desde')->orWhere('desde', '<=', $hoy))
            ->where(fn (Builder $q) => $q->whereNull('hasta')->orWhere('hasta', '>=', $hoy));
    }

    public function vigente(): bool
    {
        $hoy = today()->toDateString();

        return $this->activo && ($this->desde === null || $this->desde <= $hoy) && ($this->hasta === null || $this->hasta >= $hoy);
    }
}
