@extends('catalogo.layout')
@section('titulo', $estado === 404 ? 'Elemento no encontrado' : 'Catálogo temporalmente no disponible')
@section('contenido')
    <section class="eco-hero">
        <h1>{{ $estado === 404 ? 'Elemento no encontrado' : 'Catálogo temporalmente no disponible' }}</h1>
        <p>{{ $mensaje }}</p>
    </section>
    <a class="eco-button" href="{{ route($seccion === 'materiales' ? 'materiales.index' : 'centros.index') }}">Volver al catálogo</a>
@endsection
