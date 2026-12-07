<nav class="eco-perfil-pestanas" aria-label="Secciones del perfil">
    @foreach(['cuenta'=>'Mi cuenta','apariencia'=>'Apariencia','accesibilidad'=>'Accesibilidad','personaje'=>'Mi EcoPersonaje','notificaciones'=>'Notificaciones','seguridad'=>'Seguridad'] as $clave=>$texto)
        <a href="{{ $clave === 'personaje' ? route('perfil.editar') : route('configuracion.editar',$clave) }}" @if(($pestana ?? 'personaje') === $clave) aria-current="page" @endif>{{ $texto }}</a>
    @endforeach
</nav>
