<details class="eco-card" @if($miCentro !== null) open @endif>
    <summary>{{ $miCentro !== null ? 'Editar mi centro' : 'Crear centro de acopio' }}</summary>
    <form action="{{ $miCentro !== null ? route('ktor.centro.editar') : route('ktor.centros.crear') }}" method="post" class="eco-access-fields">
        @csrf
        @if($miCentro !== null) @method('PUT') @endif
        <label for="centro-nombre">Nombre</label>
        <input id="centro-nombre" name="nombre" value="{{ old('nombre', $miCentro['nombre'] ?? '') }}" required>
        <label for="centro-direccion">Dirección</label>
        <input id="centro-direccion" name="direccion" value="{{ old('direccion', $miCentro['direccion'] ?? '') }}" required>
        <label for="centro-horario">Horario</label>
        <input id="centro-horario" name="horario" value="{{ old('horario', $miCentro['horario'] ?? '') }}">
        <label for="centro-telefono">Teléfono</label>
        <input id="centro-telefono" name="telefono" type="tel" value="{{ old('telefono', $miCentro['telefono'] ?? '') }}">
        <label for="centro-latitud">Latitud</label>
        <input id="centro-latitud" name="latitud" type="number" step="any" min="-90" max="90" value="{{ old('latitud', $miCentro['latitud'] ?? '') }}">
        <label for="centro-longitud">Longitud</label>
        <input id="centro-longitud" name="longitud" type="number" step="any" min="-180" max="180" value="{{ old('longitud', $miCentro['longitud'] ?? '') }}">
        <button type="submit" class="eco-button">{{ $miCentro !== null ? 'Guardar centro' : 'Crear centro' }}</button>
    </form>
</details>
