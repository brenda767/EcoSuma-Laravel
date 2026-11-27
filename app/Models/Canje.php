<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Canje extends Model
{
    protected $table = 'canjes';
    protected $guarded = ['id'];
    protected $casts = ['puntos' => 'integer'];

    public function beneficio(): BelongsTo
    {
        return $this->belongsTo(Beneficio::class);
    }
}
