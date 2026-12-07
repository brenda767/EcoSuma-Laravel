<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Material extends Model
{
    protected $table = 'materiales';
    protected $guarded = ['id'];

    public function getNombreAttribute(?string $valor): ?string
    {
        return \App\Support\PresentacionEcoSuma::texto($valor);
    }
    protected $attributes = ['unidad' => 'kg', 'activo' => true];

    protected $casts = ['puntos_por_kg' => 'integer', 'puntos_por_pieza' => 'integer', 'activo' => 'boolean', 'puntos_pendientes' => 'boolean'];

    public static function normalizarNombre(string $nombre): string
    {
        $clave = Str::slug($nombre);

        return match ($clave) {
            'polietileno-de-alta-densidad', 'pead' => 'hdpe',
            'polietileno-de-baja-densidad', 'pebd' => 'ldpe',
            'policloruro-de-vinilo' => 'pvc',
            'tereftalato-de-polietileno' => 'pet',
            'pp' => 'polipropileno',
            'envases-tetrapak', 'tetra-pak' => 'tetrapak',
            default => $clave,
        };
    }

    public function tasa(): ?int
    {
        return $this->puntos_pendientes ? null : ($this->unidad === 'pieza' ? $this->puntos_por_pieza : $this->puntos_por_kg);
    }
}
