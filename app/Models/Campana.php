<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Campana extends Model
{
    protected $table = 'campanas';
    protected $guarded = ['id'];

    public function getNombreAttribute(?string $valor): ?string
    {
        return \App\Support\PresentacionEcoSuma::texto($valor);
    }

    public function materiales(): BelongsToMany
    {
        return $this->belongsToMany(Material::class, 'campana_materiales', 'campana_id', 'material_id');
    }

    public function centros(): BelongsToMany
    {
        return $this->belongsToMany(CentroAcopio::class, 'campana_centros', 'campana_id', 'centro_id');
    }

    public function scopeVigente(Builder $query): Builder
    {
        $hoy = today()->toDateString();

        return $query->where('estado', 'Publicado')->where('desde', '<=', $hoy)->where('hasta', '>=', $hoy);
    }
}
