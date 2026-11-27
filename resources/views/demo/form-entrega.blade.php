<section class="eco-card eco-demo-form" aria-labelledby="titulo-entrega">
    <h2 id="titulo-entrega">Registrar entrega ficticia</h2>
    <form class="eco-form" method="post" action="{{ route('demo.reciclajes.registrar') }}">
        @csrf
        <label>Ciudadano de demostración
            <select name="ciudadano" required>
                <option value="">Selecciona</option>
                @foreach($ciudadanos as $id => $nombre)
                    <option value="{{ $id }}" @selected(old('ciudadano') == $id)>{{ $nombre }}</option>
                @endforeach
            </select>
        </label>
        <label>Material
            <select name="material" required>
                <option value="">Selecciona</option>
                @foreach($materiales as $material)
                    <option @selected(old('material') === $material)>{{ $material }}</option>
                @endforeach
            </select>
        </label>
        <label>Peso (kg)<input type="number" name="kilos" step=".01" min=".01" max="1000" value="{{ is_scalar(old('kilos')) ? old('kilos') : '' }}" required></label>
        <button class="eco-button" type="submit">Registrar</button>
    </form>
</section>
