@if($filas->isEmpty())
    <p>No encontramos personas con esos datos.</p>
@else
    <table class="eco-directorio">
        <thead><tr><th scope="col">Nombre</th><th scope="col">Código ECO</th><th scope="col">Colonia</th><th scope="col">Rol</th><th scope="col">Estado</th></tr></thead>
        <tbody>@foreach($filas as $persona)<tr>
            <th scope="row"><span class="eco-inicial" aria-hidden="true">{{ mb_strtoupper(mb_substr($persona->name,0,1)) }}</span>{{ $persona->name }}</th>
            <td data-etiqueta="Código ECO">{{ $persona->codigo_ciudadano ?? '—' }}</td><td data-etiqueta="Colonia">{{ $persona->colonia ?? 'Sin colonia registrada' }}</td>
            <td data-etiqueta="Rol">{{ $persona->rol->value }}</td><td data-etiqueta="Estado">{{ $persona->activo ? 'Activo' : 'Inactivo' }}</td>
        </tr>@endforeach</tbody>
    </table>
    {{ $filas->links('paneles.paginacion') }}
@endif
