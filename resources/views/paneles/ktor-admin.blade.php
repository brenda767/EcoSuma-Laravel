@if($seccion === 'beneficios')
    <details class="eco-card">
        <summary>Crear beneficio</summary>
        <form action="{{ route('ktor.beneficios.crear') }}" method="post" class="eco-access-fields">
            @csrf
            <label for="beneficio-nombre">Nombre</label>
            <input id="beneficio-nombre" name="nombre" required>
            <label for="beneficio-descripcion">Descripción</label>
            <textarea id="beneficio-descripcion" name="descripcion"></textarea>
            <label for="beneficio-puntos">EcoPuntos requeridos</label>
            <input id="beneficio-puntos" name="puntosRequeridos" inputmode="decimal" required>
            <label for="beneficio-stock">Stock inicial</label>
            <input id="beneficio-stock" name="stockInicial" type="number" min="0" step="1" required>
            <button type="submit" class="eco-button">Crear beneficio</button>
        </form>
    </details>
@elseif($seccion === 'canjes')
    <form action="{{ route('ktor.panel', 'canjes') }}" class="eco-card">
        <label for="canje-titular">ID del ciudadano</label>
        <input id="canje-titular" name="idUsuario" type="number" min="1" step="1" value="{{ $buscar['idUsuario'] ?? '' }}" required>
        <button type="submit" class="eco-button-secondary">Consultar canjes</button>
        <a class="eco-text-link" href="{{ route('ktor.panel', 'ciudadanos') }}">Buscar ID del ciudadano</a>
    </form>
    @if(is_numeric($saldo['disponibles'] ?? null))
        <p class="eco-notice">EcoPuntos disponibles: {{ $saldo['disponibles'] }}</p>
    @endif
@elseif($programas)
    <details class="eco-card">
        <summary>{{ $seccion === 'talleres' ? 'Crear borrador de taller' : 'Crear borrador de campaña' }}</summary>
        <form action="{{ route('ktor.programas.crear', $seccion) }}" method="post" class="eco-access-fields">
            @csrf
            <input type="hidden" name="claveIdempotencia" value="{{ old('claveIdempotencia') ?? (string) \Illuminate\Support\Str::uuid() }}">
            <label for="programa-titulo">Título</label>
            <input id="programa-titulo" name="titulo" maxlength="150" value="{{ old('titulo') }}" required>
            <label for="programa-descripcion">Descripción</label>
            <textarea id="programa-descripcion" name="descripcion" required>{{ old('descripcion') }}</textarea>
            <label for="programa-ubicacion">Ubicación</label>
            <input id="programa-ubicacion" name="ubicacion" maxlength="300" value="{{ old('ubicacion') }}">
            <label for="programa-imagen">URL HTTPS de imagen</label>
            <input id="programa-imagen" name="imagenUrl" type="url" value="{{ old('imagenUrl') }}">
            <label for="programa-inicio">Inicio, hora de Ciudad de México</label>
            <input id="programa-inicio" name="fechaInicio" type="datetime-local" value="{{ old('fechaInicio') }}">
            <label for="programa-fin">Término, hora de Ciudad de México</label>
            <input id="programa-fin" name="fechaFin" type="datetime-local" value="{{ old('fechaFin') }}">
            @if($seccion === 'talleres')
                <label for="programa-modalidad">Modalidad</label>
                <select id="programa-modalidad" name="modalidad">
                    <option value="">Seleccionar modalidad</option>
                    <option value="PRESENCIAL" @selected(old('modalidad') === 'PRESENCIAL')>Presencial</option>
                    <option value="VIRTUAL" @selected(old('modalidad') === 'VIRTUAL')>Virtual</option>
                </select>
                <label for="programa-capacidad">Capacidad informativa</label>
                <input id="programa-capacidad" name="capacidadInformativa" type="number" min="1" step="1" value="{{ old('capacidadInformativa') }}">
                <label for="programa-formulario">Enlace de inscripción de Google Forms</label>
                <input id="programa-formulario" name="urlInscripcion" type="url" value="{{ old('urlInscripcion') }}">
            @else
                <label for="programa-objetivo">Objetivo ambiental</label>
                <textarea id="programa-objetivo" name="objetivoAmbiental" required>{{ old('objetivoAmbiental') }}</textarea>
                <label for="programa-condiciones">Condiciones de participación</label>
                <textarea id="programa-condiciones" name="condicionesParticipacion">{{ old('condicionesParticipacion') }}</textarea>
            @endif
            <button type="submit" class="eco-button">Guardar borrador</button>
        </form>
    </details>
@endif
