<div class="eco-selector" data-selector>
    <label class="eco-gestion-campo">Buscar en {{ mb_strtolower($tituloSelector) }}<input type="search" data-selector-busqueda></label>
    @if(isset($categoriasSelector))
        <label class="eco-gestion-campo">Categoría<select data-selector-categoria><option value="">Todas las categorías</option>
            @foreach($categoriasSelector->unique()->sort() as $categoria)<option value="{{ $categoria }}">{{ \App\Support\PresentacionEcoSuma::texto($categoria) }}</option>@endforeach
        </select></label>
    @endif
    <div class="eco-acciones"><button class="eco-button-secondary" type="button" data-selector-todos>Seleccionar resultados visibles</button><output data-selector-total aria-live="polite"></output></div>
    <div class="eco-selector-resumen" data-selector-etiquetas></div>
    <div class="eco-selector-opciones">
        @foreach($opcionesSelector as $id=>$nombre)
            <label data-selector-opcion data-categoria="{{ $categoriasSelector[$id] ?? '' }}"><input type="checkbox" name="{{ $nombreSelector }}[]" value="{{ $id }}" @checked(in_array((string) $id,array_map('strval',array_filter((array) $seleccionSelector,'is_scalar')),true))><span class="eco-selector-nombre">{{ $nombre }}</span>
                @if(isset($materialesSelector[$id]))
                    @php($material = $materialesSelector[$id])
                    <span class="eco-selector-figura">@include('catalogo.figura-material')</span>
                    <small>{{ \App\Support\PresentacionEcoSuma::texto($material->categoria) }} · {{ $material->unidad }} · {{ $material->activo ? 'Disponible' : 'Inactivo' }}</small>
                    <small>{{ $material->tasa() === null ? 'EcoPuntos pendientes de asignar' : $material->tasa().' EcoPuntos por unidad' }}</small>
                @endif
            </label>
        @endforeach
    </div>
    <p data-selector-vacio role="status" @if(count($opcionesSelector)) hidden @endif>No hay opciones disponibles con estos criterios.</p>
</div>
