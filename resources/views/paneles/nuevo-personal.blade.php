@extends('catalogo.layout')
@section('titulo', 'Crear cuenta de acopio')
@section('contenido')
<a class="eco-back" href="{{ route('panel.administrador', 'centros') }}">← Volver a centros de acopio</a>
<header class="eco-panel-header"><h1>Crear cuenta de acopio</h1><p>Asigna la cuenta a un centro activo.</p></header>
@if($errors->any())<div class="eco-validation" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@include('paneles.usuarios', ['rutaPersonal'=>'gestion.centros.personal.crear'])
@endsection
