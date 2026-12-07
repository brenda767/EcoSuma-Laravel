const formulario = document.querySelector('[data-lote], [data-entrega-ktor], [data-busqueda-titular]');

if (formulario) {
    const nombre = formulario.querySelector('[data-nombre]');
    const resultados = formulario.querySelector('[data-coincidencias]');
    const ciudadano = formulario.elements.ciudadano_id ?? formulario.elements.idCiudadano ?? formulario.elements.idUsuario;
    const kt = !formulario.hasAttribute('data-lote');
    const lineas = formulario.querySelector('[data-lineas]');
    const resumenPersona = formulario.querySelector('[data-resumen-ciudadano]');
    const resumenMateriales = formulario.querySelector('[data-resumen-materiales]');
    let demora;
    let consulta;

    nombre.addEventListener('keydown', evento => {
        if (evento.key === 'ArrowDown' && resultados.querySelector('button')) {
            evento.preventDefault();
            resultados.querySelector('button').focus();
        }
        if (evento.key === 'Escape') {
            consulta?.abort();
            clearTimeout(demora);
            resultados.replaceChildren();
        }
    });
    resultados.addEventListener('keydown', evento => {
        if (evento.key === 'Escape') {
            resultados.replaceChildren();
            nombre.focus();
        }
    });
    nombre.addEventListener('input', () => {
        ciudadano.value = '';
        if (resumenPersona) resumenPersona.textContent = 'Selecciona un ciudadano para continuar.';
        nombre.setCustomValidity('Selecciona un ciudadano de la lista.');
        consulta?.abort();
        clearTimeout(demora);
        const texto = nombre.value.trim();
        resultados.replaceChildren();
        const identificador = kt && /^\d+$/.test(texto);
        if (!identificador && texto.length < (kt ? 3 : 2)) return;

        demora = setTimeout(async () => {
            consulta = new AbortController();
            const { signal } = consulta;
            try {
                const url = new URL(formulario.dataset.busqueda);
                url.searchParams.set(identificador ? 'id' : 'nombre', texto);
                const respuesta = await fetch(url, { signal, headers: { Accept: 'application/json' } });
                if (!respuesta.ok) throw new Error();
                const coincidencias = await respuesta.json();
                if (signal.aborted) return;
                if (!coincidencias.length) resultados.textContent = 'Sin coincidencias.';
                for (const persona of coincidencias) {
                    const opcion = document.createElement('button');
                    opcion.type = 'button';
                    opcion.className = 'eco-button-secondary';
                    opcion.textContent = kt ? persona.name : persona.name + ' · ' + persona.codigo_ciudadano + ' · ' + (persona.colonia || 'Sin colonia registrada');
                    opcion.addEventListener('click', () => {
                        ciudadano.value = persona.id;
                        nombre.value = persona.name;
                        nombre.setCustomValidity('');
                        resultados.textContent = opcion.textContent;
                        if (resumenPersona) resumenPersona.textContent = opcion.textContent;
                    });
                    resultados.append(opcion);
                }
            } catch (error) {
                if (error.name !== 'AbortError') resultados.textContent = 'No se pudo consultar. Intenta nuevamente.';
            }
        }, 250);
    });

    if (lineas) {
    function calcular() {
        let total = 0;
        resumenMateriales.replaceChildren();
        for (const [indice, fila] of [...lineas.children].entries()) {
            const material = fila.querySelector('[data-material]');
            const cantidad = fila.querySelector('[data-cantidad]');
            const { tasa, unidad } = material.selectedOptions[0].dataset;
            material.name = `lineas[${indice}][material]`;
            cantidad.name = `lineas[${indice}][cantidad]`;
            cantidad.step = unidad === 'pieza' ? '1' : '.001';
            cantidad.min = cantidad.step;
            const puntos = Math.floor(Math.round((Number(cantidad.value) || 0) * 1000) * Number(tasa || 0) / 1000);
            fila.querySelector('span[data-unidad]').textContent = unidad ? `Cantidad (${unidad}) · ${tasa} EcoPuntos por ${unidad}` : 'Cantidad';
            fila.querySelector('[data-puntos]').textContent = `${puntos} EcoPuntos`;
            fila.querySelector('[data-quitar]').disabled = lineas.children.length === 1;
            total += puntos;
            if (unidad && cantidad.value) {
                const linea = document.createElement('li');
                linea.textContent = material.selectedOptions[0].textContent + ' · ' + cantidad.value + ' ' + unidad + ' · ' + puntos + ' EcoPuntos';
                resumenMateriales.append(linea);
            }
        }
        formulario.querySelector('[data-total]').textContent = total;
    }

    function agregar(material = '', cantidad = '') {
        if (lineas.children.length >= 20) return;
        const contenido = formulario.querySelector('template').content.cloneNode(true);
        const selector = contenido.querySelector('[data-material]');
        if (material && [...selector.options].some((opcion) => opcion.value === String(material))) selector.value = material;
        contenido.querySelector('[data-cantidad]').value = cantidad;
        lineas.append(contenido);
        calcular();
    }

    formulario.querySelector('[data-agregar]').addEventListener('click', () => agregar());
    lineas.addEventListener('input', calcular);
    lineas.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-quitar]');
        if (!boton || lineas.children.length < 2) return;
        boton.closest('[data-linea]').remove();
        calcular();
    });
    formulario.addEventListener('submit', (evento) => {
        if (evento.submitter?.value !== 'Rechazado') return;
        const motivo = formulario.elements.motivo;
        if (motivo.value.trim()) return;
        evento.preventDefault();
        motivo.required = true;
        motivo.reportValidity();
        motivo.required = false;
    });
    const previas = JSON.parse(lineas.dataset.previas);
    for (const fila of previas) {
        agregar(fila?.material || '', fila?.cantidad || '');
    }
    if (!lineas.children.length) agregar();
    }
}
