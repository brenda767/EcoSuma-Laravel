<?php

namespace App\Listeners;

use App\Events\OperacionEcoSuma;
use App\Models\User;
use App\Notifications\AvisoEcoSuma;
use Illuminate\Support\Facades\DB;

final class GuardarAvisoEcoSuma
{
    public function handle(OperacionEcoSuma $evento): void
    {
        DB::transaction(function () use ($evento): void {
            $nuevo = DB::table('ecosuma_eventos')->insertOrIgnore([
                'clave' => $evento->clave, 'tipo' => $evento->tipo, 'created_at' => now(),
                'datos' => json_encode(['version' => 1, 'centro_id' => $evento->centro, 'referencia' => (object) $evento->referencia], JSON_THROW_ON_ERROR),
            ]);
            if (! $nuevo) {
                return;
            }
            $aviso = new AvisoEcoSuma($evento);
            User::query()->where('activo', true)->where('rol', $evento->rol)
                ->when($evento->rol === 'ACOPIO', fn ($q) => $q->whereHas('centro', fn ($c) => $c->where('activo', true))
                    ->when($evento->centro, fn ($q) => $q->where('centro_id', $evento->centro)))
                ->each(fn (User $usuario) => $usuario->notify($aviso));
        });
    }
}
