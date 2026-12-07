<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CentroAcopio extends Model
{
    protected $table = 'centros_acopio';
    protected $guarded = ['id'];

    public function getNombreAttribute(?string $valor): ?string
    {
        return \App\Support\PresentacionEcoSuma::texto($valor);
    }
    protected $casts = ['latitud' => 'float', 'longitud' => 'float', 'activo' => 'boolean'];

    public function getDireccionAttribute(?string $valor): ?string
    {
        if ($valor === 'Dirección ficticia' && ($this->attributes['nombre'] ?? null) === 'Huerto Circular · Demostración') {
            return 'Dirección no registrada';
        }

        return \App\Support\PresentacionEcoSuma::texto($valor);
    }

    public function getCodigoPublicoAttribute(): string
    {
        return sprintf('CA-%03d', $this->getKey());
    }

    public function reciclajes(): HasMany
    {
        return $this->hasMany(Reciclaje::class, 'centro_id');
    }

    public function materiales(): BelongsToMany
    {
        return $this->belongsToMany(Material::class, 'centro_materiales', 'centro_id', 'material_id')->wherePivot('aceptado', true)
            ->where(fn ($query) => $query->where('materiales.categoria', '!=', 'Electrónicos')
                ->orWhere('centro_materiales.manejo_autorizado', true));
    }
}
