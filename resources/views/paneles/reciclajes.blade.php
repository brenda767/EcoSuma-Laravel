@php($gestiona = $actor->rol->value === 'ACOPIO' && $seccion === 'reciclajes')
@if($gestiona)
    <section class="eco-card eco-demo-form">
        <h2>Registrar entrega</h2>
        <form class="eco-form" method="post" action="{{ route('panel.entrega') }}">
            @csrf
            <input type="hidden" name="solicitud" value="{{ Illuminate\Support\Str::uuid() }}">
            <label>Correo del ciudadano<input name="correo" type="email" value="{{ is_string(old('correo')) ? old('correo') : '' }}" maxlength="254" required></label>
            <label>Material<select name="material" required><option value="">Selecciona</option>
                @foreach($materiales as $material)<option value="{{ $material->id }}" @selected(old('material') == $material->id)>{{ $material->nombre }}</option>@endforeach
            </select></label>
            <label>Peso (kg)<input type="number" name="kilos" min=".001" max="1000" step=".001" value="{{ is_scalar(old('kilos')) ? old('kilos') : '' }}" required></label>
            <button class="eco-button" type="submit">Registrar</button>
        </form>
    </section>
@endif
@if($filas->isEmpty())
    <p class="eco-notice">No hay entregas para mostrar.</p>
@else
    <div class="eco-tabla" tabindex="0" role="region" aria-label="Entregas de reciclaje">
        <table>
            <thead><tr><th scope="col">Entrega</th><th scope="col">Centro</th>@if($actor->rol->value !== 'CIUDADANO')<th scope="col">Ciudadano</th>@endif<th scope="col">Peso</th><th scope="col">EcoPuntos</th><th scope="col">Estado</th><th scope="col">Fecha</th>@if($gestiona)<th scope="col">Acciones</th>@endif</tr></thead>
            <tbody>
                @foreach($filas as $entrega)
                    <tr>
                        <th scope="row">{{ $entrega->material->nombre }} <small>#{{ $entrega->id }}</small></th>
                        <td>{{ $entrega->centro->nombre }}</td>
                        @if($actor->rol->value !== 'CIUDADANO')<td>{{ $entrega->ciudadano->name }}</td>@endif
                        <td>{{ $entrega->gramos / 1000 }} kg</td><td>{{ $entrega->puntos }}</td>
                        <td><span class="eco-estado" data-estado="{{ $entrega->estado }}">{{ $entrega->estado }}</span></td>
                        <td>{{ $entrega->created_at->toDateString() }}</td>
                        @if($gestiona)
                            <td>
                                @if($entrega->estado === 'Pendiente')
                                    <form class="eco-entrega-acciones" method="post" action="{{ route('panel.resolver', $entrega->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button name="estado" value="Validado" aria-label="Validar entrega {{ $entrega->id }}">Validar</button>
                                        <button name="estado" value="Rechazado" aria-label="Rechazar entrega {{ $entrega->id }}">Rechazar</button>
                                    </form>
                                @else — @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
