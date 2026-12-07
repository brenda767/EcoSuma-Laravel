<div class="eco-programas-grid">
    @forelse($programas as $programa)
        @php
            $taller = $tipo === 'talleres';
            $prueba = in_array($programa->id, $programasSinteticos[$tipo] ?? [], true)
                || str_starts_with($programa->imagen ?? '', 'sinteticos/')
                || str_ends_with(mb_strtolower($programa->getRawOriginal('nombre') ?? ''), ' · demostración');
            $tema = \Illuminate\Support\Str::ascii(mb_strtolower($programa->nombre));
            $figura = match (true) {
                $taller => str_contains($tema, 'compost') ? 'vegetal' : 'taller',
                str_contains($tema, 'electron') => 'electronica',
                str_contains($tema, 'reforest') => 'reforestacion',
                str_contains($tema, 'papel') || str_contains($tema, 'carton') => 'papel',
                str_contains($tema, 'plastic') => 'botella',
                str_contains($tema, 'envase') || str_contains($tema, 'vidrio') => 'vidrio',
                default => 'campana',
            };
            $fecha = fn ($valor) => $valor ? \Illuminate\Support\Carbon::parse($valor)->locale('es')->isoFormat('D [de] MMMM [de] YYYY') : 'Por confirmar';
        @endphp
        <article class="eco-card eco-programa">
            <div class="eco-programa-media">
                @if($programa->imagen && !$prueba)
                    <img loading="lazy" decoding="async" src="{{ route('programas.imagen', [$tipo, $programa->id]) }}" alt="" width="640" height="360">
                @else
                    @include('catalogo.ilustracion',['figura'=>$figura])
                @endif
            </div>
            <div class="eco-programa-cuerpo">
                <div class="eco-programa-estado"><span class="eco-estado">{{ $programa->estado }}</span>@if($prueba)<span class="eco-estado">Actividad de prueba</span>@endif</div>
                <h3>{{ $programa->nombre }}</h3>
                <p>{{ $programa->descripcion }}</p>
                @if($taller)
                    <p class="eco-programa-fecha">{{ $fecha($programa->fecha) }} · {{ $programa->horario }}</p>
                    <p>{{ $programa->ubicacion }} · Cupo {{ $programa->cupo }}</p>
                    @if(!$prueba && filter_var($programa->formulario, FILTER_VALIDATE_URL) && in_array(parse_url($programa->formulario, PHP_URL_SCHEME), ['https', 'http'], true))
                        <a class="eco-button-secondary" href="{{ $programa->formulario }}" rel="noopener noreferrer">Formulario de inscripción</a>
                    @endif
                @else
                    <p class="eco-programa-fecha">{{ $fecha($programa->desde) }} al {{ $fecha($programa->hasta) }}</p>
                    <details class="eco-programa-detalles">
                        <summary>Consultar detalles</summary>
                        <dl><dt>Materiales</dt><dd>{{ $programa->materiales->pluck('nombre')->implode(', ') ?: 'Sin materiales indicados' }}</dd>
                            <dt>Centros participantes</dt><dd>{{ $programa->centros->pluck('nombre')->implode(', ') ?: 'Sin centros indicados' }}</dd></dl>
                    </details>
                @endif
            </div>
        </article>
    @empty
        <div class="eco-card eco-vacio">@include('catalogo.ilustracion',['figura'=>$tipo === 'talleres' ? 'taller' : 'campana'])
            <p>{{ $tipo === 'talleres' ? 'No hay talleres publicados.' : 'No hay campañas vigentes.' }}</p>
        </div>
    @endforelse
</div>
