@extends('catalogo.layout')
@section('titulo', 'Reciclaje universitario')
@section('descripcion', 'Descubre cómo reciclar con EcoSuma, qué materiales se reciben y dónde encontrar centros de acopio y actividades ambientales.')
@section('contenido')
    <section class="eco-hero eco-inicio eco-mobile-hero">
        <div>
            <span class="eco-mobile-eyebrow">EcoSuma Móvil</span>
            <h1>Recicla, gana EcoPuntos y transforma tu comunidad</h1>
            <p>EcoSuma promueve el reciclaje responsable con herramientas para identificar materiales, localizar centros de acopio, participar en actividades ambientales y obtener EcoPuntos.</p>
            <div class="eco-inicio-actions">
                <a class="eco-button" href="#eco-movil">Conoce EcoSuma</a>
                <a class="eco-inicio-link" href="{{ route('materiales.index') }}">Explorar materiales</a>
                <a class="eco-inicio-link" href="#inicio-centros">Encontrar centros de acopio</a>
            </div>
        </div>
        <figure class="eco-mobile-visual">@include('catalogo.ilustracion',['figura'=>'movil','clase'=>'eco-inicio-img','prioritaria'=>true])<figcaption>Ilustración conceptual de EcoSuma Móvil</figcaption></figure>
    </section>

    <section class="eco-public-section eco-mobile-funciones" aria-labelledby="eco-movil">
        <div class="eco-section-head"><h2 id="eco-movil">Descubre EcoSuma Móvil</h2></div>
        <p>Estas son las áreas que abarca el proyecto EcoSuma.</p>
        <div class="eco-mobile-features">
            @foreach([
                ['material','Materiales reciclables','Identifica qué puedes separar y llevar a reciclar.'],
                ['centro','Centros de acopio','Consulta dónde entregar tus materiales y qué recibe cada centro.'],
                ['reciclaje','Entregas','Conoce el estado de tus entregas desde el registro hasta su validación.'],
                ['recompensa','EcoPuntos','Consulta el saldo y el historial de movimientos de tu cuenta.'],
                ['vidrio','Beneficios y canjes','Explora los beneficios que puedes obtener con tus EcoPuntos.'],
                ['taller','Talleres ambientales','Encuentra actividades para aprender a cuidar el entorno.'],
                ['campana','Campañas de reciclaje','Participa en iniciativas de tu comunidad.'],
                ['aviso','Notificaciones','Mantente al tanto de los avisos relacionados con tu participación.'],
            ] as [$figura, $nombre, $descripcion])
                <article class="eco-card">@include('catalogo.ilustracion',['figura'=>$figura])<h3>{{ $nombre }}</h3><p>{{ $descripcion }}</p></article>
            @endforeach
        </div>
    </section>
    <section class="eco-public-section" aria-labelledby="eco-como">
        <div class="eco-section-head"><h2 id="eco-como">Cómo funciona EcoSuma</h2></div>
        <ol class="eco-camino">
            @foreach([
                ['persona','Regístrate en EcoSuma','Crea tu cuenta para identificar tus entregas.'],
                ['mapa','Encuentra un centro','Revisa su ubicación, horario y materiales aceptados.'],
                ['caja','Separa y entrega','Lleva tus reciclables limpios y separados.'],
                ['confirmar','Acumula EcoPuntos','Los puntos se acreditan cuando se valida la entrega.'],
                ['regalo','Aprovecha los beneficios','Consulta las opciones de canje y sus existencias.'],
            ] as [$icono, $nombre, $detalle])
                <li><span class="eco-camino-numero">{{ $loop->iteration }}</span>@include('navegacion.icono')<h3>{{ $nombre }}</h3><p>{{ $detalle }}</p></li>
            @endforeach
        </ol>
    </section>
    <section class="eco-public-section" aria-labelledby="inicio-centros">
        <div class="eco-section-head"><h2 id="inicio-centros">Recicla cerca de ti</h2><a class="eco-text-link" href="{{ route('centros.index') }}">Ver todos los centros</a></div>
        @include('catalogo.centros.mapa', ['puntos' => $puntosPortada])
        <div class="eco-grid">
            @forelse($centros as $centro)
                <article class="eco-card">
                    @include('catalogo.ilustracion',['figura'=>'centro'])<h3>{{ \App\Support\PresentacionEcoSuma::texto($centro->nombre) }}</h3>
                    <p>{{ $centro->direccion }}</p>
                    @if($centro->horario !== '')<p>{{ $centro->horario }}</p>@endif
                    <a class="eco-card-link" href="{{ route('centros.show', $centro->id) }}">Ubicación y materiales aceptados</a>
                </article>
            @empty
                <p class="eco-notice">Aún no hay centros activos en el catálogo.</p>
            @endforelse
        </div>
    </section>
    <section class="eco-public-section" aria-labelledby="inicio-materiales">
        <div class="eco-section-head"><h2 id="inicio-materiales">Materiales reciclables</h2><a class="eco-text-link" href="{{ route('materiales.index') }}">Ver el catálogo</a></div>
        <div class="eco-grid">
            @forelse($materiales as $material)
                @include('catalogo.materiales.tarjeta')
            @empty
                <p class="eco-notice">Aún no hay materiales activos en el catálogo.</p>
            @endforelse
        </div>
    </section>
    <section class="eco-card eco-puntos-info">@include('catalogo.ilustracion',['figura'=>'recompensa'])<h2>Así funcionan los EcoPuntos</h2>
        <p>El centro acredita los puntos tras validar una entrega. La cantidad depende del material y su unidad.</p>
    </section>
    @unless($soloMovil ?? false)
    @foreach(['talleres' => ['Talleres ambientales', $talleres], 'campanas' => ['Campañas vigentes', $campanas]] as $tipo => [$etiqueta, $programas])
        <section class="eco-public-section">
            <div class="eco-section-head"><h2>{{ $etiqueta }}</h2><a class="eco-text-link" href="{{ route('actividades', $tipo) }}">Ver todas las actividades</a></div>
            @include('catalogo.tarjetas-programas')
        </section>
    @endforeach
    @endunless
    @include('catalogo.composta')
    <section class="eco-public-section">
        <h2>El impacto de separar los residuos</h2>
        <p>Entregar materiales limpios y separados facilita su recuperación y ayuda a reducir los residuos enviados a disposición final.</p>
    </section>
@endsection
