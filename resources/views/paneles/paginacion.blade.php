@if($paginator->total())
<div class="eco-pagination-bar">
    <p class="eco-pagination-summary">Mostrando {{ $paginator->firstItem() }} a {{ $paginator->lastItem() }} de {{ $paginator->total() }} registros</p>
    @if($paginator->hasPages())
        <nav class="eco-paginas" aria-label="Paginación">
            <span class="sr-only">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
            @if($paginator->previousPageUrl())<a class="eco-button-secondary" rel="prev" href="{{ $paginator->previousPageUrl() }}" aria-label="Página anterior">‹ Anterior</a>
            @else <span class="eco-pagina-deshabilitada" aria-disabled="true" aria-label="Página anterior">‹</span>@endif
            @foreach($elements as $elemento)
                @if(is_string($elemento))<span>{{ $elemento }}</span>@else
                    @foreach($elemento as $pagina => $url)
                        @if($pagina === $paginator->currentPage())<span class="eco-pagina-activa" aria-current="page">{{ $pagina }}</span>
                        @else <a class="eco-button-secondary" href="{{ $url }}" aria-label="Página {{ $pagina }}">{{ $pagina }}</a>@endif
                    @endforeach
                @endif
            @endforeach
            @if($paginator->nextPageUrl())<a class="eco-button-secondary" rel="next" href="{{ $paginator->nextPageUrl() }}" aria-label="Página siguiente">Siguiente ›</a>
            @else <span class="eco-pagina-deshabilitada" aria-disabled="true" aria-label="Página siguiente">›</span>@endif
        </nav>
    @endif
    @unless(($ocultarTamano ?? false) || request()->header('X-EcoSuma-Listado') || request()->route('seccion') === 'usuarios')
        @if($paginator->total() > 25)
            <form method="get" action="{{ request()->url() }}" class="eco-pagina-tamano">
                @foreach(\Illuminate\Support\Arr::except(request()->query(), ['page', 'por_pagina']) as $clave => $valor)
                    @if(is_scalar($valor))<input type="hidden" name="{{ $clave }}" value="{{ $valor }}">@endif
                @endforeach
                <label>Registros por página <select name="por_pagina" data-eco-page-size>
                    @foreach([25, 50, 100] as $cantidad)
                        <option value="{{ $cantidad }}" @selected($paginator->perPage() === $cantidad)>{{ $cantidad }}</option>
                    @endforeach
                </select></label>
                <noscript><button class="eco-button-secondary">Aplicar</button></noscript>
            </form>
        @endif
    @endunless
</div>
@endif
