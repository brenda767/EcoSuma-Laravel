<section class="eco-card eco-accepted">
    @php
        $aceptados = collect($filas);
        $asignados = $aceptados->pluck('idMaterial')->all();
        $disponibles = collect($catalogo)->whereNotIn('id', $asignados);
    @endphp
    <header class="eco-aceptacion-cabecera">
        <div><h2>Catálogo del centro</h2><p>{{ $aceptados->where('activo', true)->count() }} materiales aceptados</p></div>
        @if($disponibles->isNotEmpty())<button class="eco-button-secondary" type="button" data-abrir-materiales>Agregar material existente</button>@endif
    </header>
    <div class="eco-aceptacion-filtros" data-aceptacion-filtros>
        <label>Buscar material<input type="search" data-aceptacion-texto></label>
    </div>
    <div class="eco-lista-materiales">
        @foreach($aceptados as $material)
            <article class="eco-card eco-material-aceptado" data-aceptacion-material="">
                @include('catalogo.ilustracion',['figura'=>'reciclaje'])
                <span><strong>{{ $material->nombre }}</strong>
                    @isset($material->puntosPorUnidad)<small>{{ $material->puntosPorUnidad }} EcoPuntos por unidad</small>@endisset
                    <small>{{ $material->activo ? 'Activo' : 'Inactivo' }}</small>
                </span>
                @if($material->activo || $material->materialActivo)
                    <form method="post" action="{{ route('ktor.materiales.cambiar', $material->idMaterial) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="activo" value="{{ $material->activo ? '0' : '1' }}">
                        <button class="eco-button-secondary" type="submit">{{ $material->activo ? 'Desactivar' : 'Activar' }}</button>
                    </form>
                @endif
            </article>
        @endforeach
    </div>
    @if($disponibles->isNotEmpty())
        <dialog class="eco-material-modal" aria-labelledby="titulo-material-modal" data-modal-materiales>
            <h2 id="titulo-material-modal">Agregar materiales aceptados</h2>
            <form class="eco-gestion" method="post" action="{{ route('ktor.materiales.agregar') }}">
                @csrf
                <label>Material<select name="idMaterial" required>
                    <option value="">Selecciona</option>
                    @foreach($disponibles as $material)<option value="{{ $material->id }}">{{ $material->nombre }}</option>@endforeach
                </select></label>
                <div class="eco-acciones eco-material-foot">
                    <button class="eco-button" type="submit">Confirmar selección</button>
                    <button type="button" class="eco-button-secondary" data-cerrar-materiales>Cancelar</button>
                </div>
            </form>
        </dialog>
    @endif
</section>
