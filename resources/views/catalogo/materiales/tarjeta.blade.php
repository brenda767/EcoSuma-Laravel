<article class="eco-card eco-material-publico">
    @include('catalogo.figura-material')
    <h3>{{ $material->nombre }}</h3>
    @if($material->categoria !== '' && $material->categoria !== 'Sin categoría')
        <p>{{ \App\Support\PresentacionEcoSuma::texto($material->categoria) }}</p>
    @endif
    <p>Unidad de recepción: {{ $material->unidad ?? 'Sin indicar' }}</p>
    <strong class="eco-puntos">Tasa de EcoPuntos · @include('catalogo.materiales.tasa')</strong>
    @include('catalogo.materiales.centros')
    <a class="eco-card-link" href="{{ route('materiales.show', $material->id) }}">Ver detalle <span aria-hidden="true">→</span><span class="sr-only"> de {{ $material->nombre }}</span></a>
</article>
