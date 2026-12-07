@extends('catalogo.layout')
@section('titulo', 'Detalle del aviso')
@section('contenido')
@php
    $tipo = $aviso->data['tipo'] ?? '';
    [$categoria, $icono] = match (explode('.', $tipo, 2)[0]) {
        'entrega' => ['Entregas de reciclaje', 'caja'], 'ciudadano' => ['Ciudadanos', 'persona'],
        'centro' => ['Centros de acopio', 'sede'], 'canje' => ['Canjes', 'canje'],
        'beneficio' => ['Beneficios', 'regalo'], 'material' => ['Materiales', 'hoja'],
        'ecopuntos' => ['EcoPuntos', 'hoja'], 'taller' => ['Talleres', 'libro'],
        'campana' => ['Campañas', 'bandera'], 'seguridad', 'cuenta' => ['Seguridad de la cuenta', 'llave'],
        default => ['Aviso de EcoSuma', 'campana'],
    };
    $titulo = match ($tipo) {
        'ciudadano.registrado' => 'Nuevo ciudadano',
        'entrega.registrada' => 'Entrega registrada', 'entrega.validado' => 'Entrega aceptada', 'entrega.pendiente' => 'Entrega pendiente',
        'entrega.rechazado' => 'Entrega rechazada', 'canje.realizado' => 'Canje realizado',
        'material.creado' => 'Nuevo material', 'material.puntaje-pendiente' => 'EcoPuntos pendientes de asignar', 'centro.creado' => 'Nuevo centro de acopio',
        default => $categoria,
    };
    $destino = $aviso->data['destino'] ?? '';
@endphp
<article class="eco-card eco-aviso-detalle eco-notification-detail">
    <header>
        <span class="eco-notification-icon" data-tipo="{{ $tipo }}">@include('navegacion.icono')</span>
        <div>@if($categoria !== $titulo)<p class="eco-notification-category">{{ $categoria }}</p>@endif<h1>{{ $titulo }}</h1></div>
    </header>
    <dl class="eco-notification-meta">
        <div><dt>Fecha y hora</dt><dd><time datetime="{{ $aviso->created_at->toIso8601String() }}">{{ $aviso->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</time></dd></div>
        <div><dt>Estado</dt><dd><span class="eco-estado" data-activo="{{ (int) ($aviso->read_at !== null) }}">{{ $aviso->read_at ? 'Leída' : 'Sin leer' }}</span></dd></div>
    </dl>
    <p class="eco-notification-message">{{ $aviso->data['mensaje'] ?? '' }}</p>
    @if($operacion)
        <dl class="eco-notification-meta">
            @foreach($operacion as $nombre => $valor)<div><dt>{{ $nombre }}</dt><dd>{{ $valor }}</dd></div>@endforeach
        </dl>
    @endif
    <div class="eco-acciones">
        @if(is_string($destino) && preg_match('~^/[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*(?:\?[a-zA-Z0-9_=&-]+)?$~D', $destino))
            <a class="eco-button" href="{{ url($destino) }}">Ver operación</a>
        @endif
        <a class="eco-button-secondary" href="{{ route('notificaciones') }}">Volver a notificaciones</a>
    </div>
</article>
@endsection
