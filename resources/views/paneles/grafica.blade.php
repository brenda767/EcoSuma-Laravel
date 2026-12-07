<section class="eco-card eco-chart" data-eco-chart data-formato="{{ $tipoGrafica ?? 'horizontal' }}" aria-label="{{ $tituloGrafica }}">
    <h2>{{ $tituloGrafica }}</h2>
    @php
        $formato = $tipoGrafica ?? 'horizontal';
        $grupos = $seriesUnidades ?? [];
        $totalGrafica = array_sum($serie);
        $paleta = ['#297A54','#AC781C','#A82020','#345E8B','#79539E','#A75543'];
        $coloresEstado = ['Pendiente'=>'#F3CD71','Validado'=>'#297A54','Rechazado'=>'#A82020'];
        $tramos = [];
        $cursor = 0;
        if ($formato === 'pastel' && $totalGrafica > 0) {
            foreach ($serie as $estado => $cantidad) {
                $fin = $cursor + $cantidad * 100 / $totalGrafica;
                $tramos[] = ($coloresEstado[$estado] ?? $paleta[count($tramos) % count($paleta)]).' '.$cursor.'% '.$fin.'%';
                $cursor = $fin;
            }
        }
    @endphp
    @if($totalGrafica === 0 && collect($grupos)->sum(fn ($valores) => array_sum($valores)) === 0)
        <div class="eco-grafica-vacia">@include('navegacion.icono',['icono'=>'tabla'])<p>Sin actividad en el período consultado.</p></div>
    @else
        @if($formato === 'pastel')
            <button type="button" class="eco-button-secondary" data-alternar-pastel aria-pressed="false">Ver barras</button>
            <div class="eco-pastel" role="img" aria-label="{{ $tituloGrafica }}" style="--tramos:{{ implode(',', $tramos) }}"></div>
        @endif
        @if($formato === 'linea')
            @php
                $coordenadas = \App\Services\SerieReporteEcoSuma::puntosDeLinea($serie);
                [$inicioX, $inicioY] = $coordenadas[0];
                [$finalX] = $coordenadas[array_key_last($coordenadas)];
                $curva = "M $inicioX $inicioY";
                foreach (array_slice($coordenadas, 1) as $i => [$x, $y]) {
                    [$previoX, $previoY] = $coordenadas[$i];
                    $medio = ($previoX + $x) / 2;
                    $curva .= " C $medio $previoY $medio $y $x $y";
                }
                $unidadLinea = $unidadTendencia ?? (str_contains($tituloGrafica, 'EcoPuntos') ? 'EcoPuntos' : 'registros');
            @endphp
            <svg class="eco-chart-tendencia eco-grafica-lineal" viewBox="-32 0 402 127" role="group" aria-label="{{ $tituloGrafica }} · {{ $unidadLinea }}">
                @foreach([0, 0.5, 1] as $proporcion)
                    @php
                        $guia = 106 - 94 * $proporcion;
                    @endphp
                    <path class="eco-chart-guide" d="M12 {{ $guia }}H348"/>
                    <text x="5" y="{{ $guia + 3 }}" text-anchor="end" aria-hidden="true">{{ rtrim(rtrim(number_format(max(1, max($serie)) * $proporcion, 2, '.', ','), '0'), '.') }}</text>
                @endforeach
                <path class="eco-chart-area" d="{{ $curva }} L {{ $finalX }} 106 H {{ $inicioX }} Z"/>
                <path class="eco-chart-curve" d="{{ $curva }}"/>
                @foreach($coordenadas as $indice => [$x,$y])
                    @php
                        $mes = array_keys($serie)[$indice];
                        $valor = $serie[$mes];
                        $leyenda = $mes.' · '.$valor.' '.$unidadLinea;
                    @endphp
                    <g tabindex="0" role="button" aria-pressed="false" aria-label="{{ $leyenda }}" data-chart-label="{{ $mes }}"
                        data-chart-value="{{ $valor }}" data-chart-unit="{{ $unidadLinea }}">
                        <title>{{ $leyenda }}</title><circle class="eco-punto-interactivo" cx="{{ $x }}" cy="{{ $y }}" r="9"/><circle cx="{{ $x }}" cy="{{ $y }}" r="3.4"/>
                    </g>
                    @if(count($serie) <= 6 || $indice % 2 === 0 || ($loop->last && $indice > 0))
                        <text x="{{ $x }}" y="123" text-anchor="middle" aria-hidden="true">{{ str_contains($mes, '/') ? str($mes)->before('/') : str($mes)->before(' ') }}</text>
                    @endif
                @endforeach
            </svg>
        @elseif($formato === 'agrupada' && count($grupos) === 2)
            @php($escala = max(1, max($grupos['Otorgados']), max($grupos['Utilizados'])))
            <p class="eco-leyenda-agrupada"><span>Otorgados</span><span>Utilizados</span></p>
            <ol class="eco-barras-agrupadas">
                @foreach($grupos['Otorgados'] as $mes=>$cantidad)
                    <li><div>
                        @foreach(['Otorgados'=>$cantidad,'Utilizados'=>$grupos['Utilizados'][$mes]] as $nombre=>$valor)
                            <button type="button" data-chart-label="{{ $mes }} · {{ $nombre }}" data-chart-value="{{ $valor }}" aria-pressed="false"
                                style="--proporcion:{{ 100 * $valor / $escala }}%;--barra:{{ $loop->first ? '#297a54' : '#527cb3' }}"
                                title="{{ $mes }} · {{ $nombre }} · {{ $valor }} EcoPuntos"><span>{{ $valor }}</span></button>
                        @endforeach
                    </div><small>{{ $mes }}</small></li>
                @endforeach
            </ol>
        @else
        @foreach($grupos ?: ['' => $serie] as $unidad => $valores)
            @if($unidad)<h3>{{ $unidad }}</h3>@endif
            <ol class="{{ in_array($formato,['vertical','agrupada'],true) ? 'eco-barras-verticales' : 'eco-chart-bars' }}" @if(count($valores) > 6) data-eco-chart-ranked @endif>
                @foreach($valores as $etiqueta => $valor)
                    @php($peso = max($valores) > 0 ? 100 * $valor / max($valores) : 0)
                    <li><button type="button" data-chart-label="{{ $etiqueta }}" data-chart-value="{{ $valor }}"
                        title="{{ $etiqueta }} · {{ $valor }} {{ $unidad }}" aria-pressed="false"
                        style="--proporcion:{{ $peso }}%;--barra:{{ $formato === 'agrupada' ? $paleta[$loop->index % count($paleta)] : '#297A54' }}">
                        <span>{{ $etiqueta }}</span>
                        @if($formato === 'pastel')<strong><i style="--barra:{{ $coloresEstado[$etiqueta] ?? $paleta[$loop->index % count($paleta)] }}"></i><span data-porcentaje>{{ number_format(100 * $valor / $totalGrafica,1) }} % · </span>{{ $valor }}</strong>
                            <span class="eco-chart-track eco-pastel-barra" aria-hidden="true"><span style="width:{{ $peso }}%;background:{{ $coloresEstado[$etiqueta] ?? $paleta[$loop->index % count($paleta)] }}"></span></span>
                        @else<strong>{{ number_format($valor,is_float($valor) ? 2 : 0) }}</strong>
                            <span class="eco-chart-track" aria-hidden="true"><span style="width:{{ $peso }}%"></span></span>
                        @endif
                    </button></li>
                @endforeach
            </ol>
            @if(count($valores) > 6)<button class="eco-button-secondary" type="button" data-eco-chart-expand aria-expanded="false">Ver {{ count($valores) }} categorías</button>@endif
        @endforeach
        @endif
        <output class="eco-chart-output" aria-live="polite"></output>
    @endif
</section>
