<?php

declare(strict_types=1);

namespace App\Services\Ktor;

final readonly class Material
{
    public function __construct(
        public int $id,
        public string $nombre,
        public string $categoria,
        public int $puntosPorKg,
        public bool $activo,
        public ?string $unidad = null,
        public ?int $puntosPorPieza = null,
        public bool $puntosPendientes = false,
        public ?string $descripcion = null,
        public ?string $imagen = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data['id'] ?? null, $data['nombre'] ?? null, $data['categoria'] ?? null,
            $data['puntosPorKg'] ?? null, $data['activo'] ?? true);
    }
}
