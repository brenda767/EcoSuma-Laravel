@extends('catalogo.layout')
@section('titulo', 'Iniciar sesión')
@section('contenido')
    <div class="eco-access">
        <section class="eco-hero eco-access-hero">
            <h1>Iniciar sesión</h1>
            <p>Usa tu cuenta de EcoSuma para acceder a tu espacio personal o al panel de trabajo de tu centro.</p>
        </section>

        <section class="eco-card eco-access-card" aria-labelledby="titulo-acceso">
            <h2 id="titulo-acceso">Acceso a EcoSuma Web</h2>
            @if($errors->any()) <p class="eco-access-status" role="alert">{{ $errors->first() }}</p> @endif
            <form method="post" action="{{ route('login.iniciar') }}">
                @csrf
                <fieldset class="eco-access-fields">
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" name="email" type="email" autocomplete="username" value="{{ is_string(old('email')) ? old('email') : '' }}" required>
                    <label for="contrasena">Contraseña</label>
                    <input id="contrasena" name="password" type="password" autocomplete="current-password" required>
                    <button class="eco-button" type="submit">Iniciar sesión</button>
                </fieldset>
            </form>
            <a class="eco-text-link" href="{{ route('registro') }}">Crear cuenta ciudadana</a>
        </section>
    </div>
@endsection
