@php
    $periodoActual = $fechas['periodo'] ?? (filled($fechas['desde'] ?? null) || filled($fechas['hasta'] ?? null) ? 'personalizado' : '');
@endphp
<form class="eco-card eco-periodo-dashboard eco-filtros-tablero" action="{{ route($rutaPanel) }}" method="get" data-eco-loading aria-label="Período del dashboard">
    <label><span>@include('navegacion.icono',['icono'=>'calendario']) Período</span><select name="periodo" data-periodo><option value="" @selected($periodoActual === '')>{{ isset($sesionOperativa) ? 'Período predeterminado' : 'Todos los registros' }}</option>
        <option value="personalizado" @selected($periodoActual === 'personalizado')>Personalizado</option>
        @foreach(['semana'=>'Últimos 7 días','mes'=>'Este mes','ano'=>'Últimos 12 meses'] as $opcion=>$etiqueta)<option value="{{ $opcion }}" @selected($periodoActual === $opcion)>{{ $etiqueta }}</option>@endforeach
    </select></label>
    <label data-fecha-personalizada>Fecha inicial<input name="desde" type="date" value="{{ $fechas['desde'] ?? '' }}"></label>
    <label data-fecha-personalizada>Fecha final<input name="hasta" type="date" value="{{ $fechas['hasta'] ?? '' }}"></label>
    @unless($acopio)
        <label><span>@include('navegacion.icono',['icono'=>'mapa']) Centro de acopio</span><select name="centro_id"><option value="">Todos</option>
            @foreach($centrosFiltro as $sede)<option value="{{ $sede->id }}" @selected(($fechas['centro_id'] ?? null) == $sede->id)>{{ implode(' · ', array_filter([$sede->codigo_publico ?? null, $sede->nombre])) }}</option>@endforeach
        </select></label>
    @endunless
    <div class="eco-filtros-actions"><button class="eco-button eco-action">@include('navegacion.icono',['icono'=>'reiniciar']) Actualizar período</button></div>
</form>
@php
    $grupos = [
        'Resumen de entregas'=>['Entregas registradas','Entregas pendientes','Entregas confirmadas','Entregas rechazadas'],
        'Impacto ambiental'=>['Kilogramos validados','Piezas validadas','Materiales aceptados'],
        'EcoPuntos'=>['EcoPuntos acreditados','EcoPuntos canjeados','Canjes registrados'],
    ];
    $otras = array_diff(array_keys($indicadores),array_merge(...array_values($grupos)));
    if($otras) $grupos['Comunidad y catálogo'] = $otras;
@endphp
@if(!empty($rangoTablero))<p class="eco-periodo">Período {{ implode(' – ', $rangoTablero) }}</p>@endif
<div class="eco-dashboard-indicadores">
@foreach($grupos as $grupo=>$claves)
@continue(!array_intersect(array_keys($indicadores), $claves))
<section class="eco-indicadores-grupo eco-card">
<h2>{{ $grupo }}</h2>
<dl class="eco-grid eco-indicadores eco-stats">
    @foreach(array_intersect_key($indicadores,array_flip($claves)) as $etiqueta => $valor)
        <div class="eco-indicador-dato">
            <dt>@include('navegacion.icono',['icono'=>match($grupo){'EcoPuntos'=>'canje','Impacto ambiental'=>'hoja','Resumen de entregas'=>'caja',default=>'persona'}]) {{ $etiqueta }}</dt>
            <dd data-metrica="{{ $etiqueta }}">{{ is_float($valor) ? rtrim(rtrim(number_format($valor, 3), '0'), '.') : number_format($valor) }}</dd>
        </div>
    @endforeach
</dl>
</section>
@endforeach
</div>
<section class="eco-dashboard-graficas" aria-labelledby="eco-tendencias"><h2 id="eco-tendencias">Tendencias del período</h2>
<div class="eco-chart-grid eco-chart-grid-tablero">
    @foreach(\Illuminate\Support\Arr::except($graficas, ['Participación ciudadana por colonia', 'Beneficios más canjeados', 'Materiales recibidos · entregas validadas']) as $tituloGrafica => $serie)
        @if($tituloGrafica === 'Cantidad reciclada por mes')
            @foreach($seriesAdicionales[$tituloGrafica] ?? ['Kilogramos' => $serie] as $unidad => $serieMensual)
                @include('paneles.grafica', ['tituloGrafica' => $tituloGrafica.' · '.$unidad, 'serie' => $serieMensual, 'tipoGrafica' => 'linea', 'unidadTendencia' => mb_strtolower($unidad)])
            @endforeach
            @continue
        @endif
        @include('paneles.grafica', ['tipoGrafica' => match(true) {
            $tituloGrafica === 'Estados de entregas' => 'pastel',
            $tituloGrafica === 'EcoPuntos otorgados y utilizados' => 'agrupada',
            str_contains($tituloGrafica, 'por mes') => 'linea',
            $tituloGrafica === 'Reciclajes por centro' => 'vertical',
            default => 'horizontal',
        },
            'seriesUnidades' => $seriesAdicionales[$tituloGrafica] ?? []])
    @endforeach
    @if($graficas === [] && isset($sesionOperativa))<p class="eco-notice">{{ $error ? 'Las gráficas no están disponibles en este momento.' : 'Sin datos de tendencias para este período.' }}</p>@endif
</div>
</section>
