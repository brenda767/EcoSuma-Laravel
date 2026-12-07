@extends('catalogo.layout')
@section('titulo', 'Iniciar sesión')
@section('contenido')
    <div class="eco-access">
        <section class="eco-hero eco-access-hero">
            <div class="eco-brand">@include('navegacion.marca')</div>
            <h1>Iniciar sesión</h1>
            <p>Acceso para administración y personal de centros de acopio.</p>
            @include('catalogo.ilustracion',['figura'=>'reciclaje'])
        </section>

        <section class="eco-card eco-access-card" aria-labelledby="titulo-acceso">
            <h2 id="titulo-acceso">Acceso a EcoSuma Web</h2>
            @if(session('mensaje'))<p class="eco-access-status" role="status">{{ session('mensaje') }}</p>@endif
            @if($errors->any()) <p class="eco-access-status" role="alert">{{ $errors->first() }}</p> @endif
            <form method="post" action="{{ route('login.iniciar') }}">
                @csrf
                <fieldset class="eco-access-fields">
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" name="email" type="email" autocomplete="username" value="{{ is_string(old('email')) ? old('email') : '' }}" required>
                    <label for="contrasena">Contraseña</label>
                    <div class="eco-clave-control">
                        <input id="contrasena" name="password" type="password" autocomplete="current-password" required>
                        <button type="button" class="eco-button-secondary" data-visibilidad-clave aria-controls="contrasena" aria-pressed="false" hidden>Mostrar</button>
                    </div>
                    @unless(config('services.ktor.operacion'))
                        <a class="eco-text-link" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                    @endunless
                    <button class="eco-button" type="submit">Iniciar sesión</button>
                </fieldset>
            </form>
            <a class="eco-text-link" href="{{ route('inicio') }}">Volver al sitio público</a>
            @if(! config('services.ktor.operacion') && \App\Http\Controllers\GoogleAuthController::disponible())
                <div class="eco-acceso-separador"><span>o</span></div>
                <a class="eco-google-boton" href="{{ route('google.redirect') }}">
                    <img src="{{ asset('imagenes/google-g.svg') }}" width="18" height="18" alt="">
                    <span>Continuar con Google</span>
                </a>
            @elseif(! config('services.ktor.operacion') && app()->environment('local'))
                <p>Google aún no está configurado en este entorno.</p>
            @endif
        </section>
    </div>
@endsection
