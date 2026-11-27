@if($registros->isEmpty())
    <p class="eco-notice">No hay resultados para mostrar.</p>
@else
    <div class="eco-tabla" tabindex="0" role="region" aria-label="{{ $menu[$seccion] }}">
        <table>
            <thead><tr>@foreach($encabezados as $encabezado)<th scope="col">{{ $encabezado }}</th>@endforeach</tr></thead>
            <tbody>@foreach($registros as $fila)<tr>@foreach($fila as $valor)<td>{{ $valor }}</td>@endforeach</tr>@endforeach</tbody>
        </table>
    </div>
@endif
