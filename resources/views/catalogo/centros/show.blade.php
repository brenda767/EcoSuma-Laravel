@extends('catalogo.layout')
@section('titulo'){{ $centro->nombre }}@endsection
@section('descripcion'){{ 'Consulta la ubicación, horario y materiales aceptados por el centro de acopio '.$centro->nombre.'.' }}@endsection
@section('contenido')
    <a class="eco-back" href="{{ route('centros.index') }}">← Todos los centros de acopio</a>
    <header class="eco-card eco-ficha-cabecera">
        <span class="eco-stat-icon">@include('navegacion.icono',['icono'=>'mapa'])</span>
        <div>@if($centro->codigo)<p>{{ $centro->codigo }}</p>@endif
            <h1>{{ $centro->nombre }}</h1><p>{{ $centro->direccion }} @if($centro->colonia) · {{ $centro->colonia }}@endif</p>
        </div>
    </header>
    <dl class="eco-details">
        <div><dt>Horario</dt><dd>{{ $centro->horario !== '' ? $centro->horario : 'Sin información' }}</dd></div>
        <div><dt>Teléfono</dt><dd>{{ $centro->telefono !== '' ? $centro->telefono : 'Sin información' }}</dd></div>
        @if($centro->latitud !== null && $centro->longitud !== null)
            <div><dt>Coordenadas</dt><dd>{{ $centro->latitud }}, {{ $centro->longitud }}</dd></div>
        @endif
    </dl>
    @if($centro->latitud !== null && $centro->longitud !== null && abs($centro->latitud) <= 90 && abs($centro->longitud) <= 180)
        @include('catalogo.centros.mapa', ['puntos' => [[
            'nombre' => $centro->nombre, 'direccion' => $centro->direccion, 'horario' => $centro->horario,
            'latitud' => $centro->latitud, 'longitud' => $centro->longitud, 'url' => route('centros.show', $centro->id),
        ]], 'tituloMapa' => 'Ubicación del centro de acopio', 'geolocalizar' => false])
    @endif
    @if($aceptados !== null)
        <section class="eco-accepted" aria-labelledby="materiales-aceptados">
            <h2 id="materiales-aceptados" class="eco-demo-heading">Materiales aceptados</h2>
            <ul class="eco-grid">
                @forelse($aceptados as $material)
                    <li class="eco-card"><a class="eco-text-link" href="{{ route('materiales.show', $material->id) }}">{{ $material->nombre }}</a>@if(in_array($material->unidad, ['pieza', 'kg'], true))<p>Recepción por {{ $material->unidad === 'pieza' ? 'pieza' : 'kilogramo' }}</p>@endif</li>
                @empty
                    <li class="eco-notice">Este centro aún no tiene materiales habilitados.</li>
                @endforelse
            </ul>
        </section>
    @endif
@endsection
