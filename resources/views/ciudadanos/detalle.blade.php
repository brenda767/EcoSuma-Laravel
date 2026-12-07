@extends('catalogo.layout')
@section('titulo', 'Ficha de ciudadano')
@section('contenido')
<a class="eco-back" href="{{ route('ciudadanos.index') }}">← Volver a Ciudadanos</a>
<header class="eco-card eco-ficha-cabecera">
    <span class="eco-stat-icon">@include('navegacion.icono',['icono'=>'persona'])</span>
    <div><p>{{ $cuenta->codigo_ciudadano }}</p><h1>{{ $cuenta->name }}</h1>
        <p><span class="eco-estado" data-activo="{{ (int) $cuenta->activo }}">{{ $cuenta->activo ? 'Activo' : 'Inactivo' }}</span>
        @if($cuenta->created_at) · Registro <time datetime="{{ $cuenta->created_at->toDateString() }}">{{ $cuenta->created_at->format('d/m/Y') }}</time>@endif</p></div>
</header>
<div class="eco-ficha-grid">
    <section class="eco-card"><h2>Información general</h2><dl><dt>Colonia</dt><dd>{{ $cuenta->colonia ?: 'Sin registrar' }}</dd></dl></section>
    @if($admin)
        <section class="eco-card"><h2>Contacto</h2><dl><dt>Correo electrónico</dt><dd>{{ $cuenta->email }}</dd></dl></section>
        <section class="eco-card eco-ficha-saldo"><h2>EcoPuntos disponibles</h2><strong>{{ number_format($saldo) }}</strong></section>
    @endif
</div>
@if($admin)
    <div class="eco-ficha-grid eco-ficha-actividad">
        <section class="eco-card">
            <h2>Entregas recientes</h2>
            <ul>@forelse($entregas as $entrega)
                <li><strong>{{ $entrega->material?->nombre ?? 'Material' }}</strong>
                    <span>{{ $entrega->cantidad() }} {{ $entrega->unidad }} · {{ $entrega->estado }}</span>
                    <time datetime="{{ $entrega->created_at->toISOString() }}">{{ $entrega->created_at->format('d/m/Y') }}</time></li>
            @empty <li>Sin entregas registradas.</li> @endforelse</ul>
        </section>
        <section class="eco-card">
            <h2>Canjes recientes</h2>
            <ul>@forelse($canjes as $canje)
                <li><a class="eco-text-link" href="{{ route('panel.canje.detalle', $canje) }}">{{ $canje->folio_publico }}</a>
                    <span>{{ $canje->beneficio?->nombre }} · {{ $canje->puntos }} EcoPuntos</span>
                    <time datetime="{{ $canje->created_at->toISOString() }}">{{ $canje->created_at->format('d/m/Y') }}</time></li>
            @empty <li>Sin canjes registrados.</li> @endforelse</ul>
        </section>
    </div>
@endif
@if($historial)
    <h2>Historial de EcoPuntos</h2>
    <div class="eco-tabla" role="region" aria-label="Historial de EcoPuntos" tabindex="0">
        <table>
            <thead><tr><th scope="col">N.º</th><th scope="col">Fecha</th><th scope="col">Concepto</th><th scope="col">EcoPuntos</th></tr></thead>
            <tbody>
                @forelse($historial as $movimiento)
                    <tr><td>{{ $historial->firstItem() + $loop->index }}</td><td>{{ $movimiento->created_at?->format('d/m/Y H:i') }}</td>
                        <td>
                            @if($movimiento->canje)
                                <a href="{{ route('panel.canje.detalle', $movimiento->canje) }}">{{ $movimiento->canje->folio_publico }}</a>
                            @else
                                {{ $movimiento->reciclaje_id ? 'Reciclaje' : 'Movimiento' }}
                            @endif
                        </td><td><span class="eco-movimiento-puntos" data-positivo="{{ (int) ($movimiento->puntos > 0) }}">{{ $movimiento->puntos > 0 ? '+' : '' }}{{ $movimiento->puntos }}</span></td></tr>
                @empty
                    <tr><td colspan="4">Sin movimientos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $historial->links('paneles.paginacion', ['ocultarTamano' => true]) }}
@endif
@endsection
