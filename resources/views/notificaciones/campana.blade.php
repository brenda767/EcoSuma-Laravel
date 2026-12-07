<details data-avisos="{{ route('notificaciones.recientes') }}" class="eco-campana">
    @php
        $sinLeer = $personal->totalAvisosSinLeer();
        $tipos = ['entrega'=>['Entregas','caja'], 'ciudadano'=>['Ciudadanos','persona'], 'centro'=>['Centros','sede'],
            'beneficio'=>['Beneficios','regalo'], 'canje'=>['Canjes','canje'], 'material'=>['Materiales','hoja'],
            'ecopuntos'=>['EcoPuntos','hoja'], 'campana'=>['Campañas','bandera'], 'taller'=>['Talleres','libro']];
        $pendientes = $personal->unreadNotifications()->latest()->orderByDesc('id')->limit(12)->get();
    @endphp
    <summary aria-label="Notificaciones, {{ $sinLeer }} pendientes" aria-controls="eco-campana-panel">
        @include('navegacion.icono', ['icono' => 'campana'])
        <span class="eco-campana-insignia" @if(!$sinLeer) hidden @endif data-sin-leer>{{ $sinLeer }}</span>
    </summary>
    <section id="eco-campana-panel" class="eco-campana-panel" aria-labelledby="eco-campana-titulo">
        <header class="eco-campana-cabecera">
            <h2 id="eco-campana-titulo">Notificaciones</h2>
            <span data-total-pendientes aria-live="polite">{{ $sinLeer }} {{ $sinLeer === 1 ? 'pendiente' : 'pendientes' }}</span>
        </header>
        <p class="eco-campana-vacio" data-avisos-vacio @if($sinLeer) hidden @endif>Estás al día con tus notificaciones.</p>
        <div class="eco-avisos-rapidos" data-avisos-lista>
            @foreach($pendientes as $aviso)
                @php([$titulo, $icono] = $tipos[explode('.', $aviso->data['tipo'] ?? '', 2)[0]] ?? ['Aviso', 'campana'])
                <form method="post" action="{{ route('notificaciones.leer', $aviso) }}">
                    @csrf
                    <button type="submit" class="eco-aviso-rapido eco-aviso-sin-leer">
                        <span class="eco-aviso-icono" aria-hidden="true">@include('navegacion.icono', ['icono' => $icono])</span>
                        <span><strong>{{ $titulo }}</strong><span>{{ strtr($aviso->data['mensaje'] ?? '', ['Entrega Validado.' => 'Entrega validada.', 'Entrega Rechazado.' => 'Entrega rechazada.']) }}</span>
                            <small>{{ $aviso->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i') }} · Sin leer</small></span>
                    </button>
                </form>
            @endforeach
        </div>
        <footer class="eco-campana-pie"><a href="{{ route('notificaciones') }}">Ver todas las notificaciones</a></footer>
    </section>
</details>
