<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Taller extends Model
{
    protected $table = 'talleres';
    protected $guarded = ['id'];

    public function getUbicacionAttribute(?string $valor): ?string
    {
        return \App\Support\PresentacionEcoSuma::texto($valor);
    }

    public function getNombreAttribute(?string $valor): ?string
    {
        return \App\Support\PresentacionEcoSuma::texto($valor);
    }

    public function scopePublico(Builder $query): Builder
    {
        return $query->where('estado', 'Publicado')->whereNotNull('formulario');
    }
}
