<?php

namespace App\Services;

use App\Models\CentroAcopio;
use App\Models\Material;
use App\Services\Ktor\CentroAcopio as CentroDto;
use App\Services\Ktor\CentroCercano;
use App\Services\Ktor\Material as MaterialDto;

final class CatalogoLocal implements CatalogoPublico
{
    public function aceptados(string $centro): array
    {
        return CentroAcopio::query()->findOrFail($centro)->materiales()->where('materiales.activo', true)
            ->orderBy('nombre')->get(['materiales.id', 'nombre', 'unidad'])->all();
    }

    public function materiales(?int $limite = null): array
    {
        return Material::query()->where('activo', true)->orderBy('nombre')
            ->when($limite !== null, fn ($consulta) => $consulta->limit($limite))
            ->get(['id', 'nombre', 'categoria', 'puntos_por_kg', 'activo', 'unidad', 'puntos_por_pieza', 'puntos_pendientes', 'descripcion', 'imagen'])
            ->map($this->materialDto(...))->all();
    }

    public function material(string $id): MaterialDto
    {
        return $this->materialDto(Material::query()->where('activo', true)->findOrFail($id));
    }

    public function centrosReceptores(MaterialDto $material): array
    {
        return $this->centrosPorMaterial([$material])[$material->id] ?? [];
    }

    public function centrosPorMaterial(array $materiales): array
    {
        $ids = array_map(fn (MaterialDto $material) => $material->id, $materiales);

        return CentroAcopio::query()->where('activo', true)->whereHas('materiales', fn ($query) => $query->whereIn('materiales.id', $ids))
            ->with(['materiales' => fn ($query) => $query->whereIn('materiales.id', $ids)->select('materiales.id')])
            ->orderBy('nombre')->orderBy('id')->get(['id', 'nombre'])
            ->flatMap(fn (CentroAcopio $centro) => $centro->materiales->map(fn (Material $material) => [
                'material' => $material->id, 'id' => $centro->id, 'nombre' => $centro->nombre,
            ]))->groupBy('material')->map(fn ($centros) => $centros->unique('id')->values()->all())->all();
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
        return new MaterialDto($material->id, $material->nombre, $material->categoria, $material->puntos_por_kg,
            $material->activo, $material->unidad, $material->puntos_por_pieza, (bool) $material->puntos_pendientes,
            $material->descripcion, $material->imagen ? route('materiales.imagen', $material) : null);
    }

    private function centroDto(CentroAcopio $centro): CentroDto
    {
        return new CentroDto($centro->id, $centro->nombre, $centro->direccion, $centro->latitud, $centro->longitud,
            $centro->horario, $centro->telefono, $centro->activo, $centro->colonia, $centro->codigo_publico);
    }
}
