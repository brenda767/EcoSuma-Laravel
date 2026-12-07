@extends('catalogo.layout')
@section('titulo', 'Mi perfil y configuración')
@section('contenido')
<header class="eco-panel-header"><h1>Mi perfil y configuración</h1></header>
@include('perfil.pestanas')
@if(session('mensaje'))<p class="eco-notice" role="status">{{ session('mensaje') }}</p>@endif
@if($errors->any())<div class="eco-notice eco-validation" role="alert"><strong>Revisa la información ingresada</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@php
    $campos = match($pestana) {
        'apariencia'=>['tema'=>'Tema','letra'=>'Tamaño de letra','acento'=>'Color de acento','densidad'=>'Distribución','lateral'=>'Menú lateral'],
        'accesibilidad'=>['contraste'=>'Contraste','movimiento'=>'Movimiento','letra'=>'Tamaño de letra','enfoque'=>'Enfoque del teclado'],
        'notificaciones'=>['sonido'=>'Sonido','avisos'=>'Destacar avisos','reacciones'=>'Reacción del EcoPersonaje','presentacion'=>'Presentación'],
        default=>[],
    };
@endphp
@if(($sesionKtor ?? null) && !$campos)
    <section class="eco-card eco-config">
        @if($pestana === 'cuenta')
            <h2>Información personal</h2>
            @include('perfil.personaje',['preferencias'=>$cuenta->ecopersonaje ?? [],'vistaPrevia'=>false])
            <dl><dt>Nombre completo</dt><dd>{{ $cuenta->name }}</dd>
                @if($cuenta->email)<dt>Correo electrónico</dt><dd>{{ $cuenta->email }}</dd>@endif
                <dt>Rol</dt><dd>{{ $cuenta->rol->value }}</dd></dl>
        @else
            <h2>Contraseña</h2>
            <a class="eco-button-secondary" href="{{ route('password.request') }}">Recuperar contraseña</a>
        @endif
    </section>
