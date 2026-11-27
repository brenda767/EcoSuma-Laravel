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
            <p id="estado-acceso" class="eco-access-status">El inicio de sesión aún no está disponible. Puedes consultar los materiales y centros de acopio como visitante.</p>
            <form method="post" action="{{ route('login.iniciar') }}" aria-describedby="estado-acceso">
                @csrf
                <fieldset class="eco-access-fields" disabled>
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" type="email" autocomplete="username">
                    <label for="contrasena">Contraseña</label>
                    <input id="contrasena" type="password" autocomplete="current-password">
                    <button class="eco-button" type="submit">Iniciar sesión</button>
                </fieldset>
            </form>
            <a class="eco-text-link" href="{{ route('materiales.index') }}">Consultar materiales</a>
        </section>
    </div>
@endsection
