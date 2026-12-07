@extends('catalogo.layout')
@section('titulo', 'Canje '.$canje->folio_publico)
@section('contenido')
<a class="eco-back" href="{{ $regreso }}">← Volver a Canjes</a>
<header class="eco-card eco-ficha-cabecera"><span class="eco-stat-icon">@include('navegacion.icono',['icono'=>'canje'])</span><div><p>Detalle de canje</p><h1>{{ $canje->folio_publico }}</h1></div></header>
<article class="eco-card">
    <dl class="eco-centro-datos">
        <div><dt>Ciudadano</dt><dd>{{ $canje->ciudadano->name }} · {{ $canje->ciudadano->codigo_ciudadano }}</dd></div>
        <div><dt>Beneficio</dt><dd>{{ $canje->beneficio->nombre }}</dd></div>
        <div><dt>EcoPuntos utilizados</dt><dd>{{ $canje->puntos }}</dd></div>
        <div><dt>Origen</dt><dd>{{ $canje->centro?->nombre ?? ($canje->operador ? 'Administración' : 'Sin centro histórico') }}</dd></div>
        <div><dt>Operador</dt><dd>{{ $canje->operador?->name ?? 'Sin registrar' }}</dd></div>
        <div><dt>Fecha</dt><dd>{{ $canje->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</dd></div>
    </dl>
</article>
@endsection
