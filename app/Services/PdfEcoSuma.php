<?php

namespace App\Services;

use App\Models\CentroAcopio;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;

final class PdfEcoSuma
{
    public function descargar(string $seccion, string $titulo, Collection $filas, array $filtros, ?string $modo = null, ?CentroAcopio $centro = null)
    {
        $fecha = fn ($r) => $r->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i');
        $ciudadano = fn ($r) => $r->ciudadano->name.' · '.$r->ciudadano->codigo_ciudadano;
        $columnas = match ($seccion) {
            'usuarios' => ['Código ECO' => 'codigo_ciudadano', 'Nombre' => 'name', 'Correo' => 'email', 'Colonia' => 'colonia', 'Rol' => 'rol.value'],
            'centros' => ['Centro' => fn ($r) => $r->codigo_publico.' · '.$r->nombre, 'Dirección' => 'direccion', 'Colonia' => 'colonia', 'Horario' => 'horario',
                'Responsable' => 'responsable', 'Materiales aceptados' => fn ($r) => $r->materiales->pluck('nombre')->implode(', ')],
            'materiales', 'catalogo' => ['Material' => 'nombre', 'Categoría' => fn ($m) => \App\Support\PresentacionEcoSuma::texto($m->categoria), 'Unidad' => 'unidad', 'Puntos por unidad' => fn ($m) => $m->tasa()],
            'consultas', 'reciclajes' => ['Folio' => fn ($r) => '#'.$r->id, 'Ciudadano' => $ciudadano,
                'Centro' => fn ($r) => $r->centro->codigo_publico.' · '.\App\Support\PresentacionEcoSuma::texto($r->centro->nombre), 'Material' => 'material.nombre', 'Cantidad' => fn ($r) => $r->cantidad().' '.($r->unidad === 'pieza' && $r->piezas !== 1 ? 'piezas' : $r->unidad),
                'Estado' => 'estado', 'Fecha' => $fecha],
            'movimientos' => ['Ciudadano' => $ciudadano, 'Centro' => fn ($m) => $m->reciclaje?->centro->nombre ?? $m->canje?->centro?->nombre,
                'Origen' => fn ($m) => $m->reciclaje?->material->nombre ?? ($m->canje ? $m->canje->folio_publico.' · '.$m->canje->beneficio->nombre : null), 'EcoPuntos' => 'puntos', 'Fecha' => $fecha],
            'canjes' => ['Folio' => 'folio_publico', 'Ciudadano' => $ciudadano, 'Beneficio' => 'beneficio.nombre', 'Operador' => 'operador.name',
                'EcoPuntos' => 'puntos', 'Fecha' => $fecha],
            'historial' => ['Operación' => fn ($r) => \App\Support\PresentacionEcoSuma::operacion($r->tipo),
                'Fecha' => fn ($r) => \Illuminate\Support\Carbon::parse($r->created_at, 'UTC')->timezone('America/Mexico_City')->format('d/m/Y H:i')],
            'talleres' => ['Taller' => 'nombre', 'Fecha' => 'fecha', 'Horario' => 'horario', 'Ubicación' => 'ubicacion', 'Cupo' => 'cupo', 'Estado' => 'estado'],
            'campanas' => ['Campaña' => 'nombre', 'Inicio' => 'desde', 'Fin' => 'hasta', 'Estado' => 'estado',
                'Centros' => fn ($r) => $r->centros->pluck('nombre')->implode(', '), 'Materiales' => fn ($r) => $r->materiales->pluck('nombre')->implode(', ')],
            'beneficios' => ['Beneficio' => 'nombre', 'EcoPuntos' => 'puntos', 'Existencias' => 'stock', 'Inicio' => 'desde', 'Fin' => 'hasta', 'Estado' => fn ($r) => $r->activo ? 'Activo' : 'Inactivo'],
            'reportes' => ['Colonia' => fn ($r) => $r->colonia ?? 'Sin colonia registrada', 'Registro' => 'registrados',
                'Participan' => 'participantes', 'Entregas' => 'total', 'Acept.' => 'aceptadas', 'Pend.' => 'pendientes', 'Rech.' => 'rechazadas',
                'Kg' => fn ($r) => number_format($r->total_gramos / 1000, 3), 'Piezas' => 'total_piezas',
                'Materiales' => fn ($r) => count($r->materiales_lista), 'Abonos' => 'otorgados', 'Débitos' => 'utilizados', 'Canjes' => 'canjes'],
        };
        $detalleMateriales = $seccion === 'reportes' ? $filas->filter(fn ($r) => $r->materiales_lista) : collect();
        $serie = $seccion === 'reportes' || $centro ? [] : SerieReporteEcoSuma::obtener($seccion, $filas, $modo);
        $tendencia = $modo === 'otorgados' && $serie ? $this->tendencia($serie) : null;
        $totales = SerieReporteEcoSuma::totales($seccion, $filas);
        [$inicio, $fin] = match ($seccion) {
            'reportes' => ['fecha_inicio', 'fecha_fin'],
            'campanas' => ['desde', 'hasta'],
            'talleres' => ['fecha', 'fecha'],
            default => ['created_at', 'created_at'],
        };
        $primeraFecha = $filas->pluck($inicio)->filter()->min();
        $ultimaFecha = $filas->pluck($fin)->filter()->max();
        $zonaOrigen = in_array($seccion, ['campanas', 'talleres'], true) ? 'America/Mexico_City' : 'UTC';
        $rangoDatos = array_map(fn ($fecha) => $fecha
            ? \Illuminate\Support\Carbon::parse($fecha, $zonaOrigen)->timezone('America/Mexico_City')->format('d/m/Y')
            : 'No aplica', [$primeraFecha, $ultimaFecha]);
        if ($seccion === 'usuarios' && $modo === 'usuarios') {
            $filas = SerieReporteEcoSuma::ciudadanosPorColonia($filas);
            $columnas = ['Colonia' => 'colonia', 'Ciudadanos registrados' => 'total'];
            $filtros = \Illuminate\Support\Arr::except($filtros, ['ciudadano', 'nombre_ciudadano', 'codigo', 'correo_busqueda']);
        }
        $filas = $filas->map(fn ($fila) => array_map(fn ($campo) => (is_string($campo) ? data_get($fila, $campo) : $campo($fila))
            ?? ($campo === 'colonia' ? 'Sin colonia registrada' : '—'), $columnas));
        $html = view('paneles.pdf', ['encabezados' => array_keys($columnas), 'perfil' => auth()->user()?->rol->value]
            + compact('titulo', 'filas', 'filtros', 'totales', 'serie', 'seccion', 'tendencia', 'rangoDatos', 'detalleMateriales', 'centro'))->render();

        return $this->renderizar($html, $seccion, $filas->count(), count($columnas));
    }

