@extends('catalogo.layout')
@section('titulo', $cercanos ? 'Centros cercanos' : 'Centros de acopio')
@section('descripcion', 'Encuentra centros de acopio de EcoSuma y consulta su ubicación, horarios y materiales aceptados.')
@section('contenido')
    <section class="eco-hero">
        <h1>Centros de acopio</h1>
        <p>Encuentra dónde llevar tus materiales y consulta la dirección y el horario de cada centro.</p>
    </section>
    @php
        $puntos = collect($centros)->filter(fn ($centro) => $centro->latitud !== null && $centro->longitud !== null
            && abs($centro->latitud) <= 90 && abs($centro->longitud) <= 180)->map(fn ($centro) => [
                'latitud'=>$centro->latitud, 'longitud'=>$centro->longitud, 'nombre'=>$centro->nombre,
                'direccion'=>$centro->direccion, 'horario'=>$centro->horario, 'url'=>route('centros.show', $centro->id),
            ])->values()->all();
    @endphp
    @include('catalogo.centros.mapa')
    <section class="eco-search" aria-labelledby="buscar-centros">
        <div>
            <h2 id="buscar-centros">Buscar centros cercanos</h2>
            <p id="ayuda-coordenadas">Introduce tus coordenadas en grados decimales.</p>
        </div>
        <form class="eco-form" method="get" action="{{ route('centros.cercanos') }}" data-eco-buscar-cercanos>
            <label>Latitud
                <input name="latitud" type="number" step="any" min="-90" max="90" required placeholder="19.43"
                    aria-describedby="ayuda-coordenadas" value="{{ is_scalar($coordenadas['latitud'] ?? null) ? $coordenadas['latitud'] : '' }}">
            </label>
            <label>Longitud
                <input name="longitud" type="number" step="any" min="-180" max="180" required placeholder="-99.13"
                    aria-describedby="ayuda-coordenadas" value="{{ is_scalar($coordenadas['longitud'] ?? null) ? $coordenadas['longitud'] : '' }}">
            </label>
            <button class="eco-button" type="submit">Buscar cercanos</button>
        </form>
        @isset($erroresCoordenadas)
            <ul class="eco-validation" role="alert">
                @foreach($erroresCoordenadas->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endisset
    </section>
    @empty($erroresCoordenadas)
        <div class="eco-section-head">
            <h2>{{ $cercanos ? 'Centros cercanos' : 'Centros disponibles' }}</h2>
            @if($cercanos)
                <a class="eco-text-link" href="{{ route('centros.index') }}">Ver todos</a>
            @else
                <span>{{ count($centros) }} {{ count($centros) === 1 ? 'centro' : 'centros' }}</span>
            @endif
        </div>
        <div class="eco-grid">
            @forelse($centros as $centro)
                <article class="eco-card">
                    <span class="eco-card-symbol" aria-hidden="true">⌖</span>
                    <h3>{{ $centro->nombre }} @if($centro->codigo ?? null)<small>{{ $centro->codigo }}</small>@endif</h3>
                    <p>{{ $centro->direccion }}</p>
                    @if($cercanos)
                        <strong class="eco-puntos">{{ number_format($centro->distanciaKm, 2, '.', ',') }} km aprox. en línea recta</strong>
                    @endif
                    <a class="eco-card-link" href="{{ route('centros.show', $centro->id) }}">Ver detalle <span aria-hidden="true">→</span><span class="sr-only"> de {{ $centro->nombre }}</span></a>
                </article>
            @empty
                <p class="eco-notice">{{ $cercanos ? 'No se encontraron centros con coordenadas disponibles.' : 'Por ahora no hay centros disponibles.' }}</p>
            @endforelse
        </div>
    @endempty
@endsection
