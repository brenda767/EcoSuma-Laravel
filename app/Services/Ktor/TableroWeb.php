<?php

declare(strict_types=1);

namespace App\Services\Ktor;

use Carbon\CarbonImmutable;
use stdClass;

final readonly class TableroWeb
{
    public function __construct(private KtorClient $ktor) {}

    public function obtener(SesionWeb $sesion, array $fechas): array
    {
        $admin = $sesion->esAdministrador();
        $base = '/api/web/'.($admin ? 'admin' : 'acopio').'/estadisticas/';
        $filtros = array_filter([
            'fechaInicio' => $fechas['desde'] ?? null, 'fechaFin' => $fechas['hasta'] ?? null,
            'idCentro' => $fechas['centro_id'] ?? null,
        ]);
        if ($filtros === []) {
            $tablero = $this->ktor->web('GET', $base.'dashboard', $sesion->token);
        } else {
            $tablero = [
                'desde' => $filtros['fechaInicio'] ?? null, 'hasta' => $filtros['fechaFin'] ?? null,
                'reciclaje' => $this->ktor->web('GET', $base.'reciclaje', $sesion->token, query: $filtros, collection: true),
                'series' => (object) ['RECICLAJE' => $this->ktor->web('GET', $base.'series', $sesion->token,
                    query: $filtros + ['dominio' => 'RECICLAJE', 'grano' => 'MES'], collection: true)],
            ];
            if ($admin && ! isset($filtros['idCentro'])) {
                $tablero['ecoPuntos'] = $this->ktor->web('GET', $base.'ecopuntos', $sesion->token, query: $filtros, collection: true);
                $tablero['canjes'] = $this->ktor->web('GET', $base.'canjes', $sesion->token, query: $filtros, collection: true);
                $tablero['series']->ECOPUNTOS = $this->ktor->web('GET', $base.'series', $sesion->token,
                    query: $filtros + ['dominio' => 'ECOPUNTOS', 'grano' => 'MES'], collection: true);
            }
        }

        if (! is_array($tablero['reciclaje'] ?? null) || ! (($tablero['series'] ?? null) instanceof stdClass)) {
            throw new KtorException(502, 'EcoSuma devolvió un resumen de estadísticas incompatible.');
        }

        $indicadores = [];
        $graficas = [];
        $seriesAdicionales = [];
        $reciclaje = collect($tablero['reciclaje']);
        if ($reciclaje->isNotEmpty()) {
            foreach ([
                'Entregas registradas' => 'total', 'Entregas pendientes' => 'pendientes',
                'Entregas confirmadas' => 'validadas', 'Entregas rechazadas' => 'rechazadas',
                'Kilogramos validados' => 'kg', 'Piezas validadas' => 'piezas',
            ] as $etiqueta => $campo) {
                if ($reciclaje->every(fn ($dato) => is_numeric(data_get($dato, $campo)))) {
                    $indicadores[$etiqueta] = $reciclaje->sum($campo);
                }
            }
            $estados = ['Pendiente' => 'Entregas pendientes', 'Validado' => 'Entregas confirmadas', 'Rechazado' => 'Entregas rechazadas'];
            foreach ($estados as $etiqueta => $clave) {
                if (isset($indicadores[$clave])) {
                    $graficas['Estados de entregas'][$etiqueta] = $indicadores[$clave];
                }
            }
        }
        if (is_array($tablero['materiales'] ?? null)) {
            $indicadores['Materiales aceptados'] = count($tablero['materiales']);
        }
        $puntos = collect($tablero['ecoPuntos'] ?? []);
        if ($puntos->count() === 1) {
            foreach (['EcoPuntos acreditados' => 'acumulados', 'EcoPuntos canjeados' => 'utilizadosNetos'] as $etiqueta => $campo) {
                $valor = data_get($puntos->first(), $campo);
                if (is_numeric($valor)) {
                    $indicadores[$etiqueta] = $valor + 0;
                }
            }
        }
        $canjes = collect($tablero['canjes'] ?? []);
        if ($canjes->isNotEmpty() && $canjes->every(fn ($dato) => is_numeric(data_get($dato, 'total')))) {
            $indicadores['Canjes registrados'] = $canjes->sum('total');
        }
        foreach ($tablero['catalogos'] ?? [] as $catalogo) {
            if (is_string($catalogo->indicador ?? null) && is_numeric($catalogo->valor ?? null)) {
                $indicadores[$this->etiqueta($catalogo->indicador)] = $catalogo->valor + 0;
            }
        }
        foreach (get_object_vars($tablero['series']) as $dominio => $serie) {
            if (! in_array($dominio, ['RECICLAJE', 'ECOPUNTOS', 'CANJES'], true) || ! is_array($serie)) {
                continue;
            }
            foreach ($serie as $dato) {
                if (! is_string($dato->periodoInicio ?? null) || ! is_string($dato->indicador ?? null)
                    || ! is_numeric($dato->valor ?? null)) {
                    continue;
                }
                if (! preg_match('/^\d{4}-\d{2}/D', $dato->periodoInicio, $periodo)) {
                    continue;
                }
                $unidad = is_string($dato->unidad ?? null) ? $this->etiqueta($dato->unidad) : '';
                $etiqueta = $this->etiqueta($dato->indicador).' por mes'.($unidad === '' ? '' : ' · '.$unidad);
                $graficas[$etiqueta][$periodo[0]] = $dato->valor + 0;
            }
        }

        foreach ($graficas as $titulo => &$serie) {
            if ($titulo !== 'Estados de entregas') {
                ksort($serie);
            }
        }
        unset($serie);

        $rangoTablero = array_values(array_filter([
            PresentacionPanel::fecha($tablero['desde'] ?? null, 'd/m/Y'), PresentacionPanel::fecha($tablero['hasta'] ?? null, 'd/m/Y'),
        ]));

        return compact('indicadores', 'graficas', 'seriesAdicionales', 'rangoTablero');
    }

    private function etiqueta(string $valor): string
    {
        return ucfirst(mb_strtolower(str_replace('_', ' ', $valor)));
    }
}
