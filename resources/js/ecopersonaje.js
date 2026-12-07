for (const editor of document.querySelectorAll('[data-eco-personaje]')) {
    const vista = editor.querySelector('.eco-personaje-preview .eco-personaje');
    function actualizar() {
        const elegido = editor.elements.animal.value;
        const accesorios = new Set([...editor.querySelectorAll('[data-accesorio-opcion]:checked')].map(input => input.value));
        vista.setAttribute('aria-label', 'EcoPersonaje ' + elegido);
        vista.dataset.fondo = editor.elements.fondo.value;
        editor.querySelector('[data-fondo-personaje]').textContent = editor.elements.fondo.selectedOptions[0].textContent;
        vista.dataset.color = editor.elements.color.value;
        vista.dataset.movimientos = editor.querySelector('[data-movimiento-personaje]').checked ? 'si' : 'no';
        editor.querySelector('[data-nombre-personaje]').textContent = editor.elements.nombre.value.trim() || 'Vista previa';
        for (const capa of vista.querySelectorAll('[data-animal]')) capa.toggleAttribute('hidden', capa.dataset.animal !== elegido);
        for (const prenda of vista.querySelectorAll('[data-ropa-especie]')) prenda.toggleAttribute('hidden', prenda.dataset.ropaEspecie !== elegido);
        for (const capa of vista.querySelectorAll('[data-accesorio]')) capa.toggleAttribute('hidden', !accesorios.has(capa.dataset.accesorio));
    }
    const indicarCambio = () => {
        editor.querySelector('[data-personaje-pendiente]').hidden = false;
        editor.querySelector('[data-personaje-guardado]').hidden = true;
    };
    editor.addEventListener('change', evento => {
        if (evento.target.matches('[data-animacion-personaje]')) return;
        actualizar();
        indicarCambio();
    });
    editor.elements.nombre.addEventListener('input', () => { actualizar(); indicarCambio(); });
    function conjuntoSeleccionado(id) {
        editor.elements.conjunto.value = id;
        for (const boton of editor.querySelectorAll('[data-conjunto]')) boton.setAttribute('aria-pressed', String(boton.dataset.conjunto === id));
    }
    for (const boton of editor.querySelectorAll('[data-conjunto]')) {
        boton.addEventListener('click', () => {
            const capas = JSON.parse(boton.dataset.capas);
            for (const grupo of editor.querySelectorAll('.eco-equipamiento')) {
                const opciones = [...grupo.querySelectorAll('[data-accesorio-opcion]')];
                (opciones.find(campo => capas.includes(campo.value)) ?? opciones[0]).checked = true;
            }
            indicarCambio();
            conjuntoSeleccionado(boton.dataset.conjunto);
            actualizar();
        });
    }
    const probar = editor.querySelector('[data-probar-personaje]');
    const animacion = editor.querySelector('[data-animacion-personaje]');
    const estadoAnimacion = editor.querySelector('[data-animacion-estado]');
    let regresoAnimacion;
    probar.addEventListener('click', () => {
        clearTimeout(regresoAnimacion);
        vista.dataset.animo = 'reposo';
        if (vista.dataset.movimientos !== 'si' || matchMedia('(prefers-reduced-motion: reduce)').matches
            || ['no', 'reducido'].includes(document.documentElement.dataset.movimiento)) {
            estadoAnimacion.textContent = 'Las preferencias actuales mantienen el personaje quieto.';
            return;
        }
        const clave = animacion.value;
        const animal = editor.elements.animal.value;
        const especies = { alas: ['abeja', 'buho'], cola: ['zorro', 'mapache', 'ardilla'] };
        const sinOrejasAnimables = clave === 'orejas'
            && !vista.querySelector('[data-animal]:not([hidden]) :is(.eco-avatar-orejas,.eco-apendice)');
        if (sinOrejasAnimables || (especies[clave] && !especies[clave].includes(animal))) {
            estadoAnimacion.textContent = 'Prueba este movimiento con un animal que tenga ese apéndice.';
            return;
        }
        if (['regar', 'reciclar'].includes(clave)) {
            const objeto = clave === 'regar' ? 'regadera' : 'contenedor';
            if (!vista.querySelector('[data-accesorio="' + objeto + '"]:not([hidden])')) {
                estadoAnimacion.textContent = 'Equipa ' + (clave === 'regar' ? 'la regadera' : 'el contenedor') + ' para probar esta acción.';
                return;
            }
        }
        estadoAnimacion.textContent = 'Probando: ' + animacion.selectedOptions[0].textContent + '.';
        requestAnimationFrame(() => requestAnimationFrame(() => {
            vista.dataset.animo = clave;
            regresoAnimacion = setTimeout(() => {
                vista.dataset.animo = 'reposo';
                estadoAnimacion.textContent = '';
            }, 1600);
        }));
    });
    editor.querySelector('[data-restablecer-personaje]').addEventListener('click', () => {
        editor.elements.animal.value = 'tortuga';
        editor.elements.fondo.value = 'bosque';
        editor.elements.color.value = 'natural';
        editor.elements.nombre.value = '';
        conjuntoSeleccionado('');
        for (const opcion of editor.querySelectorAll('[data-accesorio-opcion]')) opcion.checked = opcion.value === '';
        indicarCambio();
        editor.querySelector('[data-movimiento-personaje]').checked = true;
        actualizar();
    });
}
