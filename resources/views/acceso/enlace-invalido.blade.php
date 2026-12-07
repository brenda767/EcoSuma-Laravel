@extends('acceso.layout')
@section('titulo', 'Enlace no disponible')
@section('contenido')
<section class="eco-card eco-access-card">
    <div class="eco-brand">@include('navegacion.marca')</div>
    <h1>Este enlace ya no es válido o ha sido utilizado</h1>
    <p>Solicita un enlace nuevo para continuar.</p>
    <div class="eco-acciones">
        <a class="eco-button" href="{{ route('password.request') }}">Solicitar un nuevo enlace</a>
        <a class="eco-button-secondary" href="{{ route('login') }}">Volver al inicio de sesión</a>
    </div>
</section>
@endsection
