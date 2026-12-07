@isset($centrosPorMaterial)
    @php($receptores = $centrosPorMaterial[$material->id] ?? [])
    <div class="eco-material-receptores">
        <strong>Centros que lo reciben</strong>
        @if($receptores)
            <ul>
                @foreach(array_slice($receptores, 0, 3) as $receptor)
                    <li><a href="{{ route('centros.show', $receptor['id']) }}">@include('navegacion.icono',['icono'=>'mapa']){{ $receptor['nombre'] }}</a></li>
                @endforeach
            </ul>
            @if(count($receptores) > 3)
                <details><summary>Ver todos los centros</summary>
                    <ul>@foreach(array_slice($receptores, 3) as $receptor)
                        <li><a href="{{ route('centros.show', $receptor['id']) }}">@include('navegacion.icono',['icono'=>'mapa']){{ $receptor['nombre'] }}</a></li>
                    @endforeach</ul>
                </details>
            @endif
        @else
            <p>Actualmente no hay centros que reciban este material</p>
        @endif
    </div>
@endisset
