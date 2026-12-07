<!doctype html>
<html lang="es" data-tema="auto">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titulo') · EcoSuma Web</title>
    <link rel="icon" type="image/png" href="{{ asset('imagenes/mascota-ecosuma.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="eco-body eco-publico">
    <a class="eco-skip" href="#contenido">Saltar al contenido</a>
    <main class="eco-shell eco-main" id="contenido" tabindex="-1">
        @yield('contenido')
    </main>
</body>
</html>
