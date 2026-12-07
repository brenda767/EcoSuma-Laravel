for (const form of document.querySelectorAll('[data-form-canje]')) {
    const campo = form.querySelector('[data-canje-buscar]');
    const lista = form.querySelector('[data-canje-resultados]');
    const aviso = form.querySelector('[data-canje-busqueda-estado]');
    const beneficio = form.querySelector('[data-canje-beneficio]');
    const catalogo = JSON.parse(form.querySelector('[data-canje-catalogo]').textContent);
    const identidad = form.querySelector('[data-canje-identidad]');
    const detalle = form.querySelector('[data-canje-detalle]');
    const resumen = form.querySelector('[data-canje-resumen]');
    const estado = form.querySelector('[data-canje-estado]');
    const confirmar = form.querySelector('[data-canje-confirmar]');
    const limpiar = form.querySelector('[data-canje-limpiar]');
    let persona, demora, peticion;
    const texto = (selector, valor) => { form.querySelector(selector).textContent = valor; };

    function mostrar() {
        const elegido = catalogo[beneficio.value];
        identidad.hidden = !persona;
        limpiar.hidden = !persona;
        detalle.hidden = !elegido;
        resumen.hidden = !persona || !elegido;
        if (persona) identidad.textContent = persona.nombre + ' · ' + persona.codigo + ' · ' + persona.saldo + ' EcoPuntos · ' + (persona.activo ? 'Activa' : 'Inactiva');
        if (elegido) {
            texto('[data-canje-beneficio-nombre]', elegido.nombre);
            texto('[data-canje-descripcion]', elegido.descripcion);
            texto('[data-canje-disponibilidad]', elegido.puntos + ' EcoPuntos · ' + elegido.stock + ' disponibles · ' +
                (!elegido.activo ? 'Inactivo' : elegido.vigente ? 'Vigente' : 'Fuera de vigencia'));
        }
        const imagen = detalle.querySelector('img');
        if (elegido?.imagen) {
            if (imagen.src !== elegido.imagen) imagen.src = elegido.imagen;
            imagen.hidden = false;
        } else {
            imagen.hidden = true;
            imagen.removeAttribute('src');
        }
        const restantes = persona && elegido ? persona.saldo - elegido.puntos : null;
        if (restantes !== null) {
            texto('[data-canje-saldo]', persona.saldo + ' EcoPuntos');
            texto('[data-canje-requeridos]', elegido.puntos + ' EcoPuntos');
            texto('[data-canje-restante]', restantes + ' EcoPuntos');
        }
        const error = !persona ? 'Selecciona un ciudadano de los resultados.' : !persona.activo ? 'La cuenta está inactiva.'
            : !elegido ? 'Selecciona un beneficio.' : !elegido.vigente || elegido.puntos < 1 ? 'El beneficio no está disponible.'
            : elegido.stock < 1 ? 'El beneficio no tiene existencias.' : restantes < 0 ? 'El ciudadano no tiene suficientes EcoPuntos.' : '';
        estado.textContent = error;
        confirmar.disabled = Boolean(error);
    }

    function vaciar() {
        lista.hidden = true;
        lista.replaceChildren();
    }

    async function buscar(consulta) {
        peticion = new AbortController();
        const { signal } = peticion;
        const url = new URL(form.dataset.busqueda);
        url.searchParams.set('q', consulta);
        try {
            const respuesta = await fetch(url, { signal, headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!respuesta.ok || respuesta.redirected) throw new Error();
            const coincidencias = await respuesta.json();
            if (signal.aborted || campo.value.trim() !== consulta) return;
            for (const registro of coincidencias) {
                const elemento = document.createElement('li');
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = registro.nombre + ' · ' + registro.codigo + (registro.activo ? '' : ' · Inactiva');
                boton.addEventListener('click', () => {
                    persona = registro;
                    form.elements.ciudadano.value = registro.id;
                    campo.value = registro.nombre + ' · ' + registro.codigo;
                    campo.focus();
                    vaciar();
                    aviso.textContent = '';
                    mostrar();
                });
                elemento.append(boton);
                lista.append(elemento);
            }
            lista.hidden = coincidencias.length === 0;
            aviso.textContent = coincidencias.length ? coincidencias.length + ' coincidencias disponibles.' : 'Sin coincidencias.';
        } catch {
            if (!signal.aborted) aviso.textContent = 'No se pudo consultar el directorio. Intenta de nuevo.';
        }
    }

    campo.addEventListener('input', () => {
        clearTimeout(demora);
        peticion?.abort();
        vaciar();
        persona = null;
        form.elements.ciudadano.value = '';
        aviso.textContent = '';
        mostrar();
        const consulta = campo.value.trim();
        if (consulta.length >= 2) demora = setTimeout(() => buscar(consulta), 240);
    });
    limpiar.addEventListener('click', () => {
        campo.value = '';
        campo.dispatchEvent(new Event('input', { bubbles: true }));
        campo.focus();
    });
    campo.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown' && !lista.hidden) {
            event.preventDefault();
            lista.querySelector('button')?.focus();
        }
        if (event.key === 'Escape') { peticion?.abort(); clearTimeout(demora); vaciar(); }
    });
    lista.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        vaciar();
        campo.focus();
    });
    beneficio.addEventListener('change', mostrar);
    form.addEventListener('submit', event => { if (confirmar.disabled || !form.elements.ciudadano.value) event.preventDefault(); });
    mostrar();
}
