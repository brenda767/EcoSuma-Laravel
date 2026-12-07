<section class="eco-mapas eco-localizador" data-eco-mapa="selector" aria-labelledby="eco-selector-titulo">
    <header class="eco-localizador-header">
        <span class="eco-stat-icon">@include('navegacion.icono',['icono'=>'mapa'])</span>
        <div><h2 id="eco-selector-titulo">Ubicación del centro de acopio</h2><p>Busca en el catálogo, coloca el marcador en el mapa o escribe las coordenadas.</p></div>
    </header>
    <div class="eco-localizador-tools" data-eco-mapa-herramientas hidden>
        <label>Dirección o lugar <input type="search" data-eco-lugar maxlength="200" placeholder="Nombre, calle o colonia de un centro registrado"></label>
        <button class="eco-button-secondary eco-action" type="button" data-eco-buscar-lugar>@include('navegacion.icono',['icono'=>'buscar']) Buscar lugar</button>
        <button class="eco-button-secondary eco-action" type="button" data-eco-ubicacion-actual>@include('navegacion.icono',['icono'=>'mapa']) Usar mi ubicación</button>
    </div>
    <ul class="eco-lugar-resultados" data-eco-lugar-resultados aria-label="Lugares encontrados" hidden></ul>
    <p data-eco-mapa-estado role="status">Selecciona un punto en el mapa o escribe las coordenadas completas.</p>
    <div class="eco-mapa-lienzo" data-eco-mapa-lienzo aria-label="Seleccionar ubicación del centro" hidden></div>
    <div class="eco-localizador-coordenadas">
        <div>
            <label>Coordenadas
                <input name="coordenadas" maxlength="80" placeholder="20.0833, -98.3667" value="{{ old('coordenadas', $registro?->latitud !== null && $registro?->longitud !== null ? $registro->latitud.', '.$registro->longitud : '') }}" @if(request()->routeIs('gestion.mi-centro')) required @endif aria-describedby="eco-coordenadas-ayuda">
            </label>
            <p id="eco-coordenadas-ayuda">Escribe la latitud y la longitud separadas por una coma.</p>
        </div>
        <div class="eco-punto-seleccionado">
            <strong>Ubicación seleccionada</strong><output data-eco-punto>Sin seleccionar</output>
            <div class="eco-acciones">
                <button type="button" class="eco-button-secondary" data-eco-mapa-centro hidden>Usar el centro del mapa</button>
                <button type="button" class="eco-button-secondary" data-eco-centrar-punto hidden>Centrar marcador</button>
            </div>
        </div>
    </div>
    <script type="application/json" data-eco-mapa-centros>@json($puntosMapa, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
</section>
