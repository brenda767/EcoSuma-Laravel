<?php

namespace App\Services;

use Illuminate\Support\Str;

final class TrazaCorreoCuenta
{
    private readonly string $id;

    public function __construct(private readonly string $flujo)
    {
        $this->id = (string) Str::uuid();
    }

    public function registrar(string $etapa, array $datos = []): void
    {
        logger()->info('correo_cuenta', ['operacion' => $this->id, 'flujo' => $this->flujo, 'etapa' => $etapa] + $datos);
    }
}
