@extends('catalogo.layout')
@section('titulo', 'Materiales reciclables')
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
            <article class="eco-card">
                <span class="eco-card-symbol" aria-hidden="true">♻</span>
                <h3>{{ $material->nombre }}</h3>
                @if($material->categoria !== '' && $material->categoria !== 'Sin categoría')
                    <p>{{ $material->categoria }}</p>
                @endif
                <strong class="eco-puntos">Tasa de EcoPuntos · {{ $material->puntosPorKg }}</strong>
                <a class="eco-card-link" href="{{ route('materiales.show', $material->id) }}">Ver detalle <span aria-hidden="true">→</span><span class="sr-only"> de {{ $material->nombre }}</span></a>
            </article>
        @empty
            <p class="eco-notice">Por ahora no hay materiales disponibles.</p>
        @endforelse
    </div>
@endsection
