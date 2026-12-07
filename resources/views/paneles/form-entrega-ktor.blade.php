<section class="eco-card">
    <h2>Registrar entrega</h2>
    @php($elegibles = collect($materiales)->filter(fn ($m) => ($m->activo ?? null) === true && ($m->materialActivo ?? null) === true))
    @if($elegibles->isEmpty())
        @unless($error)
            <p>Habilita materiales en <a href="{{ route('ktor.panel', 'materiales') }}">Materiales aceptados</a>.</p>
        @endunless
    @else
        <form class="eco-form" method="post" action="{{ route('ktor.entregas.registrar') }}" data-eco-loading
            data-entrega-ktor data-busqueda="{{ route('ktor.ciudadanos.buscar') }}">
            @csrf
            <fieldset class="eco-lote-paso">
                <legend>1. Identificar al ciudadano</legend>
                <label>Nombre, apellidos o identificador
                    <input data-nombre type="search" aria-controls="eco-entrega-coincidencias" autocomplete="off" maxlength="150" required>
                </label>
                <input type="hidden" name="idCiudadano">
                <div id="eco-entrega-coincidencias" data-coincidencias aria-live="polite"></div>
            </fieldset>
            <fieldset class="eco-lote-paso">
                <legend>2. Registrar material</legend>
                <div class="eco-formulario-grid">
                    <label class="eco-gestion-campo">Material<select name="idMaterial" required><option value="">Selecciona</option>
                        @foreach($elegibles as $material)
                            <option value="{{ $material->idMaterial }}" @selected(old('idMaterial') == $material->idMaterial)>{{ $material->nombre }}</option>
                        @endforeach
                    </select></label>
                    <label class="eco-gestion-campo">Cantidad en la unidad del material<input name="cantidad" inputmode="decimal" value="{{ old('cantidad') }}" maxlength="128" required></label>
                </div>
            </fieldset>
            <fieldset class="eco-lote-paso">
                <legend>3. Revisar y registrar entrega</legend>
                <div class="eco-entrega-resumen"><p data-resumen-ciudadano>Selecciona un ciudadano para continuar.</p></div>
                <div class="eco-lote-acciones"><button class="eco-button" type="submit">Registrar entrega</button></div>
            </fieldset>
        </form>
    @endif
</section>
