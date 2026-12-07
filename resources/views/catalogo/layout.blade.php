@php
    $sesionKtor = config('services.ktor.operacion') ? \App\Services\Ktor\SesionWeb::actual(request()) : null;
    $personal = $sesionKtor
        ? \App\Services\Ktor\PreferenciasPanel::cuenta(request(), $sesionKtor)
        : (config('services.ktor.operacion') ? null : auth()->user());
    $privado = $sesionKtor !== null || ($personal?->activo && ! $personal->password_pending && ($personal->rol->value === 'ADMINISTRADOR'
        || ($personal->rol->value === 'ACOPIO' && $personal->centro?->activo)));
    $panelPersonal = $sesionKtor ? 'ktor.panel' : ($privado ? 'panel.'.strtolower($personal->rol->value) : null);
@endphp
<!doctype html>
<html lang="es" @if($privado) @foreach($personal->preferencias ?? [] as $clave => $valor) data-{{ $clave }}="{{ $valor }}" @endforeach @else data-tema="auto" @endif>
<head>
    <meta charset="utf-8">
    @if($privado)<meta name="csrf-token" content="{{ csrf_token() }}">@endif
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · EcoSuma Web</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('imagenes/mascota-ecosuma.png') }}">
    @if($privado || ! request()->routeIs('inicio','materiales.index','materiales.show','centros.index','centros.show','actividades'))
        <meta name="robots" content="noindex, nofollow">
    @elseif(trim($__env->yieldContent('descripcion')) !== '')
        <meta name="description" content="@yield('descripcion')">
        <meta property="og:title" content="@yield('titulo') · EcoSuma Web">
        <meta property="og:description" content="@yield('descripcion')">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="es_MX">
    @endif
    @vite($privado ? ['resources/css/app.css', 'resources/js/app.js', 'resources/js/privado.js'] : ['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="eco-body {{ $privado ? 'eco-privado' : 'eco-publico' }}">
    <a class="eco-skip" href="#contenido">Saltar al contenido</a>
    @include($privado ? 'navegacion.privada' : 'navegacion.publica')
    <div class="eco-shell {{ $privado ? 'eco-marco' : '' }}">
        @if($privado) @include('navegacion.lateral') @endif
        <main id="contenido" class="eco-main" tabindex="-1">
            @yield('contenido')
        </main>
    </div>
    <footer class="eco-shell eco-pie"><span class="eco-brand">@include('navegacion.marca')</span>
    </footer>
</body>
</html>
