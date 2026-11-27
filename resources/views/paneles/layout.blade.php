@extends('catalogo.layout')
@section('contenido')
    <section class="eco-hero">
        <h1>@yield('titulo')</h1>
        <p>Hola, {{ $identidad->nombre }}.</p>
    </section>
    <p class="eco-notice eco-panel-notice">La consulta de datos privados y las operaciones del panel estarán disponibles cuando Ktor habilite el acceso seguro.</p>
    @yield('panel')
@endsection
