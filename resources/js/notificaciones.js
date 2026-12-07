const campana = document.querySelector('[data-avisos]');
let audio;
function prepararAudio() {
    if (typeof AudioContext === 'undefined') return;
    audio ??= new AudioContext();
    if (audio.state === 'suspended') audio.resume().catch(() => {});
}
function sonar() {
    if (audio?.state !== 'running') return;
    const tono = audio.createOscillator();
    const amplitud = audio.createGain();
    const inicio = audio.currentTime;
    tono.frequency.setValueAtTime(550, inicio);
    amplitud.gain.setValueAtTime(.045, inicio);
    amplitud.gain.exponentialRampToValueAtTime(.001, inicio + .17);
    tono.connect(amplitud).connect(audio.destination);
    tono.start(inicio);
    tono.stop(inicio + .18);
}
document.querySelector('[data-probar-sonido]')?.addEventListener('click', async () => {
    prepararAudio();
    if (audio) await audio.resume().catch(() => {});
    sonar();
});
if (campana) {
    const preferencias = document.documentElement.dataset;
    if (preferencias.sonido === 'si') {
        document.addEventListener('pointerdown', prepararAudio, { once: true });
        document.addEventListener('keydown', prepararAudio, { once: true });
    }
    let anterior = Number(campana.querySelector('[data-sin-leer]').textContent);
    let cargando = false;
    let contenidoAnterior = '';
    const iconos = { entrega: '♻', ciudadano: '👤', centro: '⌂', beneficio: '★', canje: '↔', ecopuntos: '✦', material: '♻', campana: '⚑', taller: '▤' };
    async function actualizar() {
        if (document.hidden || cargando) return;
        cargando = true;
        try {
            const respuesta = await fetch(campana.dataset.avisos, { cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!respuesta.ok || respuesta.redirected) return;
            const datos = await respuesta.json();
            if (anterior !== undefined && datos.total > anterior) {
                if (preferencias.sonido === 'si') sonar();
                if (preferencias.reacciones !== 'no') {
                    const mascota = document.querySelector('.eco-cuenta .eco-personaje');
                    if (mascota) {
                        mascota.dataset.animo = 'carta';
                        setTimeout(() => { mascota.dataset.animo = 'reposo'; }, 700);
                    }
                }
            }
            anterior = datos.total;
            const contador = campana.querySelector('[data-sin-leer]');
            contador.textContent = datos.total;
            contador.title = datos.total + ' avisos sin leer';
            contador.hidden = datos.total === 0;
            campana.querySelector('[data-total-pendientes]').textContent = datos.total + (datos.total === 1 ? ' pendiente' : ' pendientes');
            campana.querySelector('summary').setAttribute('aria-label', 'Notificaciones, ' + contador.title);
            const lista = campana.querySelector('[data-avisos-lista]');
            const recientes = datos.recientes.filter(aviso => !aviso.leida);
            campana.querySelector('[data-avisos-vacio]').hidden = datos.total !== 0;
            const contenido = JSON.stringify(recientes);
            if (contenido === contenidoAnterior) return;
            contenidoAnterior = contenido;
            const foco = lista.contains(document.activeElement) ? document.activeElement.form?.action : null;
            lista.replaceChildren();
            for (const aviso of recientes) {
                const formulario = document.createElement('form');
                formulario.method = 'post';
                formulario.action = aviso.abrir;
                const token = document.createElement('input');
                token.type = 'hidden';
                token.name = '_token';
                token.value = document.querySelector('meta[name=csrf-token]')?.content ?? '';
                const enlace = document.createElement('button');
                enlace.type = 'submit';
                const mensaje = (aviso.mensaje ?? '').replace('Entrega Validado.', 'Entrega validada.').replace('Entrega Rechazado.', 'Entrega rechazada.');
                enlace.className = 'eco-aviso-rapido' + (aviso.leida ? '' : ' eco-aviso-sin-leer');
                const icono = document.createElement('span');
                icono.className = 'eco-aviso-icono';
                icono.setAttribute('aria-hidden', 'true');
                icono.textContent = iconos[(aviso.tipo ?? '').split('.')[0]] ?? '•';
                const detalle = document.createElement('span');
                const titulo = document.createElement('strong');
                titulo.textContent = aviso.titulo;
                const descripcion = document.createElement('span');
                descripcion.textContent = mensaje;
                const fecha = document.createElement('small');
                fecha.textContent = aviso.fecha + (aviso.leida ? ' · Leída' : ' · Sin leer');
                detalle.append(titulo, descripcion, fecha);
                enlace.append(icono, detalle);
                formulario.append(token, enlace);
                lista.append(formulario);
                if (formulario.action === foco) enlace.focus();
            }
            if (foco && !lista.contains(document.activeElement)) campana.querySelector('summary').focus();
        } catch {
            // Conserva el último contador si se pierde la conexión.
        } finally {
            cargando = false;
        }
    }
    actualizar();
    document.addEventListener('click', evento => {
        if (campana.open && !campana.contains(evento.target)) campana.open = false;
    });
    document.addEventListener('keydown', evento => {
        if (evento.key === 'Escape' && campana.open) {
            campana.open = false;
            campana.querySelector('summary').focus();
        }
    });
    campana.addEventListener('toggle', () => { if (campana.open) actualizar(); });
    window.addEventListener('pageshow', ({ persisted }) => { if (persisted) actualizar(); });
    document.addEventListener('visibilitychange', actualizar);
    setInterval(actualizar, 30000);
}
