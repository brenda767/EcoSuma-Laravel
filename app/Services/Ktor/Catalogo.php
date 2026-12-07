<?php

namespace App\Services\Ktor;

use App\Services\CatalogoPublico;
use stdClass;
use TypeError;

final readonly class Catalogo implements CatalogoPublico
{
    public function __construct(private KtorClient $client) {}

    /** @return list<Material> */
    public function materiales(): array
    {
        return $this->lista('/api/materiales', Material::fromArray(...));
    }

    public function material(string $id): Material
    {
        return $this->convertir($this->client->get("/api/materiales/{$id}"), Material::fromArray(...));
    }

    /** @return list<CentroAcopio> */
    public function centros(): array
    {
        return $this->lista('/api/centros-acopio', CentroAcopio::fromArray(...));
    }

    public function centro(string $id): CentroAcopio
    {
        return $this->convertir($this->client->get("/api/centros-acopio/{$id}"), CentroAcopio::fromArray(...));
    }

    public function centrosReceptores(Material $material): array
    {
        return array_map(
            static fn (CentroAcopio $centro): array => ['id' => $centro->id, 'nombre' => $centro->nombre],
            $this->lista("/api/materiales/{$material->id}/centros-acopio", CentroAcopio::fromArray(...)),
        );
    }

    public function aceptados(string $centro): array
    {
        return $this->lista("/api/centros-acopio/{$centro}/materiales", static function (array $fila): object {
            $id = $fila['idMaterial'] ?? null;
            $nombre = $fila['nombre'] ?? null;
            if (! is_int($id) || $id <= 0 || ! is_string($nombre) || trim($nombre) === '') {
                throw new KtorException(502, 'La API de EcoSuma devolvió una respuesta inesperada.');
            }

            return (object) ['id' => $id, 'nombre' => $nombre, 'unidad' => null];
        });
    }

    /** @return list<CentroCercano> */
    public function cercanos(float $latitud, float $longitud): array
    {
        return $this->lista('/api/centros-acopio/cercanos', CentroCercano::fromArray(...), compact('latitud', 'longitud'));
    }

    private function lista(string $path, callable $factory, array $query = []): array
    {
        return array_map(function (mixed $item) use ($factory): object {
            if (! $item instanceof stdClass) {
                throw new KtorException(502, 'La API de EcoSuma devolvió una respuesta inesperada.');
            }

            return $this->convertir((array) $item, $factory);
        }, $this->client->get($path, $query, collection: true));
    }

    private function convertir(array $data, callable $factory): object
    {
        try {
            return $factory($data);
        } catch (TypeError) {
            throw new KtorException(502, 'La API de EcoSuma devolvió una respuesta inesperada.');
        }
    }
}
