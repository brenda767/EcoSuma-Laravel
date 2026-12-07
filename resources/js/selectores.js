const selector = 'select:not([multiple]):not([data-eco-nativo])';
const normaliza = valor => valor.toLocaleLowerCase('es').normalize('NFD').replace(/\p{Diacritic}/gu, '');
const abiertos = new Set();
let siguiente = 0;

function mejorar(select) {
    if (select.dataset.ecoSelector || select.multiple || select.disabled) return;
    select.dataset.ecoSelector = 'si';
    const anfitrion = document.createElement('div');
    anfitrion.className = 'eco-selector-campo';
    const etiqueta = select.closest('label');
    (etiqueta ?? select).before(anfitrion);
    anfitrion.append(etiqueta ?? select);

    const desplegable = document.createElement('details');
    desplegable.className = 'eco-desplegable';
    const titulo = document.createElement('summary');
    const etiquetaAccesible = select.labels?.[0]?.cloneNode(true);
    etiquetaAccesible?.querySelectorAll('select').forEach(campo => campo.remove());
    const nombre = select.getAttribute('aria-label') || etiquetaAccesible?.textContent.trim() || 'Seleccionar opción';
    const llevaBusqueda = select.options.length > 8;
    const lista = document.createElement('ul');
    lista.id = 'eco-opciones-' + ++siguiente;
    lista.setAttribute('aria-label', nombre);
    titulo.setAttribute('aria-controls', lista.id);
    const panel = document.createElement('div');
    panel.className = 'eco-desplegable-panel';
    if ('showPopover' in panel) panel.setAttribute('popover', 'manual');
    const buscar = document.createElement('input');
    buscar.type = 'search';
    buscar.placeholder = 'Buscar opciones';
    buscar.setAttribute('aria-label', 'Buscar en ' + nombre);
    buscar.setAttribute('aria-controls', lista.id);
    const mensaje = document.createElement('p');
    mensaje.role = 'status';
    const barra = document.createElement('div');
    barra.className = 'eco-desplegable-busqueda';
    const lupa = document.createElement('span');
    lupa.textContent = '⌕';
    lupa.setAttribute('aria-hidden', 'true');
    barra.append(lupa, buscar);
    if (llevaBusqueda) panel.append(barra);
    panel.append(lista, mensaje);
    desplegable.append(titulo, panel);
    anfitrion.append(desplegable);

    function colocar() {
        const ancla = titulo.getBoundingClientRect();
        const vista = window.visualViewport;
        const inicio = vista?.offsetTop ?? 0;
        const alto = vista?.height ?? window.innerHeight;
        const ancho = vista?.width ?? document.documentElement.clientWidth;
        const izquierda = vista?.offsetLeft ?? 0;
        const debajo = inicio + alto - ancla.bottom - 12;
        const encima = ancla.top - inicio - 12;
        const arriba = debajo < 250 && encima > debajo;
        const espacio = Math.max(0, arriba ? encima : debajo);
        const panelAncho = Math.min(Math.max(ancla.width, select.matches('[data-animacion-personaje]') ? 290 : 240), ancho - 24);
        panel.style.width = panelAncho + 'px';
        panel.style.left = Math.max(izquierda + 12, Math.min(ancla.left, izquierda + ancho - panelAncho - 12)) + 'px';
        panel.style.top = arriba ? 'auto' : Math.max(inicio + 6, ancla.bottom + 6) + 'px';
        panel.style.bottom = arriba ? (window.innerHeight - ancla.top + 6) + 'px' : 'auto';
        panel.style.maxHeight = espacio + 'px';
    }

    function actualizarTitulo() {
        const valor = select.selectedOptions[0]?.textContent.trim() || 'Seleccionar';
        titulo.textContent = valor;
        titulo.setAttribute('aria-label', nombre + ': ' + valor);
    }

    function elegir(opcion) {
        select.value = opcion.value;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        desplegable.open = false;
        titulo.focus();
    }

    function pintar() {
        const filtro = normaliza(buscar.value.trim());
        lista.replaceChildren();
        for (const opcion of select.options) {
            if (opcion.disabled || opcion.hidden) continue;
            const texto = opcion.textContent.trim();
            if (filtro && !normaliza(texto + ' ' + (opcion.dataset.detalle ?? '')).includes(filtro)) continue;
            const fila = document.createElement('li');
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.setAttribute('aria-pressed', String(opcion.selected));
            if (opcion.dataset.imagen) {
                const imagen = document.createElement('img');
                imagen.src = opcion.dataset.imagen;
                imagen.alt = '';
                imagen.loading = 'lazy';
                boton.append(imagen);
            } else if (opcion.dataset.icono || (select.matches('[data-canje-beneficio]') && opcion.value)) {
                const insignia = document.createElement('span');
                insignia.className = 'eco-desplegable-icono';
                insignia.setAttribute('aria-hidden', 'true');
                insignia.textContent = opcion.dataset.icono || '✦';
                boton.append(insignia);
            }
            const contenido = document.createElement('span');
            const inicio = normaliza(texto).indexOf(filtro);
            if (filtro && inicio >= 0) {
                const destacado = document.createElement('mark');
                destacado.textContent = texto.slice(inicio, inicio + filtro.length);
                contenido.append(texto.slice(0, inicio), destacado, texto.slice(inicio + filtro.length));
            } else contenido.textContent = texto;
            if (opcion.dataset.detalle) {
                const detalle = document.createElement('small');
                detalle.textContent = opcion.dataset.detalle;
                contenido.append(detalle);
            }
            boton.append(contenido);
            boton.addEventListener('click', () => elegir(opcion));
            fila.append(boton);
            lista.append(fila);
        }
        mensaje.textContent = lista.children.length ? '' : 'Sin coincidencias.';
    }

    desplegable.addEventListener('toggle', () => {
        if (!desplegable.open) {
            abiertos.delete(desplegable);
            panel.hidePopover?.();
            window.removeEventListener('scroll', colocar, true);
            window.removeEventListener('resize', colocar);
            window.visualViewport?.removeEventListener('resize', colocar);
            return;
        }
        for (const otro of abiertos) if (otro !== desplegable) otro.open = false;
        abiertos.add(desplegable);
        buscar.value = '';
        pintar();
        colocar();
        panel.showPopover?.();
        window.addEventListener('scroll', colocar, true);
        window.addEventListener('resize', colocar);
        window.visualViewport?.addEventListener('resize', colocar);
        const foco = llevaBusqueda ? buscar : titulo;
        foco.focus({ preventScroll: true });
    });
    buscar.addEventListener('input', pintar);
    desplegable.addEventListener('keydown', evento => {
        if (evento.key === 'Escape') {
            evento.preventDefault();
            evento.stopPropagation();
            desplegable.open = false;
            titulo.focus();
        } else if (evento.key === 'Enter' && evento.target === buscar) {
            evento.preventDefault();
            lista.querySelector('button')?.click();
        } else if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            const botones = [...lista.querySelectorAll('button')];
            if (!botones.length) return;
            evento.preventDefault();
            const actual = botones.indexOf(document.activeElement);
            botones[Math.max(0, Math.min(botones.length - 1, actual + (evento.key === 'ArrowDown' ? 1 : -1)))].focus();
        }
    });
    select.addEventListener('change', actualizarTitulo);
    select.addEventListener('invalid', evento => {
        evento.preventDefault();
        desplegable.open = true;
        titulo.focus();
        mensaje.textContent = 'Selecciona una opción.';
    });
    select.form?.addEventListener('reset', () => requestAnimationFrame(actualizarTitulo));
    select.hidden = true;
    actualizarTitulo();
}

document.querySelectorAll(selector).forEach(mejorar);
const lineas = document.querySelector('[data-lineas]');
if (lineas) new MutationObserver(registros => {
    for (const registro of registros) for (const nodo of registro.addedNodes) {
        if (nodo.nodeType !== Node.ELEMENT_NODE) continue;
        if (nodo.matches(selector)) mejorar(nodo);
        nodo.querySelectorAll(selector).forEach(mejorar);
    }
}).observe(lineas, { childList: true });
document.addEventListener('change', evento => {
    const select = evento.target;
    if (select.matches('[data-eco-page-size]')) select.form.requestSubmit();
});
document.addEventListener('pointerdown', evento => {
    for (const desplegable of abiertos) if (!desplegable.contains(evento.target)) desplegable.open = false;
});
