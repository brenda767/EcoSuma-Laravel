<section class="eco-card">
    <h2>Disponibilidad del beneficio</h2>
    <p>{{ $opcionesBeneficio['stock'] ?? '—' }} disponibles · {{ ($opcionesBeneficio['activo'] ?? false) ? 'Activo' : 'Inactivo' }}</p>
    <form class="eco-gestion" method="post" action="{{ route('ktor.beneficios.estado', [$id, 'stock']) }}">
        @csrf @method('PUT')
        <div class="eco-formulario-grid">
            <label>Cambio en existencias<input type="number" name="variacion" step="1" required></label>
            <label>Motivo<input name="motivo" required></label>
        </div>
        <button class="eco-button-secondary" type="submit">Guardar existencias</button>
    </form>
    @php($accionEstado = ($opcionesBeneficio['activo'] ?? false) ? 'desactivar' : 'reactivar')
    <form class="eco-gestion" method="post" action="{{ route('ktor.beneficios.estado', [$id, $accionEstado]) }}">
        @csrf @method('PUT')
        <label>Motivo del cambio<input name="motivo" required></label>
        <button class="eco-button-secondary" type="submit">{{ $accionEstado === 'desactivar' ? 'Desactivar beneficio' : 'Reactivar beneficio' }}</button>
    </form>
</section>
