@extends('catalogo.layout')
@section('titulo', 'Crear cuenta ciudadana')
@section('contenido')
    <div class="eco-access">
        <section class="eco-hero eco-access-hero"><h1>Crear cuenta ciudadana</h1><p>Registra tu cuenta para consultar tus entregas y utilizar tus EcoPuntos.</p></section>
        <section class="eco-card eco-access-card">
            <h2>Datos de la cuenta</h2>
            @if($errors->any()) <p class="eco-access-status" role="alert">{{ $errors->first() }}</p> @endif
            <form class="eco-access-fields" method="post" action="{{ route('registro.crear') }}">
                @csrf
                <label for="nombre">Nombre</label><input id="nombre" name="name" autocomplete="name" maxlength="100" value="{{ is_string(old('name')) ? old('name') : '' }}" required>
                <label for="email">Correo electrónico</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ is_string(old('email')) ? old('email') : '' }}" required>
                <label for="password">Contraseña (mínimo 12 caracteres)</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                <label for="confirmacion">Confirmar contraseña</label><input id="confirmacion" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button class="eco-button" type="submit">Crear cuenta</button>
            </form>
        </section>
    </div>
@endsection