@else
<form class="eco-card eco-config {{ $pestana === 'cuenta' ? 'eco-form eco-cuenta-form' : ($pestana === 'seguridad' ? 'eco-seguridad-form' : ($pestana === 'notificaciones' ? 'eco-form' : 'eco-preferencias-form')) }}" method="post" action="{{ route(($sesionKtor ?? null) ? 'ktor.configuracion.guardar' : 'configuracion.guardar',$pestana) }}" @if($campos) data-preferencias @endif>
    @csrf
    @if($pestana === 'cuenta')
        <div class="eco-gestion">
        <h2>Información personal</h2>
        @include('perfil.personaje',['preferencias'=>$cuenta->ecopersonaje ?? [],'vistaPrevia'=>false])
        <label>Nombre completo<input name="name" value="{{ old('name',$cuenta->name) }}" maxlength="100" required></label>
        <label>Correo electrónico<input name="email" type="email" value="{{ old('email',$cuenta->email) }}" required></label>
        </div>
        <section class="eco-card"><h2>Información de la cuenta</h2>
        <dl><dt>Rol</dt><dd>{{ $cuenta->rol->value }}</dd>
            @if($cuenta->centro)<dt>Centro asignado</dt><dd>{{ $cuenta->centro->codigo_publico }} · {{ $cuenta->centro->nombre }}</dd>@endif
            <dt>Fecha de registro</dt><dd>{{ $cuenta->created_at->format('d/m/Y') }}</dd></dl>
        </section>
    @elseif($pestana === 'seguridad')
        <header class="eco-seguridad-cabecera">
            @include('navegacion.icono',['icono'=>'llave'])
            <div><h2>Cambiar contraseña</h2><p>Confirma tu contraseña actual antes de actualizarla.</p></div>
        </header>
        @foreach(['current_password'=>'Contraseña actual', 'password'=>'Nueva contraseña', 'password_confirmation'=>'Confirmación de nueva contraseña'] as $campo=>$etiqueta)
            <div class="eco-clave-campo">
                <label for="eco-{{ $campo }}">{{ $etiqueta }}</label>
                <div class="eco-clave-control">
                    <input id="eco-{{ $campo }}" name="{{ $campo }}" type="password"
                        autocomplete="{{ $campo === 'current_password' ? 'current-password' : 'new-password' }}"
                        @if($campo === 'password') minlength="12" data-clave aria-describedby="requisitos-clave" @endif required>
                    <button class="eco-button-secondary" type="button" data-mostrar-clave aria-controls="eco-{{ $campo }}" aria-label="Mostrar {{ strtolower($etiqueta) }}" aria-pressed="false">Mostrar</button>
                </div>
                @error($campo)<p class="eco-clave-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="eco-requisitos-clave" id="requisitos-clave">
            <label>Fortaleza estimada <meter min="0" max="4" value="0" data-fortaleza></meter></label>
            <ul><li data-clave-min>Al menos 12 caracteres.</li><li data-clave-max>Hasta 72 bytes.</li><li data-clave-distinta>Distinta de la contraseña actual.</li></ul>
        </div>
    @elseif(in_array($pestana, ['apariencia','accesibilidad'], true))
        <div class="eco-opciones-preferencias eco-preferencias-10k">
            @foreach($campos as $clave=>$etiqueta)
                <fieldset class="eco-card eco-preferencia eco-preferencia-{{ $clave }}">
                    <legend>{{ $etiqueta }}</legend>
                    @if($pestana === 'accesibilidad')
                        <p>{{ ['contraste'=>'Refuerza la separación entre textos y fondos.', 'movimiento'=>'Ajusta las animaciones de la interfaz y del EcoPersonaje.', 'letra'=>'Cambia el mismo tamaño de texto que en Apariencia.', 'enfoque'=>'Aumenta la visibilidad del control activo al navegar con teclado.'][$clave] }}</p>
                    @endif
                    <div class="eco-opciones-segmentadas">
                        @foreach($opciones[$clave] as $valor=>$nombre)
                            <label>
                                <input type="radio" name="{{ $clave }}" value="{{ $valor }}"
                                    @checked(old($clave,$cuenta->preferencias[$clave] ?? array_key_first($opciones[$clave])) === $valor)>
                                @include('perfil.muestra-preferencia')
                                <span>{{ $nombre }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            @if($pestana === 'apariencia')
                <section class="eco-card eco-preferencia eco-preferencia-previa">
                    <header><h2>Vista previa</h2></header>
                    <div class="eco-previa-interfaz">
                        <aside><span>@include('navegacion.icono',['icono'=>'casa']) Inicio</span></aside>
                        <div><strong>Resumen de actividad</strong><p>Consulta entregas, materiales y EcoPuntos.</p>
                            <span class="eco-button">Acción principal</span><span class="eco-previa-enlace">Ver detalles</span></div>
                    </div>
                </section>
            @endif
        </div>
    @else
        <div class="eco-config-campos">
        @foreach($campos as $clave=>$etiqueta)
            <label>{{ $etiqueta }}<select name="{{ $clave }}">
                @foreach($opciones[$clave] as $valor=>$nombre)<option value="{{ $valor }}" @selected(old($clave,$cuenta->preferencias[$clave] ?? array_key_first($opciones[$clave])) === $valor)>{{ $nombre }}</option>@endforeach
            </select></label>
        @endforeach
        </div>
        @if($pestana === 'notificaciones')<p>Los avisos operativos siempre quedan disponibles en el historial.</p><button type="button" class="eco-button-secondary" data-probar-sonido>Probar sonido</button>@endif
    @endif
    <div class="eco-lote-acciones"><button class="eco-button">{{ $pestana === 'seguridad' ? 'Actualizar contraseña' : 'Guardar cambios' }}</button>
        @if($pestana === 'seguridad')<button class="eco-button-secondary" type="reset">Limpiar campos</button>@endif
        @if($campos)<button class="eco-button-secondary" name="restablecer" value="1">Restablecer configuración</button>@endif
    </div>
</form>
@if($pestana === 'seguridad')
    @include('perfil.google')
@endif
@endif
@endsection
