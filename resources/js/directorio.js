for (const campo of document.querySelectorAll('[data-directorio-url]')) {
    const lista = document.getElementById(campo.getAttribute('aria-controls'));
    const estado = document.getElementById('eco-directorio-estado');
    const limpiar = campo.parentElement.querySelector('[data-directorio-limpiar]');
    limpiar.hidden = !campo.value;
    limpiar.addEventListener('click', () => {
        campo.value = '';
        campo.focus();
        campo.dispatchEvent(new Event('input'));
    });
    let espera;
    let consulta;
    let resultados = [];
    let indice = -1;

    function cerrar() {
        lista.hidden = true;
        campo.setAttribute('aria-expanded', 'false');
        campo.removeAttribute('aria-activedescendant');
        indice = -1;
    }

    function elegir(resultado) {
        campo.value = resultado.valor;
        limpiar.hidden = !campo.value;
        estado.textContent = '';
        cerrar();
        campo.focus();
    }

    function pintar(texto) {
        lista.replaceChildren();
        for (const [posicion, resultado] of resultados.entries()) {
            const fila = document.createElement('li');
            fila.id = lista.id + '-' + posicion;
            fila.role = 'option';
            fila.setAttribute('aria-selected', 'false');
            const inicio = resultado.etiqueta.toLocaleLowerCase('es').indexOf(texto.toLocaleLowerCase('es'));
            if (inicio === -1) fila.textContent = resultado.etiqueta;
            else {
                const marca = document.createElement('mark');
                marca.textContent = resultado.etiqueta.slice(inicio, inicio + texto.length);
                fila.append(resultado.etiqueta.slice(0, inicio), marca, resultado.etiqueta.slice(inicio + texto.length));
            }
            fila.addEventListener('pointerdown', evento => evento.preventDefault());
            fila.addEventListener('click', () => elegir(resultado));
            lista.append(fila);
        }
        lista.hidden = !resultados.length;
        campo.setAttribute('aria-expanded', String(Boolean(resultados.length)));
        estado.textContent = resultados.length ? '' : 'No hay coincidencias.';
    }

    campo.addEventListener('input', () => {
        limpiar.hidden = !campo.value;
        clearTimeout(espera);
        consulta?.abort();
        cerrar();
        estado.textContent = '';
        const texto = campo.value.trim();
        if (texto.length < 2) return;
        espera = setTimeout(async () => {
            const url = new URL(campo.dataset.directorioUrl);
            url.searchParams.set('q', texto);
            const peticion = new AbortController();
            consulta = peticion;
            try {
                const respuesta = await fetch(url, {
                    headers: { Accept: 'application/json', 'X-EcoSuma-Sugerencias': '1' },
                    signal: peticion.signal,
                });
                if (!respuesta.ok) return;
                const sugerencias = await respuesta.json();
                if (peticion.signal.aborted || document.activeElement !== campo) return;
                resultados = sugerencias;
                pintar(texto);
            } catch {
                // La búsqueda mediante el formulario sigue disponible.
            }
        }, 240);
    });
    campo.addEventListener('keydown', evento => {
        if (lista.hidden) return;
        if (evento.key === 'Escape') {
            evento.preventDefault();
            cerrar();
        } else if (evento.key === 'Enter' && indice >= 0) {
            evento.preventDefault();
            elegir(resultados[indice]);
        } else if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            evento.preventDefault();
            const paso = evento.key === 'ArrowDown' ? 1 : -1;
            indice = Math.max(0, Math.min(resultados.length - 1, indice + paso));
            for (const [posicion, fila] of [...lista.children].entries()) {
                fila.setAttribute('aria-selected', String(posicion === indice));
            }
            const activa = lista.children[indice];
            campo.setAttribute('aria-activedescendant', activa.id);
            activa.scrollIntoView({ block: 'nearest' });
        }
    });
    campo.addEventListener('blur', cerrar);
}
