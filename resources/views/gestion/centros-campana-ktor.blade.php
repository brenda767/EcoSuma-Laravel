<section class="eco-card eco-gestion">
    <h2>Centros participantes</h2>
    @php($activosCampana = collect($centrosCampana)->where('participacionActiva', true))
    <ul class="eco-centro-etiquetas">
        @forelse($activosCampana as $centro)
            <li>
                {{ $centro->nombre }}
                <form method="post" action="{{ route('ktor.programas.centros', [$id, 'desactivar']) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="revisionEsperada" value="{{ $registro->revision }}">
                    <input type="hidden" name="idCentro" value="{{ $centro->idCentro }}">
                    <button class="eco-button-secondary" type="submit">Desactivar participación</button>
                </form>
            </li>
        @empty
            <li>Sin centros participantes</li>
        @endforelse
    </ul>
    @php($disponiblesCampana = array_diff_key($centros, array_flip($activosCampana->pluck('idCentro')->all())))
    @if($disponiblesCampana)
        <form method="post" action="{{ route('ktor.programas.centros', [$id, 'asignar']) }}">
            @csrf @method('PUT')
            <input type="hidden" name="revisionEsperada" value="{{ $registro->revision }}">
            <label>Centro de acopio<select name="idCentro" required><option value="">Selecciona un centro</option>
                @foreach($disponiblesCampana as $idCentro => $nombre)
                    <option value="{{ $idCentro }}">{{ $nombre }}</option>
                @endforeach
            </select></label>
            <button class="eco-button-secondary" type="submit">Asignar centro</button>
        </form>
    @endif
</section>
