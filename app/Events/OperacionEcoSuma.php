<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class OperacionEcoSuma
{
    use Dispatchable;

    public function __construct(
        public readonly string $clave,
        public readonly string $tipo,
        public readonly string $mensaje,
        public readonly string $destino,
        public readonly string $rol,
        public readonly ?int $centro = null,
        public readonly array $referencia = [],
    ) {}
}
