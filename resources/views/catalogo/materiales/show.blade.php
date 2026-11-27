@extends('catalogo.layout')
@section('titulo', $material->nombre)
@section('contenido')
    <a class="eco-back" href="{{ route('materiales.index') }}">← Todos los materiales</a>
    <section class="eco-hero">
        <h1>{{ $material->nombre }}</h1>
        @if($material->categoria !== '' && $material->categoria !== 'Sin categoría')
            <p>{{ $material->categoria }}</p>
        @endif
    </section>
    <dl class="eco-details">
        <div><dt>Tasa de EcoPuntos</dt><dd>{{ $material->puntosPorKg }}</dd></div>
        <div><dt>Disponibilidad</dt><dd>{{ $material->activo ? 'Disponible' : 'No disponible' }}</dd></div>
    </dl>
@endsection
