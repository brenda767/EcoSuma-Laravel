{{ $asunto }}

Hola, {{ $nombre }}.

@foreach($parrafos as $parrafo)
{{ $parrafo }}

@endforeach
@if($enlace)
{{ $accion }}
{!! $enlace !!}

@endif
EcoSuma · Cada acción suma
