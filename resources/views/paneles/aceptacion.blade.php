<section class="eco-card eco-accepted">
    <header class="eco-aceptacion-cabecera">
        <div><h2>Catálogo del centro</h2><p>{{ count($aceptados) }} materiales aceptados</p></div>
        <div class="eco-acciones">
            <button class="eco-button-secondary" type="button" data-abrir-materiales>Agregar material existente</button>
            <a class="eco-button" href="{{ route('gestion.materiales.nuevo') }}">Crear nuevo material</a>
        </div>
    </header>
    <p>Selecciona los materiales que recibe {{ \App\Support\PresentacionEcoSuma::texto($actor->centro->nombre) }}.</p>
    <div class="eco-aceptacion-filtros" data-aceptacion-filtros>
        <label>Buscar material<input type="search" data-aceptacion-texto></label>
        <label>Categoría<select data-aceptacion-categoria><option value="">Todas las categorías</option>
            @foreach($materiales->whereIn('id', $aceptados)->pluck('categoria')->unique()->sort() as $categoria)
                <option value="{{ $categoria }}">{{ \App\Support\PresentacionEcoSuma::texto($categoria) }}</option>
            @endforeach
        </select></label>
    </div>
    <form class="eco-lista-materiales" method="post" action="{{ route('panel.aceptacion') }}">
        @csrf
        @method('PUT')
        @foreach($materiales->whereIn('id', $aceptados) as $material)
            <label class="eco-card eco-material-aceptado" data-aceptacion-material="{{ $material->categoria }}">@include('catalogo.figura-material')
                <span><strong>{{ \App\Support\PresentacionEcoSuma::texto($material->nombre) }}</strong><small>{{ \App\Support\PresentacionEcoSuma::texto($material->categoria) }} · {{ $material->unidad }} · {{ $material->tasa() === null ? 'EcoPuntos pendientes' : $material->tasa().' EcoPuntos por unidad' }}</small><small>{{ $material->activo ? 'Activo' : 'Inactivo' }}</small></span>
                <input type="checkbox" name="materiales[]" value="{{ $material->id }}" aria-label="Aceptar {{ $material->nombre }}" checked>
            </label>
        @endforeach
        <div class="eco-acciones"><button class="eco-button" type="submit">Guardar aceptación</button>
        </div>
    </form>
    <dialog class="eco-material-modal" aria-labelledby="titulo-material-modal" data-modal-materiales>
        <h2 id="titulo-material-modal">Agregar materiales aceptados</h2>
        <form class="eco-gestion" method="post" action="{{ route('panel.aceptacion') }}">
            @csrf
            @method('PUT')
            @foreach($aceptados as $id)<input type="hidden" name="materiales[]" value="{{ $id }}">@endforeach
            @include('gestion.selector',['tituloSelector'=>'materiales','nombreSelector'=>'materiales','opcionesSelector'=>$materiales->whereNotIn('id',$aceptados)->mapWithKeys(fn ($m)=>[$m->id=>$m->nombre]),'seleccionSelector'=>[], 'materialesSelector'=>$materiales->keyBy('id'),'categoriasSelector'=>$materiales->whereNotIn('id',$aceptados)->pluck('categoria','id')])
            <div class="eco-acciones eco-material-foot"><button class="eco-button" type="submit">Confirmar selección</button><button class="eco-button-secondary" type="button" data-cerrar-materiales>Cancelar</button></div>
        </form>
    </dialog>
</section>
