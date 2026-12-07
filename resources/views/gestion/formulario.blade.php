@extends('catalogo.layout')
@section('titulo', $titulo)
@section('contenido')
    @php
        $moduloFormulario = $nombreModulo ?? null;
        [$modulo, $nombreModulo] = match (true) {
            request()->routeIs('gestion.centros.*', 'gestion.mi-centro') => ['centros', 'centros de acopio'],
            request()->routeIs('gestion.materiales.*') => ['materiales', 'materiales y EcoPuntos'],
            request()->route('tipo') === 'talleres' => ['talleres', 'talleres'],
            request()->route('tipo') === 'campanas' => ['campanas', 'campañas'],
            request()->route('tipo') === 'beneficios' => ['beneficios', 'beneficios'],
            default => ['reciclajes', 'entregas'],
        };
        $esCiudadanos = request()->routeIs('gestion.ciudadanos.*');
        $nombreModulo = $moduloFormulario ?? ($esCiudadanos ? 'Ciudadanos' : $nombreModulo);
        $regreso = $cancelar ?? ($esCiudadanos ? route('ciudadanos.index') : route('panel.'.strtolower(auth()->user()->rol->value), $modulo));
    @endphp
    <a class="eco-back" href="{{ $regreso }}">← Volver a {{ $nombreModulo }}</a>
    <header class="eco-panel-header"><h1>{{ $titulo }}</h1>@isset($descripcion)<p>{{ $descripcion }}</p>@endisset</header>
    @if(session('mensaje'))<p class="eco-notice" role="status">{{ session('mensaje') }}</p>@endif
    @if($errors->any())<ul class="eco-notice eco-validation" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form class="eco-card eco-gestion" method="post" action="{{ $accion }}" enctype="multipart/form-data" data-eco-loading>
        @csrf
        @if(isset($metodo) && $metodo !== 'POST') @method($metodo) @endif
        @foreach($ocultos ?? [] as $nombre => $valor)<input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">@endforeach
        @foreach($grupos ?? ['Información'=>array_keys($campos)] as $grupo=>$claves)
            <fieldset><legend>{{ $grupo }}</legend>
                <div class="eco-formulario-grid">@include('gestion.campos',['campos'=>array_intersect_key(isset($puntosMapa) ? \Illuminate\Support\Arr::except($campos, ['latitud', 'longitud']) : $campos, array_flip($claves))])</div>
            </fieldset>
        @endforeach
        @isset($puntosMapa) @include('gestion.mapa-centro') @endisset
        <div class="eco-acciones"><button class="eco-button">{{ $textoGuardar ?? 'Guardar cambios' }}</button><a class="eco-button-secondary" href="{{ $regreso }}">Cancelar</a></div>
    </form>
    @isset($opcionesBeneficio) @include('paneles.beneficio-estado-ktor') @endisset
    @isset($centrosCampana) @include('gestion.centros-campana-ktor') @endisset
    @isset($encargados)
        @include('gestion.encargados-centro', ['centro' => $registro])
    @endisset
@endsection
