<nav class="eco-perfil-pestanas" aria-label="Secciones del perfil">
    @foreach(['cuenta'=>'Mi cuenta','apariencia'=>'Apariencia','accesibilidad'=>'Accesibilidad','personaje'=>'Mi EcoPersonaje','notificaciones'=>'Notificaciones','seguridad'=>'Seguridad'] as $clave=>$texto)
        <a href="{{ $clave === 'personaje' ? route(($sesionKtor ?? null) ? 'ktor.personaje.editar' : 'perfil.editar') : route(($sesionKtor ?? null) ? 'ktor.configuracion.editar' : 'configuracion.editar',$clave) }}" @if(($pestana ?? 'personaje') === $clave) aria-current="page" @endif>{{ $texto }}</a>
    @endforeach
</nav>
