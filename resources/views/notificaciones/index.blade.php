@extends('catalogo.layout')
@section('titulo', 'Notificaciones')
@section('contenido')
<section>
    <header class="eco-panel-header"><h1>Notificaciones</h1></header>
    @if(isset($sinContrato))
        <div class="eco-card eco-respuesta" role="status">@include('navegacion.icono', ['icono' => 'campana'])<p>{{ $sinContrato }}</p></div>
    @else
    <div class="eco-card eco-aviso-filtros">
    <nav class="eco-aviso-categorias" aria-label="Categorías de notificaciones">
        @foreach([''=>'Todas','pendientes'=>'Sin leer']+$categorias as $clave=>$nombre)
            <a class="eco-button-secondary" href="{{ route('notificaciones',$clave ? ['categoria'=>$clave] : []) }}" @if($categoria===$clave) aria-current="page" @endif>{{ $nombre }}</a>
        @endforeach
    </nav>
    </div>
    <div class="eco-avisos-lista">
    @forelse($avisos as $aviso)
        <article class="eco-aviso-item" @unless($aviso->read_at) data-nuevo @endunless>
            @php($icono = ['entrega'=>'caja','ciudadano'=>'persona','centro'=>'sede','beneficio'=>'regalo','material'=>'hoja','ecopuntos'=>'hoja','canje'=>'canje','campana'=>'bandera','taller'=>'libro'][strtok($aviso->data['tipo'], '.')] ?? 'campana')
            @include('navegacion.icono')
            <div><strong>{{ $etiquetas[explode('.',$aviso->data['tipo'],2)[0]] ?? 'Aviso' }}</strong>
                <p>{{ strtr($aviso->data['mensaje'], ['Entrega Validado.'=>'Entrega validada.', 'Entrega Rechazado.'=>'Entrega rechazada.']) }}</p>
                <time datetime="{{ $aviso->created_at->toIso8601String() }}">{{ $aviso->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i') }} · {{ $aviso->read_at ? 'Leída' : 'Sin leer' }}</time>
            </div>
            <form method="post" action="{{ route('notificaciones.leer', $aviso) }}">
                @csrf
                <button class="eco-button-secondary">Abrir aviso</button>
            </form>
        </article>
    @empty
        <div class="eco-card eco-respuesta">
            @include('perfil.personaje',['preferencias'=>auth()->user()->ecopersonaje ?? [],'vistaPrevia'=>false,'animo'=>'saludo'])
            <p>{{ request('categoria') ? 'No hay avisos en esta categoría.' : 'Estás al día. No tienes avisos nuevos.' }}</p>
        </div>
    @endforelse
    </div>
    {{ $avisos->links('paneles.paginacion') }}
    @endif
</section>
@endsection
