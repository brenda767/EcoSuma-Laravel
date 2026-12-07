<header class="eco-header">
    <div class="eco-shell eco-header-inner eco-privado-barra">
        <button type="button" class="eco-menu-boton" aria-label="Alternar menú lateral" aria-controls="eco-menu-lateral" aria-expanded="true" data-menu-lateral>
            @include('navegacion.icono',['icono'=>'menu'])
        </button>
        <a class="eco-brand" href="{{ route($panelPersonal) }}" aria-label="EcoSuma, volver al panel">@include('navegacion.marca')</a>
        <div class="eco-privado-acciones">
            @include('notificaciones.campana')
            <details class="eco-avisos eco-cuenta">
                <summary aria-label="Menú de {{ $personal->name }}">
                    <span class="eco-nav-avatar">@include('perfil.personaje', ['preferencias' => $personal->ecopersonaje ?? [], 'vistaPrevia' => false])</span>
                    <span class="eco-nombre-cuenta">{{ $personal->name }}</span>
                </summary>
                <div class="eco-card">
                    <a href="{{ route('configuracion.editar') }}">Mi perfil y configuración</a>
                    <form method="post" action="{{ route('logout') }}">@csrf <button type="submit">Cerrar sesión</button></form>
                </div>
            </details>
        </div>
    </div>
</header>
