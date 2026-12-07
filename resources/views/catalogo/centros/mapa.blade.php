<section class="eco-card eco-mapas" data-eco-mapa="centros" aria-labelledby="eco-mapa-centros-titulo">
    <h2 id="eco-mapa-centros-titulo">{{ $tituloMapa ?? 'Mapa de centros de acopio' }}</h2>
    @if($geolocalizar ?? true)
        <div class="eco-acciones"><button type="button" class="eco-button" data-eco-geolocalizar hidden>Usar mi ubicación</button></div>
    @endif
    <p data-eco-mapa-estado role="status">{{ ($geolocalizar ?? true) ? 'Puedes consultar los centros en el listado de esta página.' : 'Ubicación registrada.' }}</p>
    <div class="eco-mapa-lienzo" data-eco-mapa-lienzo aria-label="Mapa de centros de acopio" hidden></div>
    <script type="application/json" data-eco-mapa-centros>@json($puntos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
</section>
