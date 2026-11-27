@if($filas === [])
    <p class="eco-notice">No hay resultados para mostrar.</p>
@else
    <div class="eco-tabla" tabindex="0" role="region" aria-label="{{ $menu[$seccion] }}">
        <table>
            <thead><tr>@foreach($encabezados as $encabezado)<th scope="col">{{ $encabezado }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($filas as $fila)
                    <tr>@foreach($columnas as $columna)<td>{{ $fila[$columna] }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
