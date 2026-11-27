@extends('catalogo.layout')
@section('titulo', $centro->nombre)
@section('contenido')
    <a class="eco-back" href="{{ route('centros.index') }}">← Todos los centros de acopio</a>
    <section class="eco-hero">
        <h1>{{ $centro->nombre }}</h1>
        <p>{{ $centro->direccion }}</p>
    </section>
    <dl class="eco-details">
        <div><dt>Horario</dt><dd>{{ $centro->horario !== '' ? $centro->horario : 'Sin información' }}</dd></div>
        <div><dt>Teléfono</dt><dd>{{ $centro->telefono !== '' ? $centro->telefono : 'Sin información' }}</dd></div>
        @if($centro->latitud !== null && $centro->longitud !== null)
            <div><dt>Coordenadas</dt><dd>{{ $centro->latitud }}, {{ $centro->longitud }}</dd></div>
        @endif
    </dl>
@endsection
