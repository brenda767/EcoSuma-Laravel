<?php

namespace App\Services;

use App\Services\Ktor\CentroAcopio;
use App\Services\Ktor\Material;

interface CatalogoPublico
{
    public function materiales(): array;

    public function material(string $id): Material;

    public function centros(): array;

    public function centro(string $id): CentroAcopio;
    public function centrosReceptores(Material $material): array;
    public function aceptados(string $centro): array;

    public function cercanos(float $latitud, float $longitud): array;
}
