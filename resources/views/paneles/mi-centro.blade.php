<nav class="eco-centro-pestanas eco-acciones" aria-label="Centros de acopio">
    <a class="eco-button-secondary" @if(request('pestana') !== 'otros') aria-current="page" @endif href="{{ route($rutaPanel, 'centros') }}">Mi centro</a>
    <a class="eco-button-secondary" @if(request('pestana') === 'otros') aria-current="page" @endif href="{{ route($rutaPanel, ['seccion'=>'centros','pestana'=>'otros']) }}">Otros centros</a>
</nav>
@if(request('pestana') !== 'otros')
    @php($sede = $actor->centro)
    <article class="eco-card eco-centro-ficha">
        @include('paneles.centro-datos', ['editar' => true])
        @if($sede->latitud !== null && $sede->longitud !== null && abs($sede->latitud) <= 90 && abs($sede->longitud) <= 180)
            @include('catalogo.centros.mapa', ['puntos' => [[
                'nombre' => $sede->nombre, 'direccion' => $sede->direccion, 'horario' => $sede->horario,
                'latitud' => $sede->latitud, 'longitud' => $sede->longitud, 'url' => route('centros.show', $sede),
            ]], 'tituloMapa' => 'Ubicación de mi centro', 'geolocalizar' => false])
        @else
            <p class="eco-notice">Ubicación sin registrar. Puedes agregarla desde Editar información.</p>
        @endif
    </article>
@endif
