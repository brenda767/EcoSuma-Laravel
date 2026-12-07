@unless($modo)
    <form class="eco-acciones eco-orden-canjes" method="get" action="{{ route('panel.administrador', 'canjes') }}">
        <label>Ordenar historial
            <select name="orden">
                @foreach(['folio_desc'=>'Folio descendente','folio_asc'=>'Folio ascendente','fecha_desc'=>'Más recientes','fecha_asc'=>'Más antiguos'] as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(($filtros['orden'] ?? 'folio_desc') === $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </label>
        <input type="hidden" name="por_pagina" value="{{ $filas->perPage() }}">
        <button class="eco-button-secondary">Ordenar</button>
    </form>
@endunless
@if($filas->isEmpty())
    <p class="eco-notice">No hay canjes para los filtros seleccionados.</p>
@else
    <div class="eco-tabla eco-tabla-canjes" role="region" aria-label="Historial de canjes" tabindex="0">
        <table>
            <thead><tr>@foreach(['N.º','Folio','Ciudadano','Beneficio','EcoPuntos','Origen','Fecha','Acción'] as $columna)<th scope="col">{{ $columna }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($filas as $canje)
                    <tr>
                        <td data-etiqueta="N.º">{{ $filas->firstItem() + $loop->index }}</td>
                        <td data-etiqueta="Folio">{{ $canje->folio_publico }}</td>
                        <td data-etiqueta="Ciudadano">{{ $canje->ciudadano->name }} <small>{{ $canje->ciudadano->codigo_ciudadano }}</small></td>
                        <td data-etiqueta="Beneficio">{{ $canje->beneficio->nombre }}</td>
                        <td data-etiqueta="EcoPuntos">{{ $canje->puntos }}</td>
                        <td data-etiqueta="Origen">{{ $canje->centro?->nombre ?? ($canje->operador ? 'Administración' : 'Sin centro histórico') }}</td>
                        <td data-etiqueta="Fecha">{{ $canje->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</td>
                        <td data-etiqueta="Acción"><a class="eco-text-link" href="{{ route('panel.canje.detalle', $canje) }}">Ver detalle</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
