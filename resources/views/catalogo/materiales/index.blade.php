@extends('catalogo.layout')
@section('titulo', 'Materiales reciclables')
@section('descripcion', 'Consulta materiales reciclables, unidades de recepción, EcoPuntos y centros de acopio que reciben cada material.')
@section('contenido')
    <section class="eco-hero">
        <h1>Materiales reciclables</h1>
        <p>Consulta qué materiales puedes reciclar y su tasa de EcoPuntos.</p>
    </section>
    <div class="eco-section-head">
        <h2>Materiales disponibles</h2>
        <span>{{ count($materiales) }} {{ count($materiales) === 1 ? 'material' : 'materiales' }}</span>
    </div>
    <div class="eco-grid">
        @forelse($materiales as $material)
            @include('catalogo.materiales.tarjeta')
        @empty
            <p class="eco-notice">Por ahora no hay materiales disponibles.</p>
        @endforelse
    </div>
@endsection
