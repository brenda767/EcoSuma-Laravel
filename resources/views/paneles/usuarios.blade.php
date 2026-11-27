<section class="eco-card eco-demo-form">
    <h2>Crear cuenta de acopio</h2>
    <form class="eco-form" method="post" action="{{ route('panel.personal') }}">
        @csrf
        <label>Nombre<input name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" maxlength="100" required></label>
        <label>Correo electrónico<input name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" maxlength="254" required></label>
        <label>Centro<select name="centro_id" required><option value="">Selecciona</option>
            @foreach($centros as $centro)<option value="{{ $centro->id }}" @selected(old('centro_id') == $centro->id)>{{ $centro->nombre }}</option>@endforeach
        </select></label>
        <label>Contraseña (mínimo 12 caracteres)<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
        <label>Confirmar contraseña<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
        <button class="eco-button" type="submit">Crear cuenta</button>
    </form>
</section>
@include('paneles.tabla', ['encabezados' => ['Nombre', 'Correo', 'Rol', 'Centro'], 'registros' => $filas->map(fn ($u) => [
    $u->name, $u->email, $u->rol->value, $u->centro?->nombre ?? '—',
])])
