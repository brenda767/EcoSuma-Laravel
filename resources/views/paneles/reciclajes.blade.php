@if($filas->isEmpty())
    <p class="eco-notice">No hay entregas para los filtros seleccionados.</p>
@elseif($acopio && !$modo)
    <section class="eco-pendientes" aria-labelledby="eco-pendientes-titulo">
        <h2 id="eco-pendientes-titulo">Entregas pendientes</h2>
        <div class="eco-pendientes-lista">
            @foreach($filas as $entrega)
                <article class="eco-card eco-pendiente">
                    @php($estimados = $entrega->unidad === 'pieza' ? $entrega->piezas * $entrega->tasa_por_pieza : intdiv($entrega->gramos * $entrega->tasa_por_kg, 1000))
                    <header><h3>{{ $entrega->ciudadano->name }}</h3><p>{{ $entrega->ciudadano->codigo_ciudadano }}</p></header>
                    <dl class="eco-centro-datos">
                        <div><dt>Material</dt><dd>{{ $entrega->material->nombre }}</dd></div>
                        <div><dt>Cantidad</dt><dd>{{ $entrega->cantidad() }} {{ $entrega->unidad }}</dd></div>
                        <div><dt>Fecha</dt><dd><time datetime="{{ $entrega->created_at->toIso8601String() }}">{{ $entrega->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</time></dd></div>
                        <div><dt>EcoPuntos estimados</dt><dd>{{ $estimados }}</dd></div>
                    </dl>
                    <details class="eco-revisar-entrega">
                        <summary class="eco-button-secondary">Revisar entrega</summary>
                        <p>Se acreditarán <strong>{{ $estimados }} EcoPuntos</strong> al confirmar la aceptación.</p>
                        <form class="eco-entrega-acciones" method="post" action="{{ route('panel.resolver', $entrega) }}">
                            @csrf
                            @method('PATCH')
                            <button class="eco-button eco-aceptar-entrega" name="estado" value="Validado">@include('navegacion.icono', ['icono' => 'confirmar']) Aceptar entrega</button>
                            <button class="eco-button-secondary" type="button" data-cerrar-revision>Cancelar</button>
                        </form>
                        <details class="eco-rechazar-entrega"><summary>Rechazar entrega</summary>
                            <form class="eco-entrega-acciones" method="post" action="{{ route('panel.resolver', $entrega) }}">
                                @csrf
                                @method('PATCH')
                                <p>Confirma el rechazo. Esta entrega no acreditará EcoPuntos.</p>
                                <label>Motivo del rechazo<textarea name="motivo" maxlength="300" rows="2" required></textarea></label>
                                <button class="eco-button eco-boton-rechazo" name="estado" value="Rechazado">× Confirmar rechazo</button>
                                <button class="eco-button-secondary" type="button" data-cerrar-revision>Cancelar</button>
                            </form>
                        </details>
                    </details>
                </article>
            @endforeach
        </div>
    </section>
@else
    <div class="eco-tabla" tabindex="0" role="region" aria-label="Entregas de reciclaje">
        <table>
            <thead><tr><th scope="col">Entrega</th><th scope="col">Centro</th><th scope="col">Ciudadano</th><th scope="col">Cantidad</th><th scope="col">EcoPuntos</th><th scope="col">Estado</th><th scope="col">Fecha</th></tr></thead>
            <tbody>
                @foreach($filas as $entrega)
                    <tr>
                        <th scope="row">{{ $entrega->material->nombre }} <small>#{{ $entrega->id }}</small></th>
                        <td>{{ $entrega->centro->codigo_publico }} · {{ $entrega->centro->nombre }}</td><td>{{ $entrega->ciudadano->name }} · {{ $entrega->ciudadano->codigo_ciudadano }}</td>
                        <td>{{ $entrega->cantidad() }} {{ $entrega->unidad === 'kg' ? 'kg' : ($entrega->piezas === 1 ? 'pieza' : 'piezas') }}</td>
                        <td>{{ $entrega->puntos }}</td>
                        <td><span class="eco-estado" data-estado="{{ $entrega->estado }}">{{ $entrega->estado }}</span>@if($entrega->motivo_rechazo)<p>{{ $entrega->motivo_rechazo }}</p>@endif</td>
                        <td>{{ $entrega->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
