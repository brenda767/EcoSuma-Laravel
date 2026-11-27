<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Beneficio extends Model
{
    protected $table = 'beneficios';
    protected $guarded = ['id'];
    protected $casts = ['puntos' => 'integer', 'stock' => 'integer', 'activo' => 'boolean'];
}
