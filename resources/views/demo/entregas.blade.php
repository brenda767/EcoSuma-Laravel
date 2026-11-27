@if($filas === [])
    <p class="eco-notice">No hay entregas para mostrar.</p>
@else
    <div class="eco-tabla" tabindex="0" role="region" aria-label="Entregas de reciclaje">
        <table>
            <thead><tr><th scope="col">Entrega</th><th scope="col">Centro</th><th scope="col">Peso</th><th scope="col">Estado</th><th scope="col">Fecha</th>@if($acciones)<th scope="col">Acciones</th>@endif</tr></thead>
            <tbody>
                @foreach($filas as $fila)
                    <tr>
                        <th scope="row">{{ $fila['material'] }} <small>#{{ $fila['id'] }}</small></th>
                        <td>{{ $fila['centro'] }}</td>
                        <td>{{ $fila['kilos'] }} kg</td>
                        <td><span class="eco-estado" data-estado="{{ $fila['estado'] }}">{{ $fila['estado'] }}</span></td>
                        <td><time datetime="{{ $fila['fecha'] }}">{{ $fila['fecha'] }}</time></td>
                        @if($acciones)
                            <td>
                                @if($fila['estado'] === 'Pendiente')
                                    <form class="eco-entrega-acciones" method="post" action="{{ route('demo.reciclajes.resolver', $fila['id']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" name="estado" value="Validado" aria-label="Validar entrega {{ $fila['id'] }}">Validar</button>
                                        <button type="submit" name="estado" value="Rechazado" aria-label="Rechazar entrega {{ $fila['id'] }}">Rechazar</button>
                                    </form>
                                @else
                                    —
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
