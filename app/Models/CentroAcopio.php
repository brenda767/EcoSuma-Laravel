<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CentroAcopio extends Model
{
    protected $table = 'centros_acopio';
    protected $guarded = ['id'];
    protected $casts = ['latitud' => 'float', 'longitud' => 'float', 'activo' => 'boolean'];

    public function reciclajes(): HasMany
    {
        return $this->hasMany(Reciclaje::class, 'centro_id');
    }
}
