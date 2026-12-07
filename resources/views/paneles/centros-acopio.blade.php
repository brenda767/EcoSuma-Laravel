@extends('catalogo.layout')
@section('titulo', 'Centros de acopio')
@section('contenido')
<header class="eco-panel-header"><h1>Centros de acopio</h1></header>
@include('paneles.mi-centro')
@if(request('pestana') === 'otros')
    <section aria-labelledby="otros-centros">
        <h2 id="otros-centros">Otros centros</h2>
        <div class="eco-centros-cuadricula">
            @forelse($filas as $sede)
                <article class="eco-card eco-centro-ficha">
                    @include('paneles.centro-datos')
                    @if($sede->activo)
                        <a class="eco-text-link" href="{{ route('centros.show', $sede) }}">Ver información</a>
                    @endif
                </article>
            @empty
                <p class="eco-notice">No hay otros centros de acopio disponibles.</p>
            @endforelse
        </div>
        {{ $filas->links('paneles.paginacion', ['ocultarTamano' => true]) }}
    </section>
@endif
@endsection
