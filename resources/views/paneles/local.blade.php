@extends('catalogo.layout')
@section('titulo', $seccion === 'resumen' ? $titulo : $menu[$seccion])
@section('contenido')
    <div class="eco-dashboard">
        <aside class="eco-sidebar">
            <strong>{{ $titulo }}</strong>
            <p>{{ $actor->name }}</p>
            @if($actor->centro)<p>{{ $actor->centro->nombre }}</p>@endif
            <nav aria-label="Navegación del panel">
                @foreach($menu as $clave => $etiqueta)
                    <a href="{{ route($rutaPanel, $clave === 'resumen' ? [] : ['seccion' => $clave]) }}" @if($clave === $seccion) aria-current="page" @endif>{{ $etiqueta }}</a>
                @endforeach
            </nav>
        </aside>
        <section class="eco-dashboard-content" aria-labelledby="titulo-panel">
            <header class="eco-hero eco-dashboard-header">
                <h1 id="titulo-panel">{{ $seccion === 'resumen' ? $titulo : $menu[$seccion] }}</h1>
                @if($seccion === 'resumen')<p>Hola, {{ $actor->name }}.</p>@endif
            </header>
            @if(session('mensaje'))<p class="eco-notice eco-panel-notice" role="status">{{ session('mensaje') }}</p>@endif
            @if($errors->any())
                <ul class="eco-notice eco-validation eco-panel-notice" role="alert">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif

            @if(in_array($seccion, ['resumen', 'reportes'], true))
                <dl class="eco-grid eco-indicadores">
                    <div class="eco-card"><dt>Entregas</dt><dd>{{ $resumen['entregas'] }}</dd></div>
                    <div class="eco-card"><dt>Kilogramos validados</dt><dd>{{ number_format($resumen['kilos'], 2) }} <small>kg</small></dd></div>
                    @if($saldo !== null)
                        <div class="eco-card"><dt>EcoPuntos disponibles</dt><dd>{{ $saldo }}</dd></div>
                    @else
                        <div class="eco-card"><dt>Entregas pendientes</dt><dd>{{ $resumen['pendientes'] }}</dd></div>
                    @endif
                </dl>
            @endif

            @if(in_array($seccion, ['reciclajes', 'consultas', 'reportes'], true))
                <form class="eco-form eco-filtros" action="{{ route($rutaPanel, $seccion) }}" method="get">
                    <label>Material o centro<input type="search" name="q" maxlength="80" value="{{ $filtros['q'] ?? '' }}"></label>
                    <label>Estado<select name="estado"><option value="">Todos</option>
                        @foreach(['Pendiente','Validado','Rechazado'] as $estado)<option @selected(($filtros['estado'] ?? '') === $estado)>{{ $estado }}</option>@endforeach
                    </select></label>
                    <button class="eco-button" type="submit">Filtrar</button>
                </form>
            @endif

            @switch($seccion)
                @case('resumen')
                @case('consultas')
                @case('reciclajes')
                    @include('paneles.reciclajes')
                    @break
                @case('usuarios')
                    @include('paneles.usuarios')
                    @break
                @case('beneficios')
                    <div class="eco-grid">
                        @forelse($filas as $beneficio)
                            <article class="eco-card">
                                <h2>{{ $beneficio->nombre }}</h2><p>{{ $beneficio->descripcion }}</p>
                                <strong class="eco-puntos">{{ $beneficio->puntos }} EcoPuntos</strong>
                                <p>{{ $beneficio->stock }} disponibles</p>
                                <form method="post" action="{{ route('panel.canjear') }}">
                                    @csrf
                                    <input type="hidden" name="beneficio" value="{{ $beneficio->id }}">
                                    <input type="hidden" name="solicitud" value="{{ Illuminate\Support\Str::uuid() }}">
                                    <button class="eco-button" @disabled($beneficio->stock === 0 || $saldo < $beneficio->puntos)>Canjear</button>
                                </form>
                            </article>
                        @empty
                            <p class="eco-notice">No hay beneficios disponibles.</p>
                        @endforelse
                    </div>
                    @break
                @case('ecopuntos')
                    <dl class="eco-grid eco-indicadores"><div class="eco-card"><dt>EcoPuntos disponibles</dt><dd>{{ $saldo }}</dd></div></dl>
                    @include('paneles.tabla', ['encabezados' => ['Concepto', 'EcoPuntos', 'Fecha'], 'registros' => $filas->map(fn ($m) => [
                        $m->reciclaje ? 'Entrega · '.$m->reciclaje->material->nombre : 'Canje · '.$m->canje?->beneficio->nombre,
                        $m->puntos > 0 ? '+'.$m->puntos : $m->puntos, $m->created_at->toDateString(),
                    ])])
                    @break
                @case('canjes')
                    @include('paneles.tabla', ['encabezados' => ['Folio', 'Beneficio', 'EcoPuntos usados', 'Fecha'], 'registros' => $filas->map(fn ($c) => [
                        '#'.$c->id, $c->beneficio->nombre, $c->puntos, $c->created_at->toDateString(),
                    ])])
                    @break
                @case('reportes')
                    @include('paneles.tabla', ['encabezados' => ['Centro', 'Entregas', 'Kilogramos validados'], 'registros' => $filas->map(fn ($r) => [
                        $r->centro->nombre, $r->total, number_format($r->total_gramos / 1000, 3),
                    ])])
                    @break
            @endswitch
            @if($filas instanceof Illuminate\Contracts\Pagination\Paginator)
                <div class="eco-pagination">{{ $filas->links() }}</div>
            @endif
        </section>
    </div>
@endsection
