<?php

declare(strict_types=1);

namespace App\Services\Ktor;

final readonly class CentroCercano
{
    public function __construct(
        public int $id,
        public string $nombre,
        public string $direccion,
        public float $latitud,
        public float $longitud,
        public string $horario,
        public string $telefono,
        public float $distanciaKm,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data['id'] ?? null, $data['nombre'] ?? null, $data['direccion'] ?? null,
            $data['latitud'] ?? null, $data['longitud'] ?? null, $data['horario'] ?? null,
            $data['telefono'] ?? null, $data['distanciaKm'] ?? null);
    }
}
