@extends('catalogo.layout')
@section('titulo', 'Mi EcoPersonaje')
@section('contenido')
    <header class="eco-panel-header"><h1>Mi EcoPersonaje</h1><p>Elige un animal y personalízalo con accesorios ambientales.</p></header>
    @include('perfil.pestanas')
    @if(session('mensaje'))<p class="eco-notice" role="status">{{ session('mensaje') }}</p>@endif
    @if($errors->any())<p class="eco-notice eco-validation" role="alert">{{ $errors->first() }}</p>@endif
    <form class="eco-personaje-editor" method="post" action="{{ route(($sesionKtor ?? null) ? 'ktor.personaje.guardar' : 'perfil.guardar') }}" data-eco-personaje>
        @csrf
        <div class="eco-card eco-personaje-preview" id="vista-eco-personaje">
            <h2 data-nombre-personaje>{{ $preferencias['nombre'] ?? 'Vista previa' }}</h2>
            <p class="eco-vestidor-fondo">Fondo <strong data-fondo-personaje>{{ $fondos[$preferencias['fondo'] ?? 'bosque'] }}</strong></p>
            @include('perfil.personaje', ['vistaPrevia' => true, 'animo' => session('mensaje') ? 'alegre' : 'reposo'])
            <p class="eco-vestidor-guardado" data-personaje-guardado>Preferencias guardadas</p>
            <p data-personaje-pendiente hidden role="status">Cambios sin guardar</p>
            <div class="eco-acciones eco-animacion-controles">
                <label>Animación
                    <select data-animacion-personaje id="eco-animacion-personaje">
                        @foreach(['saludo'=>'Saludo','respirar'=>'Respiración','parpadeo'=>'Parpadeo','orejas'=>'Orejas o apéndices',
                            'cola'=>'Cola','alas'=>'Alas','alegre'=>'Celebración','salto'=>'Salto','baile'=>'Baile',
                            'inclinar'=>'Inclinación','sorpresa'=>'Sorpresa','descanso'=>'Descanso','objetos'=>'Mover objeto',
                            'regar'=>'Regar plantas','reciclar'=>'Reciclar'] as $id => $etiqueta)
                            <option value="{{ $id }}" data-icono="{{ ['saludo'=>'↗','respirar'=>'◌','parpadeo'=>'◉','orejas'=>'↕','cola'=>'∿','alas'=>'⌁','alegre'=>'✦','salto'=>'↑','baile'=>'♫','inclinar'=>'↘','sorpresa'=>'!','descanso'=>'☾','objetos'=>'◇','regar'=>'♧','reciclar'=>'↻'][$id] }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="eco-button-secondary" type="button" data-probar-personaje>Probar animación</button>
            </div>
            <p role="status" data-animacion-estado></p>
        </div>
        <section class="eco-card eco-personaje-ajustes">
            <label class="eco-personaje-alias">Nombre del EcoPersonaje<input name="nombre" maxlength="28" value="{{ $preferencias['nombre'] ?? '' }}" placeholder="Ej. Trébol"></label>
            <fieldset class="eco-especies"><legend>Animal</legend>
                @foreach($animales as $clave => $nombre)
                    <label><input type="radio" name="animal" value="{{ $clave }}" @checked(($preferencias['animal'] ?? 'tortuga') === $clave)>
                        @include('perfil.personaje', ['preferencias' => ['animal'=>$clave], 'vistaPrevia'=>false])
                        <span>{{ $nombre }}</span>
                    </label>
                @endforeach
            </fieldset>
            <div class="eco-personaje-colores">
                <label>Fondo<select name="fondo">
                    @foreach($fondos as $clave => $nombre)<option value="{{ $clave }}" @selected(($preferencias['fondo'] ?? 'bosque') === $clave)>{{ $nombre }}</option>@endforeach
                </select></label>
                <label>Tono<select name="color">
                    @foreach($colores as $clave => $nombre)<option value="{{ $clave }}" @selected(($preferencias['color'] ?? 'natural') === $clave)>{{ $nombre }}</option>@endforeach
                </select></label>
            </div>
            <fieldset class="eco-accesorios"><legend>Conjuntos temáticos</legend>
                <input type="hidden" name="conjunto" value="{{ $preferencias['conjunto'] ?? '' }}">
                @foreach($conjuntos as $id=>[$nombre,$capas])
                    <button type="button" class="eco-button-secondary" data-conjunto="{{ $id }}" data-capas="{{ json_encode($capas) }}"
                        aria-pressed="{{ ($preferencias['conjunto'] ?? '') === $id ? 'true' : 'false' }}">{{ $nombre }}</button>
                @endforeach
            </fieldset>
            @foreach($accesorios as $grupo => $opciones)
                <details class="eco-categoria-personaje" @if($loop->first) open @endif>
                    <summary>{{ $grupo }}</summary>
                    <fieldset class="eco-accesorios eco-equipamiento"><legend class="sr-only">{{ $grupo }}</legend>
                    @php($slot = \Illuminate\Support\Str::slug($grupo))
                    <label><input type="radio" name="equipamiento[{{ $slot }}]" value="" data-accesorio-opcion @checked(!array_intersect(array_keys($opciones), $preferencias['accesorios'] ?? []))><span>Ninguno</span></label>
                    @foreach($opciones as $clave => $nombre)
                        <label><input type="radio" name="equipamiento[{{ $slot }}]" data-accesorio-opcion value="{{ $clave }}" @checked(in_array($clave, $preferencias['accesorios'] ?? [], true))>
                            <svg viewBox="{{ match($clave) {
                                'mochila','planta','flor','contenedor','botella','libro'=>'72 61 46 46',
                                'bolsa','regadera','pala'=>'3 60 48 48',
                                'sombrero','gorra','corona','casco','lentes','sol','proteccion'=>'26 15 72 52',
                                default=>'20 66 80 44',
                            } }}" class="eco-mini-accesorio" aria-hidden="true">@include('perfil.capa',['accesorio'=>$clave])</svg><span>{{ $nombre }}</span>
                        </label>
                    @endforeach
                    </fieldset>
                </details>
            @endforeach
            <input type="hidden" name="movimientos" value="0">
            <label><input type="checkbox" name="movimientos" value="1" data-movimiento-personaje @checked($preferencias['movimientos'] ?? true)> Activar movimientos del EcoPersonaje</label>
            <div class="eco-lote-acciones"><button class="eco-button" type="submit">Guardar personaje</button>
                <button class="eco-button-secondary" type="button" data-restablecer-personaje>Restablecer</button>
                <a class="eco-button-secondary" href="#vista-eco-personaje">Ir a la vista previa</a>
            </div>
        </section>
    </form>
@endsection
