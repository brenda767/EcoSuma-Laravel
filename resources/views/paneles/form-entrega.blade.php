<section class="eco-card">
    <h2>Registrar entrega</h2>
    @if($materiales->isEmpty())
        <p>Habilita materiales con tasa configurada en <a href="{{ route('panel.acopio', 'materiales') }}">Materiales aceptados</a>.</p>
    @else
        <form class="eco-form" method="post" action="{{ route('panel.entrega') }}" data-lote data-busqueda="{{ route('gestion.ciudadanos.buscar') }}">
            @csrf
            <input type="hidden" name="solicitud" value="{{ is_string(old('solicitud')) && Illuminate\Support\Str::isUuid(old('solicitud')) ? old('solicitud') : Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="ciudadano_id" value="{{ $ciudadanoAnterior?->id }}">
            <fieldset class="eco-lote-paso"><legend>1. Identificar al ciudadano</legend>
            <label>Nombre, apellidos o código ECO<input data-nombre type="search" aria-controls="eco-entrega-coincidencias" autocomplete="off" placeholder="Ej. López o ECO-000125" maxlength="100" value="{{ $ciudadanoAnterior?->name }}" required></label>
            <div id="eco-entrega-coincidencias" data-coincidencias aria-live="polite">@if($ciudadanoAnterior){{ $ciudadanoAnterior->codigo_ciudadano }} · {{ $ciudadanoAnterior->colonia ?? 'Sin colonia registrada' }}@endif</div>
            </fieldset>
            <fieldset class="eco-lote-paso"><legend>2. Registrar materiales</legend>
            <template>
                <fieldset class="eco-card" data-linea>
                    <legend>Material de la entrega</legend>
                    <label>Material<select data-material required><option value="">Selecciona</option>
                        @foreach($materiales as $material)
                            <option value="{{ $material->id }}" data-unidad="{{ $material->unidad }}" data-tasa="{{ $material->tasa() }}" data-detalle="{{ \App\Support\PresentacionEcoSuma::texto($material->categoria) }} · {{ $material->unidad }}">{{ $material->nombre }}</option>
                        @endforeach
                    </select></label>
                    <label><span data-unidad>Cantidad</span><input data-cantidad type="number" min=".001" max="1000" step=".001" required></label>
                    <output data-puntos>0 EcoPuntos</output>
                    <button class="eco-button-secondary" type="button" data-quitar>Quitar material</button>
                </fieldset>
            </template>
            <div data-lineas data-previas="{{ json_encode(is_array(old('lineas')) ? array_values(array_slice(old('lineas'), 0, 20)) : []) }}"></div>
            <button type="button" class="eco-button-secondary" data-agregar>+ Agregar material</button>
            </fieldset>
            <fieldset class="eco-lote-paso"><legend>3. Revisar y registrar entrega</legend>
            <div class="eco-entrega-resumen"><p data-resumen-ciudadano>{{ $ciudadanoAnterior ? $ciudadanoAnterior->name.' · '.$ciudadanoAnterior->codigo_ciudadano : 'Selecciona un ciudadano para continuar.' }}</p>
            <ul data-resumen-materiales></ul>
            </div>
            <div class="eco-entrega-total">Total estimado <strong><output data-total aria-live="polite">0</output> EcoPuntos</strong></div>
            <div class="eco-lote-acciones">
                <button class="eco-button" type="submit" name="estado" value="Validado">Aceptar entrega</button>
                <button class="eco-button eco-boton-pendiente" type="submit" name="estado" value="Pendiente">Dejar pendiente</button>
            </div>
            <details class="eco-entrega-rechazo" @error('motivo') open @enderror>
                <summary class="eco-button eco-boton-rechazo">Rechazar entrega</summary>
                <label for="motivo-rechazo-lote">Motivo del rechazo (obligatorio)</label>
                <textarea id="motivo-rechazo-lote" name="motivo" maxlength="300" rows="3" @error('motivo') aria-invalid="true" aria-describedby="error-motivo-lote" @enderror>{{ old('motivo') }}</textarea>
                @error('motivo')<p id="error-motivo-lote" class="eco-validation">{{ $message }}</p>@enderror
                <button class="eco-button eco-boton-rechazo" type="submit" name="estado" value="Rechazado">Confirmar rechazo</button>
            </details>
            </fieldset>
        </form>
    @endif
</section>
