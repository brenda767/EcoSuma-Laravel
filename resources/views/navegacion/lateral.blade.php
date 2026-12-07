@php
    $admin = $personal->rol->value === 'ADMINISTRADOR';
    $opcionesMenu = $admin ? [
        ['centros','Centros de acopio','sede'], ['@ciudadanos','Ciudadanos','persona'], ['materiales','Materiales y EcoPuntos','hoja'], ['talleres','Talleres','libro'],
        ['campanas','Campañas','bandera'], ['beneficios','Beneficios','regalo'], ['canjes','Canjes','canje'],
        ['reportes-y-consultas','Reportes y consultas','tabla'], ['reportes','Reportes por colonia','mapa'],
    ] : [
        ['reciclajes','Entregas','caja'], ['materiales','Materiales aceptados','hoja'], ['@ciudadanos','Ciudadanos','persona'],
        ['centros','Centros de acopio','sede'], ['consultas-generales','Consultas generales','tabla'],
    ];
    $moduloActivo = match (true) {
        request()->routeIs('gestion.centros.*', 'gestion.mi-centro*') => 'centros',
        request()->routeIs('gestion.materiales.*') => 'materiales',
        request()->routeIs('programas.editar') => request()->route('tipo'),
        request()->routeIs('ciudadanos.*', 'gestion.ciudadanos.*') => '@ciudadanos',
        request()->routeIs('notificaciones.*') => '@notificaciones',
        request()->routeIs('panel.canje.detalle') => $admin ? 'canjes' : 'consultas-generales',
        default => null,
    };
    $opcionesMenu = array_merge([['','Inicio','casa']], $opcionesMenu, [
        ['@notificaciones','Notificaciones','campana'], ['@perfil.editar','Mi perfil y configuración','persona'],
    ]);
@endphp
<aside id="eco-menu-lateral" class="eco-lateral">
    <nav aria-label="{{ $admin ? 'Menú de administración' : 'Menú de acopio' }}">
        @foreach($opcionesMenu as [$destino,$etiqueta,$icono])
            @php
                $ruta = str_starts_with($destino,'@') ? 'gestion.'.substr($destino,1) : $panelPersonal;
                $ruta = match($destino) { '@ciudadanos'=>'ciudadanos.index', '@notificaciones'=>'notificaciones', '@perfil.editar'=>'configuracion.editar', default=>$ruta };
                $parametros = $ruta === $panelPersonal && $destino !== '' ? ['seccion'=>$destino] : [];
                if ($sesionKtor) {
                    $ruta = 'ktor.panel';
                    $modulo = match ($destino) {
                        'reciclajes' => 'entregas',
                        '@ciudadanos' => 'ciudadanos',
                        'reportes' => 'reciclaje',
                        default => $destino,
                    };
                    $parametros = $modulo !== '' ? ['seccion' => $modulo] : [];
                    if ($destino === '@perfil.editar') {
                        $ruta = 'ktor.configuracion.editar';
                        $parametros = [];
                    } elseif ($destino === '@notificaciones') {
                        $parametros = ['seccion' => 'notificaciones'];
                    }
                    $actual = $ruta === 'ktor.configuracion.editar'
                        ? request()->routeIs('ktor.configuracion.*', 'ktor.personaje.*')
                        : request()->routeIs('ktor.panel') && (
                            request()->route('seccion', '') === ($parametros['seccion'] ?? '')
                            || ($destino === 'centros' && in_array(request()->route('seccion'), ['mi-centro', 'personal'], true))
                        );
                } else {
                    $actual = $moduloActivo === $destino || (request()->routeIs($ruta) && ($ruta !== $panelPersonal || request()->route('seccion','') === $destino));
                }
            @endphp
            <a href="{{ route($ruta,$parametros) }}" @if($actual) aria-current="page" @endif>
                @include('navegacion.icono') <span>{{ $etiqueta }}</span>
            </a>
        @endforeach
        <form method="post" action="{{ route('logout') }}">@csrf <button type="submit">@include('navegacion.icono',['icono'=>'salir']) Cerrar sesión</button></form>
    </nav>
</aside>
