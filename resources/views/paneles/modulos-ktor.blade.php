@if(isset($opcionesConsulta) && $modo)
    <form class="eco-card eco-filtros-f8 eco-busqueda" method="get" action="{{ route('ktor.panel', $hub) }}" aria-label="Opciones de consulta">
        <label>¿Qué deseas consultar?<select name="tipo" data-cambiar-consulta>
            @foreach($opcionesConsulta as $codigo => $etiqueta)
                <option value="{{ $codigo }}" @selected($codigo === $modo)>{{ $etiqueta }}</option>
            @endforeach
        </select></label>
        <div class="eco-filtros-actions"><button class="eco-button">@include('navegacion.icono',['icono'=>'buscar']) Consultar</button></div>
    </form>
@endif

@if(isset($sinContrato))
    <p class="eco-notice" role="status">{{ $sinContrato }}</p>
@else
    @if(session('errorOperacion'))<p class="eco-notice eco-validation" role="alert">{{ session('errorOperacion') }}</p>@endif
    @if($error)<p class="eco-notice eco-validation" role="alert">{{ $error }}</p>@endif
    @if($referencias['incompletas'])<p class="eco-notice" role="status">Algunos nombres relacionados no se pudieron consultar en Ktor.</p>@endif

    @if($seccion === 'centros' && $acopio && !$modo)
        @include('paneles.centros-ktor')
    @elseif($seccion === 'mi-centro')
        @if($miCentro !== null) @include('paneles.ktor-centro') @endif
    @elseif($seccion === 'entregas')
        @if($acopio && !$modo) @include('paneles.form-entrega-ktor') @endif
        @include('paneles.filtros-ktor')
        @include('paneles.reciclajes-ktor')
    @elseif($seccion === 'materiales' && $acopio && !$modo)
        @include('paneles.aceptacion-ktor')
    @else
        @if($aceptadosPorCentro)
            <form class="eco-card eco-filtros-f8 eco-busqueda" action="{{ route('ktor.panel', $hub) }}" method="get">
                <input type="hidden" name="tipo" value="centros">
                <label>Centro de acopio
                    <select name="idCentro" required>
                        <option value="">Selecciona un centro</option>
                        @foreach($centrosReporte as $sede)
                            <option value="{{ $sede->id }}" @selected(($buscar['idCentro'] ?? null) == $sede->id)>{{ $sede->nombre }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="eco-filtros-actions"><button class="eco-button">Consultar materiales</button></div>
            </form>
        @elseif($seccion === 'ciudadanos')
            @unless($acopio)
                <nav class="eco-directorio-tabs" aria-label="Vista del directorio">
                    <a class="eco-button-secondary" href="{{ route('ktor.panel', 'ciudadanos') }}" aria-current="page">Ciudadanos</a>
                    <a class="eco-button-secondary" href="{{ route('ktor.panel', 'personal') }}">Directorio de personal</a>
                </nav>
            @endunless
            @if($acopio && !$modo)
                <a class="eco-button" href="{{ route('ktor.formularios.nuevo', 'ciudadanos') }}">Registrar ciudadano</a>
            @endif
            @include('paneles.filtros-ktor')
        @elseif($seccion === 'personal')
            <nav class="eco-directorio-tabs" aria-label="Vista del directorio">
                <a class="eco-button-secondary" href="{{ route('ktor.panel', 'ciudadanos') }}">Ciudadanos</a>
                <a class="eco-button-secondary" href="{{ route('ktor.panel', 'personal') }}" aria-current="page">Directorio de personal</a>
            </nav>
            <a class="eco-button" href="{{ route('ktor.formularios.nuevo', 'personal') }}">Registrar personal de acopio</a>
        @elseif($seccion === 'centros' && !$modo)
            <div class="eco-acciones eco-operaciones-centros">
                <a class="eco-button" href="{{ route('ktor.formularios.nuevo', 'centros') }}">Registrar centro</a>
                <a class="eco-button-secondary" href="{{ route('ktor.panel', ['seccion'=>'reportes-y-consultas','tipo'=>'centros']) }}">Consultar reportes de centros</a>
            </div>
        @elseif(($programas || $seccion === 'beneficios') && !$acopio && !$modo)
            <a class="eco-button" href="{{ route('ktor.formularios.nuevo', $seccion) }}">Crear {{ ['talleres' => 'taller', 'campanas' => 'campaña', 'beneficios' => 'beneficio'][$seccion] }}</a>
        @elseif($seccion === 'materiales' && !$acopio && !$modo)
            <a class="eco-button" href="{{ route('ktor.formularios.nuevo', 'materiales') }}">Crear nuevo material</a>
            <p class="eco-notice">Ktor permite consultar la tasa de EcoPuntos. Para editarla sin perder la descripción del material se necesita que Ktor devuelva ese campo.</p>
        @elseif(in_array($seccion, ['canjes', 'movimientos', 'reciclaje'], true))
            @include('paneles.filtros-ktor')
        @endif

        @if($seccion === 'beneficios' && !$acopio && !$modo)
            <div class="eco-lista-materiales">
                @forelse($filas as $beneficio)
                    <article class="eco-card">
                        @include('catalogo.ilustracion',['figura'=>'recompensa'])
                        <h3>{{ $beneficio->nombre }}</h3>
                        <p><strong>{{ $beneficio->puntosRequeridos }} EcoPuntos</strong> · {{ $beneficio->stock }} disponibles</p>
                        <p>{{ $beneficio->descripcion ?? '' }}</p>
                        <p>{{ ($beneficio->activo ?? false) ? 'Activo' : 'Inactivo' }}</p>
                        <a class="eco-text-link" href="{{ route('ktor.formularios.editar', ['beneficios', $beneficio->id]) }}">Editar beneficio</a>
                    </article>
                @empty
                    @unless($error)<p>Aún no hay beneficios.</p>@endunless
                @endforelse
            </div>
        @elseif($seccion === 'ciudadanos' && $acopio && empty($buscar['nombre']) && empty($buscar['id']))
            <p class="eco-notice">Escribe un ID de ciudadano o al menos tres caracteres del nombre.</p>
        @elseif(in_array($seccion, ['canjes', 'movimientos'], true) && empty($buscar['idUsuario']))
            <p class="eco-notice">Busca y selecciona un ciudadano para consultar su historial.</p>
        @elseif(!$aceptadosPorCentro || isset($buscar['idCentro']))
            @if($filas || !$error) @include('paneles.tabla-ktor') @endif
        @endif
    @endif

    @if($siguiente)
        @php($params = array_replace($buscar, $siguiente, $modo ? ['seccion' => $hub, 'tipo' => $modo] : ['seccion' => $seccion]))
        <div class="eco-pagination"><a class="eco-button-secondary" href="{{ route('ktor.panel', $params) }}">Ver más registros</a></div>
    @endif
@endif
