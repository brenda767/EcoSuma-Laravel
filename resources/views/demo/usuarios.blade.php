<section class="eco-card eco-demo-form" aria-labelledby="titulo-personal">
    <h2 id="titulo-personal">Agregar personal de acopio ficticio</h2>
    <form class="eco-form" method="post" action="{{ route('demo.usuarios.crear') }}">
        @csrf
        <label>Nombre ficticio<input name="nombre" value="{{ is_scalar(old('nombre')) ? old('nombre') : '' }}" maxlength="80" required></label>
        <label>Correo ficticio<input type="email" name="correo" value="{{ is_scalar(old('correo')) ? old('correo') : '' }}" maxlength="120" placeholder="nombre@example.test" required></label>
        <label>Centro de demostración
            <select name="centro" required>
                <option value="">Selecciona</option>
                @foreach($centros as $id => $centro)
                    <option value="{{ $id }}" @selected(old('centro') == $id)>{{ $centro }}</option>
                @endforeach
            </select>
        </label>
        <button class="eco-button" type="submit">Agregar personal</button>
    </form>
</section>
@include('demo.tabla', ['encabezados' => ['Nombre', 'Correo', 'Rol', 'Centro'], 'columnas' => ['nombre', 'correo', 'rol', 'centro']])
