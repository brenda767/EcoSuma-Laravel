@extends('catalogo.layout')
@section('titulo', 'Ciudadanos')
@section('contenido')
<header class="eco-panel-header eco-module-heading"><div><h1>Ciudadanos</h1><p>Consulta las cuentas y el estado de participación.</p></div>
    @unless($admin)<a class="eco-button" href="{{ route('gestion.ciudadanos.nuevo') }}">@include('navegacion.icono',['icono'=>'persona']) Registrar ciudadano</a>@endunless
</header>
@if(session('mensaje'))<p class="eco-notice" role="status">{{ session('mensaje') }}</p>@endif
<dl class="eco-directorio-stats">
    @foreach([['persona','Registrados',$total],['confirmar','Activos',$activos],['llave','Inactivos',$total-$activos]] as [$icono,$etiqueta,$cantidad])
        <div class="eco-card"><span class="eco-stat-icon">@include('navegacion.icono')</span><div><dt>{{ $etiqueta }}</dt><dd>{{ $cantidad }}</dd></div></div>
    @endforeach
</dl>
@if($admin)
    <nav class="eco-directorio-tabs" aria-label="Vista del directorio">
        <a class="eco-button-secondary" href="{{ route('ciudadanos.index') }}" @unless($personas) aria-current="page" @endunless>Ciudadanos</a>
        <a class="eco-button-secondary" href="{{ route('ciudadanos.index', ['directorio'=>'personas']) }}" @if($personas) aria-current="page" @endif>Directorio de personas</a>
    </nav>
@endif
<div class="eco-directorio-tools">
    <form method="get" class="eco-card eco-directorio-filter">
        <div class="eco-directorio-search">
            <label for="eco-directorio-q">Nombre o identificador ECO</label>
            <span class="eco-search-wrap">@include('navegacion.icono',['icono'=>'buscar'])
                <input id="eco-directorio-q" type="search" name="q" maxlength="100" value="{{ $texto }}" placeholder="Buscar ciudadano" role="combobox" aria-describedby="eco-directorio-ayuda" aria-autocomplete="list" aria-expanded="false" aria-controls="eco-ciudadanos-sugeridos" autocomplete="off" data-directorio-url="{{ route('ciudadanos.index', $personas ? ['directorio' => 'personas'] : []) }}">
                <button type="button" class="eco-limpiar-busqueda" data-directorio-limpiar aria-label="Limpiar búsqueda" hidden>×</button>
            </span>
            <ul class="eco-directory-results" id="eco-ciudadanos-sugeridos" role="listbox" aria-label="Sugerencias del directorio" hidden></ul>
            <span class="eco-directory-status" id="eco-directorio-estado" role="status"></span>
        </div>
        @if($personas)<input type="hidden" name="directorio" value="personas">@endif
        <label>Ordenar por <select name="orden">
            @foreach(['codigo'=>'Código ECO','nombre'=>'Nombre','fecha'=>'Fecha de registro'] as $valor => $etiqueta)
                <option value="{{ $valor }}" @selected($orden === $valor)>{{ $etiqueta }}</option>
            @endforeach
        </select></label>
        <input type="hidden" name="por_pagina" value="{{ $ciudadanos->perPage() }}">
        <button class="eco-button">Buscar</button>
    </form>
    <p id="eco-directorio-ayuda">Escribe al menos dos caracteres para ver sugerencias. Puedes limpiar el campo con el control de búsqueda.</p>
</div>
<div class="eco-tabla" role="region" aria-label="{{ $personas ? 'Directorio de personas' : 'Directorio de ciudadanos' }}" tabindex="0">
    <table>
        <thead><tr>
            <th scope="col">N.º</th><th scope="col">Identificador ECO</th><th scope="col">Nombre</th>
            @if($admin)<th scope="col">Correo electrónico</th>@endif
            @if($personas)<th scope="col">Rol</th>@endif
            <th scope="col">Colonia</th><th scope="col">Estado</th><th scope="col">Fecha de registro</th><th scope="col">Acciones</th>
        </tr></thead>
        <tbody>
            @forelse($ciudadanos as $cuenta)
                <tr>
                    <td>{{ $ciudadanos->firstItem() + $loop->index }}</td><td>{{ $cuenta->codigo_ciudadano ?? '—' }}</td><td>{{ $cuenta->name }}</td>
                    @if($admin)<td>{{ $cuenta->email }}</td>@endif
                    @if($personas)<td>{{ $cuenta->rol->value }}</td>@endif
                    <td>{{ $cuenta->colonia ?? '—' }}</td><td><span class="eco-estado" data-activo="{{ (int) $cuenta->activo }}">{{ $cuenta->activo ? 'Activo' : 'Inactivo' }}</span></td><td>{{ $cuenta->created_at?->format('d/m/Y') }}</td>
                    <td>
                        @if($cuenta->rol === \App\Auth\RolEcoSuma::Ciudadano)
                            <a class="eco-text-link" href="{{ route('ciudadanos.detalle', $cuenta->public_id) }}">Ver ficha</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $personas ? 9 : ($admin ? 8 : 7) }}">No se encontraron registros.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $ciudadanos->onEachSide(1)->links('paneles.paginacion') }}
@endsection
