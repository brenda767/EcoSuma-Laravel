@if($clave === 'tema')
    <span class="eco-tema-diagrama" data-muestra="{{ $valor }}" aria-hidden="true">
        <span class="eco-tema-encabezado">@include('navegacion.icono',['icono'=>['claro'=>'sol','oscuro'=>'luna','auto'=>'pantalla'][$valor]])<i></i></span>
        <span class="eco-tema-lateral"><i></i><i></i><i></i></span>
        <span class="eco-tema-panel"><i></i><i></i><i></i><b></b></span>
    </span>
@elseif($clave === 'acento')
    <span class="eco-acento-diagrama" data-muestra="{{ $valor }}" aria-hidden="true"><i></i><b>Aa</b></span>
@elseif($clave === 'letra')
    <span class="eco-letra-diagrama" data-muestra="{{ $valor }}" aria-hidden="true">Aa</span>
@elseif($clave === 'contraste')
    <span class="eco-contraste-diagrama" data-muestra="{{ $valor }}" aria-hidden="true">Aa</span>
@elseif($clave === 'movimiento')
    <span class="eco-movimiento-diagrama" data-muestra="{{ $valor }}" aria-hidden="true">
        @include('navegacion.icono',['icono'=>$valor === 'no' ? 'llave' : 'reiniciar'])
        <i></i><i></i><i></i>
    </span>
@elseif($clave === 'enfoque')
    <span class="eco-enfoque-diagrama" data-muestra="{{ $valor }}" aria-hidden="true">Acción</span>
@endif
