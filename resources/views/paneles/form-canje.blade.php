<section class="eco-card eco-canje" aria-labelledby="eco-canje-titulo">
    <h2 id="eco-canje-titulo">Registrar canje</h2>
    @if($beneficios->isEmpty())<p>No hay beneficios registrados.</p>@endif
    <form method="post" action="{{ route('panel.canjear') }}" data-form-canje data-busqueda="{{ route('gestion.canjes.ciudadanos') }}">
        @csrf
        <input type="hidden" name="solicitud" value="{{ old('solicitud', Illuminate\Support\Str::uuid()) }}">
        <input type="hidden" name="ciudadano" value="" data-canje-ciudadano>
        <div class="eco-canje-campos">
            <div>
                <h3><span class="eco-step-index">1</span> Seleccionar ciudadano</h3>
                <label for="eco-canje-buscar">Nombre, código ECO o correo</label>
                <input id="eco-canje-buscar" data-canje-buscar type="search" maxlength="100" autocomplete="off" aria-controls="eco-canje-resultados" placeholder="Nombre, código ECO o correo">
                <ul id="eco-canje-resultados" data-canje-resultados aria-label="Coincidencias" hidden></ul>
                <p data-canje-busqueda-estado role="status"></p>
                <p data-canje-identidad hidden></p>
                <button type="button" class="eco-button-secondary" data-canje-limpiar hidden>Limpiar ciudadano</button>
            </div>
            <div>
                <h3><span class="eco-step-index">2</span> Seleccionar beneficio</h3>
                <label for="eco-canje-beneficio">Beneficio</label>
                <select id="eco-canje-beneficio" name="beneficio" data-canje-beneficio required>
                    <option value="">Selecciona un beneficio</option>
                    @foreach($beneficios as $beneficio)
                        <option value="{{ $beneficio->id }}" @selected(old('beneficio') == $beneficio->id)
                            data-detalle="{{ $beneficio->puntos }} EcoPuntos · {{ $beneficio->stock }} disponibles"
                            @if($beneficio->imagen) data-imagen="{{ route('programas.imagen', ['beneficios', $beneficio->id]) }}" @endif>{{ $beneficio->nombre }}</option>
                    @endforeach
                </select>
                <div class="eco-canje-beneficio" data-canje-detalle hidden>
                    <img data-canje-imagen alt="" hidden>
                    <div><strong data-canje-beneficio-nombre></strong><p data-canje-descripcion></p>
                    <p data-canje-disponibilidad></p></div>
                </div>
            </div>
        </div>
        <section class="eco-canje-confirmacion"><h3><span class="eco-step-index">3</span> Confirmar canje</h3>
        <div class="eco-canje-resumen" data-canje-resumen hidden>
            <h3>Resumen del canje</h3>
            <dl>
                <div><dt>Saldo actual</dt><dd data-canje-saldo></dd></div>
                <div><dt>EcoPuntos requeridos</dt><dd data-canje-requeridos></dd></div>
                <div><dt>Saldo restante</dt><dd data-canje-restante></dd></div>
            </dl>
        </div>
        <p id="eco-canje-requisitos" data-canje-estado role="status">Selecciona al ciudadano y el beneficio para confirmar.</p>
        <button type="submit" class="eco-button" data-canje-confirmar aria-describedby="eco-canje-requisitos" disabled>@include('navegacion.icono', ['icono'=>'confirmar']) Confirmar canje</button>
        </section>
        @php($catalogoCanjes = $beneficios->mapWithKeys(fn ($b) => [$b->id => [
            'nombre' => $b->nombre, 'descripcion' => Illuminate\Support\Str::limit(strip_tags($b->descripcion), 180),
            'puntos' => $b->puntos, 'stock' => $b->stock, 'vigente' => $b->vigente(), 'activo' => $b->activo,
            'imagen' => $b->imagen ? route('programas.imagen', ['beneficios', $b->id]) : null,
        ]])->all())
        <script type="application/json" data-canje-catalogo>@json($catalogoCanjes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
    </form>
</section>
