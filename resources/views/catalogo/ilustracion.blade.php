@php
    [$ancho, $alto] = match ($figura) {
        'movil' => [560, 360], 'reciclaje' => [640, 300], 'electronica' => [240, 135],
        'jardineria', 'reforestacion' => [160, 112], default => [400, 235],
    };
@endphp
<img width="{{ $ancho }}" height="{{ $alto }}" src="{{ asset('ilustraciones/'.$figura.'.svg') }}" class="{{ $clase ?? 'eco-ilustracion' }}" alt="{{ $descripcion ?? '' }}"
     @if(empty($prioritaria)) loading="lazy" @else fetchpriority="high" @endif decoding="async">
