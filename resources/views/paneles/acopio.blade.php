@extends('paneles.layout')
@section('titulo', 'Panel de acopio')
@section('panel')
    <div class="eco-grid">
        <section class="eco-card"><h2>Mi centro</h2><p>Centro asignado · {{ $identidad->centroId }}</p></section>
        <section class="eco-card"><h2>Entregas de reciclaje</h2><p>Operaciones y registros de tu centro de acopio.</p></section>
    </div>
@endsection
