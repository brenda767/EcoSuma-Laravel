@extends('catalogo.layout')
@section('titulo', $seccion === 'resumen' ? $titulo : $menu[$seccion])
@section('contenido')
    <section class="eco-dashboard-content" aria-labelledby="titulo-panel">
            <header class="eco-panel-header">
                <h1 id="titulo-panel">{{ $modo ? ($acopio ? 'Consultas generales' : 'Reportes y consultas') : ($seccion === 'resumen' ? $titulo : $menu[$seccion]) }}</h1>
                @if($modo)
                    <p>Explora los resultados por período y criterios de la consulta.</p>
                @endif
                @if($acopio && $actor->centro)
                    <p>{{ implode(' · ', array_filter([$actor->centro->codigo_publico ?? null, $actor->centro->nombre ?? null])) }}</p>
                @endif
            </header>
            @if(session('mensaje'))<div class="eco-notice eco-panel-notice eco-respuesta" role="status">
                @include('perfil.personaje',['preferencias'=>$actor->ecopersonaje ?? [],'vistaPrevia'=>false,'animo'=>'alegre'])
                <p>{{ session('mensaje') }}</p></div>@endif
            @if($errors->any())
                <div class="eco-notice eco-validation eco-respuesta" role="alert">
                    @include('perfil.personaje',['preferencias'=>$actor->ecopersonaje ?? [],'vistaPrevia'=>false,'animo'=>'preocupado'])
                    <div><strong>Revisa la información ingresada</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                </div>
            @endif

            @if($seccion === 'resumen')
                <div class="eco-bienvenida eco-card">
    <div><h2>Hola, {{ \App\Support\PresentacionEcoSuma::texto($actor->name) }}</h2>
        @if($acopio)
            @isset($indicadores['Entregas pendientes'])<p>{{ $indicadores['Entregas pendientes'] }} entregas pendientes en tu centro.</p>@endisset
            <a class="eco-button-secondary" href="{{ isset($sesionOperativa) ? route('ktor.panel', 'entregas') : route('panel.acopio', 'reciclajes') }}">Abrir entregas</a>
        @else<p>Consulta el impacto de EcoSuma en el período seleccionado.</p>@endif
    </div>
    <div class="eco-bienvenida-figuras">
        <div class="eco-marca-panel">@include('navegacion.marca')</div>
        @include('perfil.personaje', ['preferencias' => $actor->ecopersonaje ?? [], 'vistaPrevia' => false,'animo'=>'saludo'])
    </div>
</div>
@if(!empty($error) && isset($sesionOperativa))
    <p class="eco-notice eco-validation" role="alert">{{ $error }}</p>
@endif
@include('paneles.dashboard')
            @elseif(isset($sesionOperativa))
                @include('paneles.modulos-ktor')
            @elseif($acopio && $seccion === 'materiales')
                @include('paneles.aceptacion')
            @else
                @if(!$modo && $seccion === 'usuarios' && !$acopio) @include('paneles.usuarios') @endif
                @if(!$modo && $seccion === 'usuarios' && $acopio)<a class="eco-button" href="{{ route('gestion.ciudadanos.nuevo') }}">Registrar ciudadano</a>@endif
                @if(!$modo && $seccion === 'centros' && !$acopio)<div class="eco-acciones eco-operaciones-centros"><a class="eco-button" href="{{ route('gestion.centros.nuevo') }}">Registrar centro</a><a class="eco-button-secondary" href="{{ route('panel.administrador', ['seccion'=>'reportes-y-consultas','tipo'=>'centros']) }}">Consultar reportes de centros</a></div>@endif
                @if(!$modo && in_array($seccion, ['talleres','campanas','beneficios'], true) && !$acopio)<a class="eco-button" href="{{ route('programas.editar', $seccion) }}">Crear {{ ['talleres'=>'taller','campanas'=>'campaña','beneficios'=>'beneficio'][$seccion] }}</a>@endif
                @if($acopio && !$modo && $seccion === 'reciclajes') @include('paneles.form-entrega') @endif
                @if(!$acopio && !$modo && $seccion === 'canjes') @include('paneles.form-canje') @endif
                @if($acopio && $seccion === 'centros') @include('paneles.mi-centro') @endif
                @if(!$acopio || $seccion !== 'centros' || request('pestana') === 'otros')
                    @if($modo || ($seccion === 'reportes' || ($acopio && $seccion === 'centros'))) @include('paneles.filtros') @endif
                    @if(!empty($totalesConsulta))
                        <p class="eco-periodo">{{ $filas->total() }} resultados encontrados
                            @if(!empty($filtros['desde']) || !empty($filtros['hasta'])) · Período {{ $filtros['desde'] ?? 'desde el inicio' }} a {{ $filtros['hasta'] ?? 'la fecha disponible' }}@endif
                        </p>
                        <dl class="eco-grid eco-indicadores eco-stats">
                            @foreach($totalesConsulta as $nombreIndicador => $valor)
                                <div class="eco-card"><dt>{{ $nombreIndicador }}</dt><dd>{{ $valor }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                    @if(!empty($serieConsulta))
                        @include('paneles.grafica', ['tituloGrafica' => $modo === 'otorgados' ? 'EcoPuntos otorgados por mes' : 'Distribución de resultados', 'serie' => $serieConsulta, 'tipoGrafica' => $modo === 'otorgados' ? 'linea' : 'horizontal'])
                    @endif
                    @if($seccion === 'usuarios' && !$modo)
                        @include('paneles.busqueda-personas')
                    @elseif(($modo === 'usuarios' ? $resumenCiudadanos->isEmpty() : $filas->isEmpty()) && ($modo || $seccion === 'reportes'))
                        <div class="eco-card eco-respuesta">@include('perfil.personaje',['preferencias'=>$actor->ecopersonaje ?? [],'vistaPrevia'=>false,'animo'=>'pensativo'])
                            <p>No encontramos coincidencias. Intenta cambiar tus opciones de búsqueda.</p></div>
                    @elseif($modo === 'usuarios')
                        @include('paneles.tabla', ['encabezados' => ['Colonia', 'Ciudadanos registrados'], 'registros' => $resumenCiudadanos, 'filas' => null])
                    @else
                        @include('paneles.consultas')
                    @endif
                    @unless($seccion === 'usuarios')<div class="eco-pagination">{{ $filas->onEachSide(1)->links('paneles.paginacion') }}</div>@endunless
                @endif
            @endif
    </section>
@endsection
