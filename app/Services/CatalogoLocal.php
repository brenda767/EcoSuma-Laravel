<?php

namespace App\Services;

use App\Models\CentroAcopio;
use App\Models\Material;
use App\Services\Ktor\CentroAcopio as CentroDto;
use App\Services\Ktor\CentroCercano;
use App\Services\Ktor\Material as MaterialDto;

final class CatalogoLocal implements CatalogoPublico
{
    public function materiales(): array
    {
        return Material::query()->where('activo', true)->orderBy('nombre')->get()->map($this->materialDto(...))->all();
    }

    public function material(string $id): MaterialDto
    {
        return $this->materialDto(Material::query()->where('activo', true)->findOrFail($id));
    }

    public function centros(): array
    {
        return CentroAcopio::query()->where('activo', true)->orderBy('nombre')->get()->map($this->centroDto(...))->all();
    }

    public function centro(string $id): CentroDto
    {
        return $this->centroDto(CentroAcopio::query()->where('activo', true)->findOrFail($id));
    }

    public function cercanos(float $latitud, float $longitud): array
    {
        return collect($this->centros())
            ->filter(fn (CentroDto $centro): bool => $centro->latitud !== null && $centro->longitud !== null)
            ->map(function (CentroDto $centro) use ($latitud, $longitud): CentroCercano {
                $a = sin(deg2rad($centro->latitud - $latitud) / 2) ** 2
                    + cos(deg2rad($latitud)) * cos(deg2rad($centro->latitud)) * sin(deg2rad($centro->longitud - $longitud) / 2) ** 2;

                return new CentroCercano($centro->id, $centro->nombre, $centro->direccion, $centro->latitud, $centro->longitud,
                    $centro->horario, $centro->telefono, round(12742 * asin(sqrt(min(1, $a))), 2));
            })->sortBy('distanciaKm')->values()->all();
    }

    private function materialDto(Material $material): MaterialDto
    {
        return new MaterialDto($material->id, $material->nombre, $material->categoria, $material->puntos_por_kg, $material->activo);
    }

    private function centroDto(CentroAcopio $centro): CentroDto
    {
        return new CentroDto($centro->id, $centro->nombre, $centro->direccion, $centro->latitud, $centro->longitud,
            $centro->horario, $centro->telefono, $centro->activo);
    }
}
