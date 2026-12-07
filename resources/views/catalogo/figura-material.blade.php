@php
    $nombreFigura = mb_strtolower($material->nombre);
    $figura = match (true) {
        str_contains($nombreFigura, 'pet'), str_contains($nombreFigura, 'plást'), str_contains($nombreFigura, 'botella') => 'botella',
        str_contains($nombreFigura, 'papel'), str_contains($nombreFigura, 'cartón') => 'papel',
        str_contains($nombreFigura, 'vidrio') => 'vidrio',
        str_contains($nombreFigura, 'aluminio'), str_contains($nombreFigura, 'metal') => 'aluminio',
        default => 'material',
    };
@endphp
@if($material->imagen ?? null)
    <img class="eco-ilustracion eco-imagen-material" src="{{ $material instanceof \App\Models\Material ? route('materiales.imagen', $material) : $material->imagen }}" alt="" loading="lazy" decoding="async">
@else
    @include('catalogo.ilustracion',['figura'=>$figura])
@endif
