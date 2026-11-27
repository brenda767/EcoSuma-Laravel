<?php

namespace App\Auth;

final readonly class IdentidadEcoSuma
{
    public const SESSION_KEY = 'ecosuma.identidad_verificada';

    private function __construct(
        public int $id,
        public string $nombre,
        public RolEcoSuma $rol,
        public ?int $centroId,
    ) {}

    public static function desdeSesion(mixed $datos): ?self
    {
        if (! is_array($datos)) {
            return null;
        }

        $id = $datos['id'] ?? null;
        $nombre = $datos['nombre'] ?? null;
        $rol = is_string($datos['rol'] ?? null) ? RolEcoSuma::tryFrom($datos['rol']) : null;
        $centroId = $datos['centro_id'] ?? null;

        if (! is_int($id) || $id < 1 || ! is_string($nombre) || trim($nombre) === '' || $rol === null) {
            return null;
        }

        if ($rol === RolEcoSuma::Acopio ? (! is_int($centroId) || $centroId < 1) : $centroId !== null) {
            return null;
        }

        return new self($id, $nombre, $rol, $centroId);
    }
}
