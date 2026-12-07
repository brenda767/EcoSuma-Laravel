@extends('catalogo.layout')
@section('titulo', $tipo === 'talleres' ? 'Talleres ambientales' : 'Campañas vigentes')
@section('descripcion', $tipo === 'talleres' ? 'Consulta fechas, horarios y lugares de los talleres ambientales publicados por EcoSuma.' : 'Descubre las campañas de reciclaje vigentes de EcoSuma y los materiales y centros participantes.')
@section('contenido')
    <section class="eco-hero"><h1>@yield('titulo')</h1></section>
    @if($soloMovil ?? false)
        <p class="eco-notice">Consulta las actividades publicadas desde tu cuenta en la aplicación móvil de EcoSuma.</p>
    @else
        @include('catalogo.tarjetas-programas')
        <div class="eco-pagination">{{ $programas->links('paneles.paginacion') }}</div>
    @endif
@endsection
