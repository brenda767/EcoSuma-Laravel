<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $table = 'materiales';
    protected $guarded = ['id'];
    protected $casts = ['puntos_por_kg' => 'integer', 'activo' => 'boolean'];
}
