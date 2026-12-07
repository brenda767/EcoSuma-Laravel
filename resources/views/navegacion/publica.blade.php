<header class="eco-header eco-public-header">
    <div class="eco-shell eco-header-inner">
        <a class="eco-brand" href="{{ route('inicio') }}">@include('navegacion.marca')</a>
        <button type="button" class="eco-menu-boton" aria-controls="eco-menu-publico" aria-expanded="false" data-menu-publico>
            @include('navegacion.icono',['icono'=>'menu']) <span>Menú</span>
        </button>
        <nav id="eco-menu-publico" class="eco-nav eco-nav-publica" aria-label="Navegación pública">
            <a href="{{ route('inicio') }}" @if(request()->routeIs('inicio')) aria-current="page" @endif>Inicio</a>
            <a href="{{ route('materiales.index') }}" @if(request()->routeIs('materiales.*')) aria-current="page" @endif>Materiales</a>
            <a href="{{ route('centros.index') }}" @if(request()->routeIs('centros.*')) aria-current="page" @endif>Centros de acopio</a>
            <a href="{{ route('actividades', 'talleres') }}">Talleres</a>
            <a href="{{ route('actividades', 'campanas') }}">Campañas</a>
            <a class="eco-button" href="{{ route('login') }}">Iniciar sesión</a>
        </nav>
    </div>
</header>