    public function reporteKtor(string $titulo, array $filas, array $columnas, array $filtros,
        string $responsable, string $perfil): \Illuminate\Http\Response
    {
        $encabezados = array_values($columnas);
        $seccion = isset($columnas['etiquetaColonia']) ? 'reportes' : 'reciclajes';
        $filtros = array_filter(['desde' => $filtros['fechaInicio'] ?? null, 'hasta' => $filtros['fechaFin'] ?? null,
            'colonia' => $filtros['colonia'] ?? null]);
        $totales = ['Grupos' => count($filas)];
        $filas = array_map(static fn ($fila) => array_map(static fn ($campo) => $fila->{$campo} ?? '—', $columnas), $filas);
        $html = view('paneles.pdf', compact('titulo', 'filas', 'encabezados', 'filtros', 'totales', 'seccion', 'responsable', 'perfil')
            + ['centro' => null, 'rangoDatos' => [], 'serie' => [], 'tendencia' => null, 'detalleMateriales' => collect()])->render();

        return $this->renderizar($html, 'reciclaje-ktor', count($filas), count($columnas));
    }

    private function renderizar(string $html, string $seccion, int $cantidad, int $columnas): \Illuminate\Http\Response
    {
        $opciones = new Options(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $pdf = new Dompdf($opciones);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('letter', $columnas >= 6 ? 'landscape' : 'portrait');
        $limite = ini_get('memory_limit');
        $bytes = ini_parse_quantity($limite);
        if ($cantidad > 150 && $bytes > 0 && $bytes < 384 * 1024 * 1024) {
            ini_set('memory_limit', '384M');
        }
        $limiteSegundos = (int) ini_get('max_execution_time');
        if ($cantidad > 150 && $limiteSegundos > 0 && $limiteSegundos < 90) {
            set_time_limit(90);
        }
        $pdf->render();
        $lienzo = $pdf->getCanvas();
        $fuente = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $pie = $lienzo->get_height() - 28;
        $lienzo->page_text(36, $pie, 'EcoSuma · Cada acción suma', $fuente, 8);
        $lienzo->page_text($lienzo->get_width() - 112, $pie, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fuente, 8);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="ecosuma-'.$seccion.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function tendencia(array $serie): string
    {
        $puntos = SerieReporteEcoSuma::puntosDeLinea($serie);
        $linea = implode(' ', array_map(fn ($p) => implode(',', $p), $puntos));
        $circulos = implode('', array_map(fn ($p) => '<circle cx="'.$p[0].'" cy="'.$p[1].'" r="3" fill="#297a54"/>', $puntos));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="360" height="118" viewBox="0 0 360 118">'
            .'<polyline points="'.$linea.'" fill="none" stroke="#297a54" stroke-width="2"/>'.$circulos.'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
