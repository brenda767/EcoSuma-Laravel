@extends('catalogo.layout')
@section('titulo', $titulo)
@section('contenido')
    <header class="eco-card eco-ficha-cabecera">
        <div>
            <h1>{{ $titulo }}</h1>
            <p>{{ $sesion->nombre }} · {{ $sesion->esAdministrador() ? 'Administración' : 'Personal de acopio' }}</p>
        </div>
        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button type="submit" class="eco-button-secondary">Cerrar sesión</button>
        </form>
    </header>
    <nav aria-label="Módulos de operación de EcoSuma">
        @foreach($menu as $clave => $modulo)
            <a class="eco-button-secondary" href="{{ route('ktor.panel', $clave) }}"
                @if($seccion === $clave) aria-current="page" @endif>{{ $modulo[1] }}</a>
        @endforeach
    </nav>
    @if($errors->any()) <p class="eco-notice" role="alert">{{ $errors->first() }}</p> @endif
    @if(session('mensaje')) <p class="eco-notice" role="status">{{ session('mensaje') }}</p> @endif
    @if(session('errorOperacion')) <p class="eco-notice" role="alert">{{ session('errorOperacion') }}</p> @endif
    @if($error) <p class="eco-notice" role="alert">{{ $error }}</p> @endif

    @php($accionesAdmin = $sesion->esAdministrador() && ($programas || $seccion === 'canjes'))
    @if($sesion->esAdministrador()) @include('paneles.ktor-admin') @endif

    @php($gestionaMateriales = $seccion === 'materiales' && !$sesion->esAdministrador())
    @if(($seccion === 'centros' && $sesion->esAdministrador()) || $miCentro !== null)
        @include('paneles.ktor-centro')
    @endif
    @if($gestionaMateriales)
        <form action="{{ route('ktor.materiales.agregar') }}" method="post" class="eco-card">
            @csrf
            <label for="asociar-material">ID del material</label>
            <input id="asociar-material" name="idMaterial" type="number" min="1" step="1" required>
            <a class="eco-text-link" href="{{ route('materiales.index') }}">Consultar catálogo de materiales</a>
            <button class="eco-button-secondary" type="submit">Asociar material</button>
        </form>
    @endif
    @if($seccion === 'reciclaje')
        <form action="{{ route('ktor.panel', 'reciclaje') }}" class="eco-card">
            <label for="reciclaje-desde">Desde</label>
            <input id="reciclaje-desde" name="fechaInicio" type="date" value="{{ $buscar['fechaInicio'] ?? '' }}">
            <label for="reciclaje-hasta">Hasta</label>
            <input id="reciclaje-hasta" name="fechaFin" type="date" value="{{ $buscar['fechaFin'] ?? '' }}">
            <button type="submit" class="eco-button-secondary">Filtrar</button>
            @unless($error)
                <a class="eco-button-secondary" href="{{ route('ktor.reciclaje.pdf', $buscar) }}">Descargar PDF</a>
            @endunless
        </form>
    @endif
    @if($seccion === 'ciudadanos')
        <form action="{{ route('ktor.panel', 'ciudadanos') }}" class="eco-card">
            <label for="ktor-id">Buscar por ID del ciudadano</label>
            <input id="ktor-id" name="id" type="number" min="1" step="1" value="{{ $buscar['id'] ?? '' }}">
            <label for="ktor-nombre">O buscar por nombre</label>
            <input id="ktor-nombre" name="nombre" type="search" minlength="3" maxlength="150" value="{{ $buscar['nombre'] ?? '' }}">
            <button type="submit" class="eco-button-secondary">Buscar</button>
        </form>
        @unless($sesion->esAdministrador())
            <details class="eco-card">
                <summary>Registrar ciudadano</summary>
                <form action="{{ route('ktor.ciudadanos.registrar') }}" method="post" class="eco-access-fields">
                    @csrf
                    <label for="alta-nombre">Nombre</label>
                    <input id="alta-nombre" name="nombre" autocomplete="given-name" required>
                    <label for="alta-apellido">Apellido</label>
                    <input id="alta-apellido" name="apellido" autocomplete="family-name" required>
                    <label for="alta-correo">Correo</label>
                    <input id="alta-correo" name="correo" type="email" autocomplete="email" required maxlength="254">
                    <label for="alta-password">Contraseña</label>
                    <input id="alta-password" name="password" type="password" autocomplete="new-password" required minlength="8">
                    <button type="submit" class="eco-button">Registrar ciudadano</button>
                </form>
            </details>
        @endunless
    @endif

    @if($seccion === 'entregas' && !$sesion->esAdministrador())
        @php($elegibles = array_filter($materiales, static fn ($m) => ($m->activo ?? null) === true && ($m->materialActivo ?? null) === true))
        @if($elegibles)
            <details class="eco-card">
                <summary>Registrar entrega</summary>
                <form action="{{ route('ktor.entregas.registrar') }}" method="post" class="eco-access-fields">
                    @csrf
                    <label for="entrega-ciudadano">ID del ciudadano</label>
                    <input id="entrega-ciudadano" name="idCiudadano" type="number" min="1" step="1" required>
                    <a class="eco-text-link" href="{{ route('ktor.panel', 'ciudadanos') }}">Buscar ID del ciudadano</a>
                    <label for="entrega-material">Material aceptado</label>
                    <select id="entrega-material" name="idMaterial" required>
                        <option value="">Selecciona un material</option>
                        @foreach($elegibles as $material)
                            <option value="{{ $material->idMaterial }}">{{ $material->nombre }}</option>
                        @endforeach
                    </select>
                    <label for="entrega-cantidad">Cantidad en la unidad del material</label>
                    <input id="entrega-cantidad" name="cantidad" inputmode="decimal" required maxlength="128">
                    <button type="submit" class="eco-button">Registrar entrega</button>
                </form>
            </details>
        @elseif(!$error)
            <p class="eco-notice">El centro carece de materiales habilitados para nuevas entregas.</p>
        @endif
    @endif

    @if($filas)
        <div class="eco-tabla" tabindex="0" role="region" aria-label="{{ $titulo }}">
            <table>
                <caption>{{ $titulo }}</caption>
                <thead><tr>
                    @foreach($columnas as $etiqueta) <th scope="col">{{ $etiqueta }}</th> @endforeach
                    @if($accionesAdmin || $gestionaMateriales || ($seccion === 'entregas' && !$sesion->esAdministrador())) <th scope="col">Acciones</th> @endif
                </tr></thead>
                <tbody>
                @foreach($filas as $fila)
                    <tr>
                        @foreach($columnas as $campo => $etiqueta)
                            @php($valor = $fila->{$campo} ?? null)
                            <td>{{ is_scalar($valor) ? $valor : '—' }}</td>
                        @endforeach
                        @if($accionesAdmin)
                            <td>@include('paneles.ktor-admin-acciones')</td>
                        @elseif($gestionaMateriales)
                            <td>
                                @if(is_int($fila->idMaterial ?? null) && $fila->idMaterial > 0
                                    && (($fila->activo ?? false) || ($fila->materialActivo ?? false)))
                                    <form action="{{ route('ktor.materiales.cambiar', $fila->idMaterial) }}" method="post">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="activo" value="{{ $fila->activo ? '0' : '1' }}">
                                        <button class="eco-button-secondary" type="submit">{{ $fila->activo ? 'Desactivar' : 'Activar' }}</button>
                                    </form>
                                @endif
                            </td>
                        @elseif($seccion === 'entregas' && !$sesion->esAdministrador())
                            <td>
                                @if(($fila->estado ?? null) === 'PENDIENTE' && is_int($fila->id ?? null) && $fila->id > 0)
                                    <form action="{{ route('ktor.entregas.resolver', [$fila->id, 'confirmar']) }}" method="post">
                                        @csrf @method('PUT')
                                        <button class="eco-button-secondary" type="submit">Confirmar entrega</button>
                                    </form>
                                    <details>
                                        <summary>Rechazar entrega</summary>
                                        <form action="{{ route('ktor.entregas.resolver', [$fila->id, 'rechazar']) }}" method="post">
                                            @csrf @method('PUT')
                                            <label for="motivo-{{ $fila->id }}">Motivo</label>
                                            <input id="motivo-{{ $fila->id }}" name="motivo" required maxlength="300">
                                            <button class="eco-button-secondary" type="submit">Confirmar rechazo</button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($siguiente)
            <a class="eco-button-secondary" href="{{ route('ktor.panel', ['seccion' => $seccion] + $siguiente) }}">Ver registros anteriores</a>
        @endif
    @elseif(!$error && $miCentro === null)
        <p class="eco-notice">{{ $seccion === 'ciudadanos' && !$sesion->esAdministrador() && empty($buscar['nombre']) && empty($buscar['id'])
            ? 'Escribe un ID de ciudadano o al menos tres caracteres del nombre.'
            : ($seccion === 'canjes' && empty($buscar['idUsuario']) ? 'Indica un ID de ciudadano para consultar sus canjes.' : 'No se encontraron registros.') }}</p>
    @endif
@endsection
