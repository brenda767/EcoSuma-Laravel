 @if($material->puntosPendientes ?? false)
    EcoPuntos pendientes de asignación
@else
@if($material->unidad === 'pieza')
    {{ $material->puntosPorPieza === null ? 'No configurada' : $material->puntosPorPieza.' por pieza' }}
@elseif($material->unidad === 'kg')
    {{ $material->puntosPorKg }} por kg
@else
    {{ $material->puntosPorKg }}
@endif

@endif
