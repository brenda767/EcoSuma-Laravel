<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · EcoSuma Web</title>
    @vite('resources/css/app.css')
</head>
<body class="eco-body">
    <a class="eco-skip" href="#contenido">Saltar al contenido</a>
    <header class="eco-header">
        <div class="eco-shell eco-header-inner">
            <a class="eco-brand" href="{{ route('materiales.index') }}"><span class="eco-mark" aria-hidden="true"></span>EcoSuma</a>
            <nav class="eco-nav" aria-label="Navegación principal">
                <a href="{{ route('materiales.index') }}" @if(($seccion ?? null) === 'materiales') aria-current="true" @endif>Materiales</a>
                <a href="{{ route('centros.index') }}" @if(($seccion ?? null) === 'centros') aria-current="true" @endif>Centros de acopio</a>
                @auth
                    <a href="{{ route('panel.'.strtolower(auth()->user()->rol->value)) }}">Mi panel</a>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Cerrar sesión</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" @if(request()->routeIs('login', 'login.iniciar')) aria-current="page" @endif>Iniciar sesión</a>
                @endauth
            </nav>
        </div>
    </header>
    <main id="contenido" class="eco-shell eco-main">
        @yield('contenido')
    </main>
</body>
</html>
