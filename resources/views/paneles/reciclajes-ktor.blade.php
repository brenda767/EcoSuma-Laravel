@php
    $pendientes = $acopio && !$modo ? collect($filas)->where('estado', 'PENDIENTE') : collect();
    $registro = $pendientes->isNotEmpty() ? collect($filas)->where('estado', '!=', 'PENDIENTE') : collect($filas);
    $estados = ['PENDIENTE' => 'Pendiente', 'VALIDADO' => 'Validado', 'RECHAZADO' => 'Rechazado'];
@endphp
@if($pendientes->isNotEmpty())
    <section class="eco-pendientes" aria-labelledby="eco-pendientes-titulo">
        <h2 id="eco-pendientes-titulo">Entregas pendientes</h2>
        <div class="eco-pendientes-lista">
            @foreach($pendientes as $entrega)
                <article class="eco-card eco-pendiente">
                    <header><h3>{{ $referencias['personas'][$entrega->idCiudadano] ?? 'Nombre no disponible' }}</h3></header>
                    <dl class="eco-centro-datos">
                        <div><dt>Material</dt><dd>{{ $referencias['materiales'][$entrega->idMaterial] ?? 'Material no disponible' }}</dd></div>
                        <div><dt>Cantidad</dt><dd>{{ $entrega->cantidad }} {{ $entrega->unidadMedidaRegistro ?? '' }}</dd></div>
                        <div><dt>Fecha</dt><dd><time datetime="{{ $entrega->fechaRegistro }}">{{ \App\Services\Ktor\PresentacionPanel::fecha($entrega->fechaRegistro) ?? '—' }}</time></dd></div>
                        @isset($entrega->puntosPorUnidadRegistro)
                            <div><dt>EcoPuntos por unidad registrados</dt><dd>{{ $entrega->puntosPorUnidadRegistro }}</dd></div>
                        @endisset
                    </dl>
                    <details class="eco-revisar-entrega">
                        <summary class="eco-button-secondary">Revisar entrega</summary>
                        <form class="eco-entrega-acciones" method="post" action="{{ route('ktor.entregas.resolver', [$entrega->id, 'confirmar']) }}">
                            @csrf @method('PUT')
                            <button class="eco-button eco-aceptar-entrega">@include('navegacion.icono', ['icono' => 'confirmar']) Aceptar entrega</button>
                            <button class="eco-button-secondary" type="button" data-cerrar-revision>Cancelar</button>
                        </form>
                        <details class="eco-rechazar-entrega"><summary>Rechazar entrega</summary>
                            <form class="eco-entrega-acciones" method="post" action="{{ route('ktor.entregas.resolver', [$entrega->id, 'rechazar']) }}">
                                @csrf @method('PUT')
                                <p>Confirma el rechazo. Esta entrega no acreditará EcoPuntos.</p>
                                <label>Motivo del rechazo<textarea name="motivo" maxlength="300" rows="2" required></textarea></label>
                                <button class="eco-button eco-boton-rechazo">Confirmar rechazo</button>
                                <button class="eco-button-secondary" type="button" data-cerrar-revision>Cancelar</button>
                            </form>
                        </details>
                    </details>
                </article>
            @endforeach
        </div>
    </section>
@endif
@if($registro->isNotEmpty())
    <div class="eco-tabla" tabindex="0" role="region" aria-label="Entregas de reciclaje">
        <table>
            <thead><tr><th scope="col">Entrega</th><th scope="col">Centro</th><th scope="col">Ciudadano</th><th scope="col">Cantidad</th><th scope="col">EcoPuntos</th><th scope="col">Estado</th><th scope="col">Fecha</th></tr></thead>
            <tbody>
                @foreach($registro as $entrega)
                    <tr>
                        <th scope="row">{{ $referencias['materiales'][$entrega->idMaterial] ?? 'Material no disponible' }} <small>#{{ $entrega->id }}</small></th>
                        <td>{{ $referencias['centros'][$entrega->idCentro] ?? 'Centro no disponible' }}</td>
                        <td>{{ $referencias['personas'][$entrega->idCiudadano] ?? 'Nombre no disponible' }}</td>
                        <td>{{ $entrega->cantidad }} {{ $entrega->unidadMedidaRegistro ?? '' }}</td>
                        <td>{{ $entrega->puntosObtenidos }}</td>
                        <td><span class="eco-estado" data-estado="{{ $estados[$entrega->estado] ?? '' }}">{{ $estados[$entrega->estado] ?? $entrega->estado }}</span>
                            @if(!empty($entrega->motivoRechazo))<p>{{ $entrega->motivoRechazo }}</p>@endif</td>
                        <td><time datetime="{{ $entrega->fechaRegistro }}">{{ \App\Services\Ktor\PresentacionPanel::fecha($entrega->fechaRegistro) ?? '—' }}</time></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@elseif($pendientes->isEmpty() && !$error)
    <p class="eco-notice">No hay entregas para los filtros seleccionados.</p>
@endif
