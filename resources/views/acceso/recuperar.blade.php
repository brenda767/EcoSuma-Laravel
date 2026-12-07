@extends('acceso.layout')
@section('titulo', isset($encargado) ? 'Establecer contraseña' : ($token ? 'Restablecer contraseña' : 'Recuperar contraseña'))
@section('contenido')
<div class="eco-access">
    <section class="eco-hero eco-access-hero">
        <div class="eco-brand">@include('navegacion.marca')</div>
        <h1>@yield('titulo')</h1>
        <p>Acceso para cuentas de administración y acopio.</p>
        @include('catalogo.ilustracion',['figura'=>'aviso'])
    </section>
    <section class="eco-card eco-access-card">
        @if(session('mensaje'))<p class="eco-access-status" role="status">{{ session('mensaje') }}</p>@endif
        @if($errors->any())<p class="eco-access-status" role="alert">{{ $errors->first() }}</p>@endif
        <form class="eco-access-fields" action="{{ route($token ? 'password.update' : 'password.email') }}" method="post" data-eco-loading>
            @csrf
            @if($token)<input type="hidden" name="token" value="{{ $token }}">@endif
            <label for="eco-reset-email">Correo electrónico</label>
            <input id="eco-reset-email" name="email" type="email" maxlength="254" autocomplete="username" value="{{ $token ? $email : (is_string(old('email')) ? old('email') : '') }}" @readonly($token) required>
            @if($token)
                @isset($encargado)<p><strong>{{ $encargado }}</strong> · {{ $centro }}</p>@endisset
                @foreach(['password' => 'Nueva contraseña', 'password_confirmation' => 'Confirmar contraseña'] as $campo => $etiqueta)
                    <label for="eco-reset-{{ $campo }}">{{ $etiqueta }}</label>
                    <div class="eco-clave-control">
                        <input id="eco-reset-{{ $campo }}" name="{{ $campo }}" type="password" minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="eco-clave-requisitos" required>
                        <button type="button" class="eco-button-secondary" data-visibilidad-clave aria-controls="eco-reset-{{ $campo }}" aria-label="Mostrar u ocultar {{ mb_strtolower($etiqueta) }}" aria-pressed="false" hidden>Mostrar</button>
                    </div>
                @endforeach
                <small id="eco-clave-requisitos">Usa al menos 12 caracteres y hasta 72 bytes. Los acentos y algunos símbolos pueden ocupar varios bytes.</small>
                <meter min="0" max="4" value="0" id="eco-clave-fortaleza" aria-label="Fortaleza aproximada de la contraseña" hidden></meter>
                <small id="eco-clave-nivel" aria-live="polite"></small>
            @endif
            <button class="eco-button">{{ $token ? (isset($encargado) ? 'Establecer contraseña' : 'Guardar contraseña') : 'Enviar enlace' }}</button>
        </form>
        <a class="eco-text-link" href="{{ route('login') }}">Volver al inicio de sesión</a>
    </section>
</div>
@endsection
