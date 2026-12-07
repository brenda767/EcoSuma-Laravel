@if($seccion === 'canjes' && ($fila->estado ?? null) === 'PENDIENTE' && is_int($fila->id ?? null)
    && $fila->id > 0 && (int) ($buscar['idUsuario'] ?? 0) === ($fila->usuarioId ?? null))
    <form action="{{ route('ktor.canjes.resolver', [$fila->id, 'confirmar']) }}" method="post">
        @csrf @method('PUT')
        <input type="hidden" name="idUsuario" value="{{ $fila->usuarioId }}">
        <button class="eco-button-secondary" type="submit">Confirmar canje</button>
    </form>
    <details>
        <summary>Cancelar canje</summary>
        <form action="{{ route('ktor.canjes.resolver', [$fila->id, 'cancelar']) }}" method="post">
            @csrf @method('PUT')
            <input type="hidden" name="idUsuario" value="{{ $fila->usuarioId }}">
            <label for="canje-motivo-{{ $fila->id }}">Motivo</label>
            <input id="canje-motivo-{{ $fila->id }}" name="motivo" required>
            <button class="eco-button-secondary" type="submit">Confirmar cancelación</button>
        </form>
    </details>
@elseif($programas)
    @php($programaId = $seccion === 'talleres' ? ($fila->idTaller ?? null) : ($fila->idCampana ?? null))
    @if(is_int($programaId) && $programaId > 0 && ($fila->revision ?? 0) > 0)
        @if($fila->estado === 'BORRADOR')
            <form action="{{ route('ktor.programas.actualizar', [$seccion, $programaId, 'publicar']) }}" method="post">
                @csrf @method('PUT')
                <input type="hidden" name="revisionEsperada" value="{{ $fila->revision }}">
                <button class="eco-button-secondary" type="submit">Publicar</button>
            </form>
        @elseif(in_array($fila->estado, ['PUBLICADO', 'PUBLICADA'], true))
            <details>
                <summary>Cancelar publicación</summary>
                <form action="{{ route('ktor.programas.actualizar', [$seccion, $programaId, 'cancelar']) }}" method="post">
                    @csrf @method('PUT')
                    <input type="hidden" name="revisionEsperada" value="{{ $fila->revision }}">
                    <label for="programa-motivo-{{ $programaId }}">Motivo</label>
                    <input id="programa-motivo-{{ $programaId }}" name="motivo" required>
                    <button class="eco-button-secondary" type="submit">Confirmar cancelación</button>
                </form>
            </details>
        @endif
    @endif
@endif
