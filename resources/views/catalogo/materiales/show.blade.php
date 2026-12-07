@extends('catalogo.layout')
@section('titulo'){{ $material->nombre }}@endsection
@section('descripcion'){{ 'Consulta la tasa de EcoPuntos y los centros de acopio que reciben el material '.$material->nombre.'.' }}@endsection
@section('contenido')
    <a class="eco-back" href="{{ route('materiales.index') }}">← Todos los materiales</a>
    <header class="eco-card eco-ficha-cabecera">
        <span class="eco-stat-icon">@include('navegacion.icono',['icono'=>'caja'])</span>
        <div><h1>{{ $material->nombre }}</h1>
            @if($material->categoria !== '' && $material->categoria !== 'Sin categoría')
                <p>{{ \App\Support\PresentacionEcoSuma::texto($material->categoria) }}</p>
            @endif
        </div>
    </header>
    @if($material->descripcion)<p>{{ $material->descripcion }}</p>@endif
    @if($material->imagen)<img class="eco-imagen-material" src="{{ $material->imagen }}" alt="Imagen de {{ $material->nombre }}">@endif
    <dl class="eco-details">
        <div><dt>Tasa de EcoPuntos</dt><dd>@include('catalogo.materiales.tasa')</dd></div>
        <div><dt>Disponibilidad</dt><dd>{{ $material->activo ? 'Disponible' : 'No disponible' }}</dd></div>
    </dl>
    @include('catalogo.materiales.centros')
@endsection
