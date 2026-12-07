@if($registros->isEmpty())
    <div class="eco-card eco-vacio">@include('catalogo.ilustracion',['figura'=>'vegetal'])<p>No hay resultados para mostrar.</p></div>
@else
    <div class="eco-tabla" tabindex="0" role="region" aria-label="{{ $menu[$seccion] }}">
        <table>
            <thead><tr><th scope="col">N.º</th>@foreach($encabezados as $encabezado)<th scope="col">{{ $encabezado }}</th>@endforeach @isset($acciones)<th scope="col">Acción</th>@endisset</tr></thead>
            <tbody>@foreach($registros as $indice => $fila)<tr><td>{{ (isset($filas) && is_object($filas) && method_exists($filas, 'firstItem') ? $filas->firstItem() : 1) + $loop->index }}</td>@foreach($fila as $valor)
                <td @class(['eco-valor-numero' => is_numeric($valor)])>
                    @if(in_array($valor, ['Activo','Inactivo','Pendiente','Validado','Rechazado'], true))
                        <span class="eco-estado" data-activo="{{ (int) in_array($valor, ['Activo','Validado'], true) }}">{{ $valor }}</span>
                    @else
                        {{ $valor }}
                    @endif
                </td>
            @endforeach
                @isset($acciones)<td><a class="eco-text-link" href="{{ $acciones[$indice][0] }}">{{ $acciones[$indice][1] }}</a></td>@endisset
            </tr>@endforeach</tbody>
        </table>
    </div>
@endif
