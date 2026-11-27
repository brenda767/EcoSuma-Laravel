@extends('catalogo.layout')
@section('titulo', 'Demostración de EcoSuma')
@section('contenido')
    <section class="eco-hero eco-demo-hero">
        <span class="eco-demo-label">Demostración local</span>
        <h1>Explora EcoSuma</h1>
        <p>Elige un perfil para revisar sus paneles con datos ficticios. Los cambios se guardan en esta sesión de demostración.</p>
    </section>
    <div class="eco-grid eco-perfiles">
        @foreach([
            'ciudadano' => ['Ciudadano', 'Consulta tus entregas, EcoPuntos, beneficios y canjes.', '♻'],
            'acopio' => ['Acopio', 'Registra y revisa entregas en tu centro asignado.', '⌖'],
            'administrador' => ['Administrador', 'Revisa actividad general y da de alta personal ficticio.', '▤'],
        ] as $perfil => [$nombre, $descripcion, $icono])
            <section class="eco-card">
                <span class="eco-card-symbol" aria-hidden="true">{{ $icono }}</span>
                <h2>{{ $nombre }}</h2>
                <p>{{ $descripcion }}</p>
                <form method="post" action="{{ route('demo.perfil', $perfil) }}">
                    @csrf
                    <button class="eco-button" type="submit">Abrir panel de {{ $nombre }}</button>
                </form>
            </section>
        @endforeach
    </div>
@endsection
