<?php

namespace App\Paneles;

use App\Auth\IdentidadEcoSuma;

interface DatosPanel
{
    /** @return list<array{id:int, material:string, centro:string, kilos:float, estado:string, fecha:string}> */
    public function reciclajes(IdentidadEcoSuma $actor): array;

    /** @return list<array{concepto:string, puntos:int, fecha:string}> */
    public function movimientos(IdentidadEcoSuma $actor): array;

    /** @return list<array{nombre:string, descripcion:string, puntos:int}> */
    public function beneficios(IdentidadEcoSuma $actor): array;

    /** @return list<array{beneficio:string, puntos:int, estado:string, fecha:string}> */
    public function canjes(IdentidadEcoSuma $actor): array;

    /** @return list<array{nombre:string, correo:string, rol:string, centro:string}> */
    public function usuarios(IdentidadEcoSuma $actor): array;

    public function registrarEntrega(IdentidadEcoSuma $actor, int $ciudadano, string $material, float $kilos): void;

    public function resolverEntrega(IdentidadEcoSuma $actor, int $registro, string $estado): void;

    public function crearPersonal(IdentidadEcoSuma $actor, string $nombre, string $correo, int $centro): void;
}
