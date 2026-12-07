for (const selector of document.querySelectorAll('[data-periodo]')) {
    const ajustar = () => {
        for (const campo of selector.form.querySelectorAll('[data-fecha-personalizada]')) {
            campo.hidden = selector.value !== 'personalizado';
            campo.querySelector('input').disabled = campo.hidden;
        }
    };
    selector.addEventListener('change', ajustar);
    ajustar();
}

for (const form of document.querySelectorAll('[data-personas]')) {
    const region = document.querySelector('[data-personas-resultados]');
    let demora;
    let peticion;
    async function buscar(url) {
        peticion?.abort();
        peticion = new AbortController();
        const { signal } = peticion;
        region.setAttribute('aria-busy', 'true');
        try {
            const respuesta = await fetch(url, { signal, headers: { 'X-EcoSuma-Listado': '1' } });
            if (!respuesta.ok || respuesta.redirected) throw new Error();
            region.innerHTML = await respuesta.text();
            history.replaceState(null, '', url);
        } catch {
            if (!signal.aborted) {
                const aviso = document.createElement('p');
                aviso.setAttribute('role', 'alert');
                aviso.textContent = 'No se pudo actualizar el directorio. Puedes reintentar la búsqueda.';
                region.prepend(aviso);
            }
        } finally {
            if (!signal.aborted) region.removeAttribute('aria-busy');
        }
    }
    function actualizar() {
        const url = new URL(form.action);
        const criterios = new FormData(form);
        for (const [clave, valor] of criterios) if (valor) url.searchParams.set(clave, valor);
        buscar(url);
    }
    form.addEventListener('submit', (evento) => { evento.preventDefault(); clearTimeout(demora); actualizar(); });
    form.addEventListener('input', () => { clearTimeout(demora); demora = setTimeout(actualizar, 280); });
    region.addEventListener('click', (evento) => {
        const enlace = evento.target.closest('.eco-paginas a');
        if (enlace && !evento.ctrlKey && !evento.metaKey) { evento.preventDefault(); buscar(enlace.href); }
    });
}
for (const selector of document.querySelectorAll('[data-selector]')) {
    const opciones = [...selector.querySelectorAll('[data-selector-opcion]')];
    const etiquetas = selector.querySelector('[data-selector-etiquetas]');
    const total = selector.querySelector('[data-selector-total]');
    const vacio = selector.querySelector('[data-selector-vacio]');
    const normalizar = (valor) => valor.toLocaleLowerCase('es').normalize('NFD').replace(/\p{Diacritic}/gu, '');
    const pintar = () => {
        etiquetas.replaceChildren();
        const marcadas = opciones.filter(nodo => nodo.querySelector('input').checked);
        total.textContent = marcadas.length + ' seleccionados';
        for (const nodo of marcadas) {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.textContent = nodo.querySelector('span').textContent + ' ×';
            boton.setAttribute('aria-label', 'Quitar ' + nodo.querySelector('span').textContent);
            boton.onclick = () => { nodo.querySelector('input').checked = false; pintar(); };
            etiquetas.append(boton);
        }
    };
    const busqueda = selector.querySelector('[data-selector-busqueda]');
    const categoria = selector.querySelector('[data-selector-categoria]');
    const actualizarOpciones = () => {
        const texto = normalizar(busqueda.value.trim());
        for (const nodo of opciones) {
            nodo.hidden = !normalizar(nodo.textContent).includes(texto)
                || Boolean(categoria?.value && nodo.dataset.categoria !== categoria.value);
        }
        if (vacio) vacio.hidden = opciones.some(nodo => !nodo.hidden);
    };
    busqueda.addEventListener('input', actualizarOpciones);
    categoria?.addEventListener('change', actualizarOpciones);
    selector.querySelector('[data-selector-todos]').onclick = () => {
        for (const nodo of opciones) if (!nodo.hidden) nodo.querySelector('input').checked = true;
        pintar();
    };
    selector.addEventListener('change', pintar);
    pintar();
}

for (const grupo of document.querySelectorAll('[data-imagen]')) {
    const input = grupo.querySelector('input[type=file]');
    const imagen = grupo.querySelector('[data-imagen-previa]');
    const galeria = [...grupo.querySelectorAll('[data-imagen-galeria]')];
    const retirar = grupo.querySelector('[name=retirar_imagen]');
    const quitar = grupo.querySelector('[data-quitar-imagen]');
    const guardada = imagen.getAttribute('src');
    let temporal;
    function actualizar() {
        if (temporal) URL.revokeObjectURL(temporal);
        temporal = input.files.length ? URL.createObjectURL(input.files[0]) : null;
        const seleccion = galeria.find(opcion => opcion.checked)?.dataset.imagenGaleria;
        const origen = temporal || seleccion || (!retirar?.checked && guardada);
        imagen.hidden = !origen;
        if (origen) imagen.src = origen;
        quitar.hidden = !(temporal || seleccion);
    }
    input.addEventListener('change', () => {
        if (input.files.length) galeria.forEach(opcion => { opcion.checked = false; });
        actualizar();
    });
    galeria.forEach(opcion => opcion.addEventListener('change', () => { input.value = ''; actualizar(); }));
    retirar?.addEventListener('change', actualizar);
    quitar.addEventListener('click', () => {
        input.value = '';
        galeria.forEach(opcion => { opcion.checked = false; });
        actualizar();
    });
    actualizar();
}
const modalMateriales = document.querySelector('[data-modal-materiales]');
if (modalMateriales) {
    document.querySelector('[data-abrir-materiales]').addEventListener('click', () => modalMateriales.showModal());
    modalMateriales.querySelector('[data-cerrar-materiales]').addEventListener('click', () => modalMateriales.close());
    modalMateriales.addEventListener('close', () => {
        const formulario = modalMateriales.querySelector('form');
        formulario.reset();
        formulario.querySelector('[data-selector-busqueda]').dispatchEvent(new Event('input'));
        formulario.querySelector('[data-selector]').dispatchEvent(new Event('change'));
    });
}

for (const boton of document.querySelectorAll('[data-cerrar-revision]')) {
    boton.addEventListener('click', () => { boton.closest('details').open = false; });
}
const filtrosAceptacion = document.querySelector('[data-aceptacion-filtros]');
if (filtrosAceptacion) {
    const nombre = filtrosAceptacion.querySelector('[data-aceptacion-texto]');
    const categoria = filtrosAceptacion.querySelector('[data-aceptacion-categoria]');
    const tarjetas = document.querySelectorAll('[data-aceptacion-material]');
    const normalizar = texto => texto.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
    const actualizar = () => {
        const consulta = normalizar(nombre.value.trim());
        for (const tarjeta of tarjetas) {
            tarjeta.hidden = !normalizar(tarjeta.querySelector('strong').textContent).includes(consulta)
                || (categoria.value !== '' && categoria.value !== tarjeta.dataset.aceptacionMaterial);
        }
    };
    nombre.addEventListener('input', actualizar);
    categoria.addEventListener('change', actualizar);
}
