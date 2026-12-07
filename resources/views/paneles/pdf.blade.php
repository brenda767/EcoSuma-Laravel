<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><style>
@page{margin:35px 36px 48px}body{font-family:DejaVu Sans,sans-serif;color:#1f3327;font-size:9pt}
h1{color:#174b35;font-size:17pt;margin:4pt 0}header{background:#e4f0d8;padding:9pt;border-top:3pt solid #174b35}
table{width:100%;border-collapse:collapse;margin-top:12px;table-layout:fixed}th,td{padding:6px;border:1px solid #c8d8cc;overflow-wrap:break-word}
th{background:#174b35;color:white;text-align:left}thead{display:table-header-group}tr:nth-child(even){background:#f3f7f1}tr{page-break-inside:avoid}
.grafica{page-break-inside:avoid;margin:10pt 0}.grafica td{border:0;background:#fff}.barra{height:8pt;background:#297a54}
.marca{display:block;width:92pt;height:auto}.encabezado{margin:0}.encabezado td{border:0;background:#e4f0d8;padding:2pt 7pt}.encabezado td:first-child{width:104pt}.grafica td{padding:2pt 5pt}.grafica .barra{height:6pt}.entorno{font-size:7pt;color:#475b4e}.resumen{color:#174b35;border-bottom:1px solid #b7cdb7;padding-bottom:5pt}
.cantidad{text-align:right;font-variant-numeric:tabular-nums}
.colonias th,.colonias td{font-size:7.4pt;padding:4pt 2pt}.colonias th:first-child{width:15%}.colonias th:nth-child(10){width:13%}
.institucional{font-size:8pt;letter-spacing:1pt;font-weight:bold;color:#345f49}.resumen{background:#eef5e9;padding:8pt;line-height:1.5}
.seccion{font-size:12pt;color:#174b35;margin:14pt 0 4pt;page-break-after:avoid}
.registros th,.registros td{word-wrap:break-word;vertical-align:top}.registros thead{display:table-header-group}
.grafica-barras{page-break-inside:auto}.grafica-barras tr{page-break-inside:avoid}
</style></head>
<body>
<header>
    <table class="encabezado"><tr><td><img class="marca" src="data:image/jpeg;base64,{{ base64_encode(file_get_contents(public_path('imagenes/logo-ecosuma-pdf.jpg'))) }}" alt="EcoSuma. Cada acción suma"></td><td>
    <div class="institucional">ECOSUMA · REPORTE INSTITUCIONAL</div><h1>{{ $titulo }}</h1>Fecha de emisión: {{ now('America/Mexico_City')->format('d/m/Y H:i') }} · Responsable: {{ \App\Support\PresentacionEcoSuma::texto($responsable ?? auth()->user()?->name ?? $perfil) }} ({{ $perfil }})
    @if($centro)<br>Centro de acopio {{ $centro->codigo_publico }} · {{ $centro->nombre }}@endif
    </td></tr></table>
</header>
@php
    $periodos = ['todos'=>'Todos los registros','hoy'=>'Hoy','semana'=>'Semanal','mes'=>'Mensual','mes-anterior'=>'Mes anterior','ano'=>'Anual','personalizado'=>'Personalizado'];
    $periodo = $periodos[$filtros['periodo'] ?? ''] ?? (isset($filtros['desde']) || isset($filtros['hasta']) ? 'Personalizado' : 'Todos los registros');
@endphp
<p><strong>Período</strong> {{ $periodo }} · <strong>Fecha inicial</strong> {{ isset($filtros['desde']) ? \Illuminate\Support\Carbon::parse($filtros['desde'])->format('d/m/Y') : ($rangoDatos[0] ?? 'No aplica') }} · <strong>Fecha final</strong> {{ isset($filtros['hasta']) ? \Illuminate\Support\Carbon::parse($filtros['hasta'])->format('d/m/Y') : ($rangoDatos[1] ?? 'No aplica') }}</p>
@php($etiquetasCriterios = ['codigo_centro'=>'Código de centro','periodo'=>'Período','desde'=>'Fecha inicial','hasta'=>'Fecha final','codigo'=>'Código ECO','nombre_ciudadano'=>'Nombre o apellidos','correo_busqueda'=>'Correo electrónico','centro_id'=>'Centro','material_id'=>'Material','q'=>'Texto','colonia'=>'Colonia','estado'=>'Estado','folio'=>'Folio','beneficio'=>'Beneficio','disponibilidad'=>'Disponibilidad','min_puntos'=>'EcoPuntos mínimos','max_puntos'=>'EcoPuntos máximos','ubicacion'=>'Ubicación','categoria'=>'Categoría','ciudadano'=>'Ciudadano'])
<p><strong>Criterios de búsqueda</strong> · @forelse(array_filter(\Illuminate\Support\Arr::except($filtros, ['por_pagina', 'periodo', 'desde', 'hasta']), fn ($v) => $v !== null && $v !== '') as $campo => $valor)
    {{ $etiquetasCriterios[$campo] ?? $campo }} = {{ match ($campo) {
        'centro_id' => sprintf('CA-%03d', $valor),
        'material_id' => \App\Models\Material::find($valor)?->nombre ?? 'Sin coincidencias',
        default => $valor === '__sin_colonia' ? 'Sin colonia registrada' : $valor,
    } }}{{ $loop->last ? '' : ' · ' }}
    @empty Todos @endforelse</p>
<div class="resumen"><strong>Resumen de resultados</strong><br>@foreach($totales as $nombre => $valor) {{ $nombre }}: {{ $valor }}{{ $loop->last ? '' : ' · ' }} @endforeach</div>
@if($seccion === 'reportes')<p>Acept. aceptadas · Pend. pendientes · Rech. rechazadas. Kg y piezas validadas. Abonos y débitos expresados en EcoPuntos.</p>@endif
<h2 class="seccion">Registros del reporte</h2>
<table class="registros {{ $seccion === 'reportes' ? 'colonias' : '' }}">
    <thead><tr>@foreach($encabezados as $encabezado)<th>{{ $encabezado }}</th>@endforeach</tr></thead>
    <tbody>@forelse($filas as $fila)<tr>@foreach($fila as $valor)<td class="{{ is_numeric($valor) ? 'cantidad' : '' }}">{{ $valor }}</td>@endforeach</tr>
        @empty <tr><td colspan="{{ count($encabezados) }}">Sin resultados para los filtros seleccionados.</td></tr>@endforelse</tbody>
</table>
@if($detalleMateriales->isNotEmpty())
    <h2 style="page-break-after:avoid">Materiales validados por colonia</h2>
    @foreach($detalleMateriales as $colonia)
        <h3 style="page-break-after:avoid">{{ $colonia->colonia ?? 'Sin colonia registrada' }}</h3>
        @foreach(array_chunk($colonia->materiales_lista, 6) as $lote)
            <p>{{ implode(' · ', $lote) }}</p>
        @endforeach
    @endforeach
@endif
@if($tendencia || $serie)<h2 class="seccion">Visualización de resultados</h2>@endif
@if($tendencia)
    <section class="grafica">
        <strong>EcoPuntos otorgados por mes</strong><br>
        <img width="440" height="144" src="{{ $tendencia }}" alt="Tendencia mensual de EcoPuntos">
        <p>@foreach($serie as $mes => $valor) {{ $mes }} · {{ number_format($valor) }}{{ $loop->last ? '' : ' | ' }} @endforeach</p>
    </section>
@elseif($serie)
    <table class="grafica grafica-barras">
        <thead><tr><th colspan="3">{{ $titulo }} · {{ $seccion === 'movimientos' ? 'EcoPuntos' : ($seccion === 'centros' ? 'materiales aceptados' : ($seccion === 'canjes' ? 'canjes' : 'registros')) }}</th></tr></thead>
        <tbody>
        @foreach($serie as $etiqueta => $valor)
            <tr><td style="width:35%">{{ $etiqueta }}</td><td style="width:55%"><div class="barra" style="width:{{ max($serie) ? 100*$valor/max($serie) : 0 }}%"></div></td><td>{{ $valor }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif
</body>
</html>
