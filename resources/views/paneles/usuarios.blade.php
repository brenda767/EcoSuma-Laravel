<form class="eco-card eco-gestion eco-alta-acopio" method="post" action="{{ route($rutaPersonal ?? 'panel.personal') }}">
    @csrf
    <fieldset>
        <legend>Identidad y centro asignado</legend>
        <div class="eco-formulario-grid">
            <label>Nombre completo<input name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" maxlength="100" required></label>
            <label>Correo electrónico<input name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" maxlength="254" required></label>
            <label>Centro de acopio<select name="centro_id" required><option value="">Selecciona un centro activo</option>
                @foreach($centros as $centro)<option value="{{ $centro->id }}" @selected(old('centro_id') == $centro->id)>{{ $centro->codigo_publico }} · {{ $centro->nombre }}</option>@endforeach
            </select></label>
        </div>
    </fieldset>
    <p>La persona recibirá un enlace de un solo uso para establecer su contraseña.</p>
    <div class="eco-acciones">
        <button class="eco-button" type="submit">Crear cuenta</button>
        @isset($rutaPersonal)<a class="eco-button-secondary" href="{{ route('panel.administrador', 'centros') }}">Cancelar</a>@endisset
    </div>
</form>
