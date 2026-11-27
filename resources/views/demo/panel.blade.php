@extends('catalogo.layout')
@section('titulo', $menu[$seccion])
@section('contenido')
    @php
        $perfil = match ($actor->rol->value) {
            'CIUDADANO' => 'Ciudadano',
            'ACOPIO' => 'Acopio',
            'ADMINISTRADOR' => 'Administrador',
        };
    @endphp
    <div class="eco-dashboard">
        <aside class="eco-sidebar">
            <span class="eco-demo-label">Demostración local</span>
            <strong>{{ $perfil }}</strong>
            <p>{{ $actor->nombre }}</p>
            <nav aria-label="Navegación del panel">
                @foreach($menu as $clave => $etiqueta)
                    <a href="{{ route('demo.panel', $clave) }}" @if($clave === $seccion) aria-current="page" @endif>{{ $etiqueta }}</a>
                @endforeach
            </nav>
            <div class="eco-sidebar-actions">
                <a href="{{ route('demo.inicio') }}">Cambiar perfil</a>
                <form method="post" action="{{ route('demo.salir') }}">
                    @csrf
                    <button type="submit">Salir y reiniciar datos</button>
                </form>
            </div>
        </aside>
        <section class="eco-dashboard-content" aria-labelledby="demo-titulo">
            <header class="eco-hero eco-dashboard-header">
                <h1 id="demo-titulo">{{ $seccion === 'resumen' ? 'Panel de '.$perfil : $menu[$seccion] }}</h1>
                <p>{{ $actor->centroId ? $centros[$actor->centroId] : 'Datos ficticios de EcoSuma' }}</p>
            </header>
            @if(session('demo_mensaje'))
                <p class="eco-notice eco-panel-notice" role="status">{{ session('demo_mensaje') }}</p>
            @endif
            @if($errors->any())
                <div class="eco-notice eco-validation eco-panel-notice" role="alert">
                    <strong>Revisa los datos ingresados</strong>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            @switch($seccion)
                @case('resumen')
                    <dl class="eco-grid eco-indicadores">
                        <div class="eco-card"><dt>Entregas</dt><dd>{{ count($filas) }}</dd></div>
                        <div class="eco-card"><dt>Kilogramos validados</dt><dd>{{ number_format($totalKg, 1, '.', ',') }} <small>kg</small></dd></div>
                        @if($saldo !== null)
                            <div class="eco-card"><dt>EcoPuntos disponibles</dt><dd>{{ $saldo }}</dd></div>
                        @else
                            <div class="eco-card"><dt>Pendientes</dt><dd>{{ count(array_filter($filas, fn ($fila) => $fila['estado'] === 'Pendiente')) }}</dd></div>
                        @endif
                    </dl>
                    <h2 class="eco-demo-heading">Actividad de reciclaje</h2>
                    @include('demo.entregas', ['acciones' => false])
                    @break
                @case('reciclajes')
                @case('consultas')
                    @if($actor->rol->value === 'ACOPIO')
                        @include('demo.form-entrega')
                    @endif
                    @include('demo.filtros')
                    @include('demo.entregas', ['acciones' => $actor->rol->value === 'ACOPIO'])
                    @break
                @case('reportes')
                    @include('demo.filtros')
                    <dl class="eco-grid eco-indicadores">
                        <div class="eco-card"><dt>Entregas del reporte</dt><dd>{{ count($filas) }}</dd></div>
                        <div class="eco-card"><dt>Kilogramos validados</dt><dd>{{ number_format($totalKg, 1, '.', ',') }} <small>kg</small></dd></div>
                    </dl>
                    <section class="eco-card eco-report" aria-labelledby="reporte-centros">
                        <h2 id="reporte-centros">Kilogramos validados por centro</h2>
                        @forelse(collect($filas)->groupBy('centro') as $centro => $entregas)
                            @php($kilos = $entregas->where('estado', 'Validado')->sum('kilos'))
                            <div class="eco-report-row">
                                <span>{{ $centro }} <strong>{{ number_format($kilos, 1, '.', ',') }} kg</strong></span>
                                <meter aria-label="{{ $centro }}" value="{{ $kilos }}" max="{{ max($totalKg, 1) }}">{{ $kilos }} kg</meter>
                            </div>
                        @empty
                            <p>No hay entregas para los filtros seleccionados.</p>
                        @endforelse
                    </section>
                    @break
                @case('usuarios')
                    @include('demo.usuarios')
                    @break
                @case('beneficios')
                    <div class="eco-grid">
                        @foreach($filas as $beneficio)
                            <article class="eco-card">
                                <h2>{{ $beneficio['nombre'] }}</h2><p>{{ $beneficio['descripcion'] }}</p>
                                <strong class="eco-puntos">{{ $beneficio['puntos'] }} EcoPuntos</strong>
                            </article>
                        @endforeach
                    </div>
                    @break
                @case('ecopuntos')
                    <dl class="eco-grid eco-indicadores"><div class="eco-card"><dt>EcoPuntos disponibles</dt><dd>{{ $saldo }}</dd></div></dl>
                    @include('demo.tabla', ['encabezados' => ['Concepto', 'EcoPuntos', 'Fecha'], 'columnas' => ['concepto', 'puntos', 'fecha']])
                    @break
                @case('canjes')
                    @include('demo.tabla', ['encabezados' => ['Beneficio', 'EcoPuntos usados', 'Estado', 'Fecha'], 'columnas' => ['beneficio', 'puntos', 'estado', 'fecha']])
                    @break
            @endswitch
        </section>
    </div>
@endsection
