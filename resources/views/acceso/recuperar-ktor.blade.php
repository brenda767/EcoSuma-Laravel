@extends('acceso.layout')
@section('titulo', match ($paso) {
    'solicitar' => 'Recuperar contraseña',
    'verificar' => 'Verificar código',
    'restablecer' => 'Restablecer contraseña',
})
@section('contenido')
<div class="eco-access">
    <section class="eco-hero eco-access-hero">
        <div class="eco-brand">@include('navegacion.marca')</div>
        <h1>@yield('titulo')</h1>
        <p>Acceso para cuentas de administración y acopio.</p>
        @include('catalogo.ilustracion', ['figura' => 'aviso'])
    </section>

    <section class="eco-card eco-access-card">
        @if(session('mensaje'))<p class="eco-access-status" role="status">{{ session('mensaje') }}</p>@endif
        @if($errors->any())<p class="eco-access-status" role="alert">{{ $errors->first() }}</p>@endif

        @if($paso === 'verificar')
            <form class="eco-access-fields" action="{{ route('password.ktor.verify') }}" method="post" data-eco-loading>
                @csrf
                <label for="eco-recovery-code">Código de seis dígitos</label>
                <input id="eco-recovery-code" name="codigo" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                <button class="eco-button" type="submit">Verificar código</button>
            </form>
        @elseif($paso === 'restablecer')
            <form class="eco-access-fields" action="{{ route('password.ktor.update') }}" method="post" data-eco-loading>
                @csrf
                @foreach(['password' => 'Nueva contraseña', 'password_confirmation' => 'Confirmar contraseña'] as $campo => $etiqueta)
                    <label for="eco-ktor-{{ $campo }}">{{ $etiqueta }}</label>
                    <div class="eco-clave-control">
                        <input id="eco-ktor-{{ $campo }}" name="{{ $campo }}" type="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="eco-ktor-requisitos" required>
                        <button type="button" class="eco-button-secondary" data-visibilidad-clave aria-controls="eco-ktor-{{ $campo }}" aria-label="Mostrar u ocultar {{ mb_strtolower($etiqueta) }}" aria-pressed="false" hidden>Mostrar</button>
                    </div>
                @endforeach
                <small id="eco-ktor-requisitos">Usa al menos ocho caracteres, con mayúscula, minúscula y número, y hasta 72 bytes.</small>
                <button class="eco-button" type="submit">Guardar contraseña</button>
            </form>
        @endif

        @if($paso !== 'solicitar')<details><summary>Solicitar otro código</summary>@endif
        <form class="eco-access-fields" action="{{ route('password.email') }}" method="post" data-eco-loading>
            @csrf
            <label for="eco-ktor-email">Correo electrónico</label>
            <input id="eco-ktor-email" name="email" type="email" maxlength="150" autocomplete="username" value="{{ $correo }}" required>
            <button class="eco-button" type="submit">Solicitar código</button>
        </form>
        @if($paso !== 'solicitar')</details>@endif
        <a class="eco-text-link" href="{{ route('login') }}">Volver al inicio de sesión</a>
    </section>
</div>
@endsection
