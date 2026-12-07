for (const [selector, clase, media] of [
    ['[data-menu-lateral]', 'eco-lateral-visible', '(min-width: 961px)'],
    ['[data-menu-publico]', 'eco-publico-visible', '(min-width: 769px)'],
]) {
    const boton = document.querySelector(selector);
    if (!boton) continue;
    const pantalla = matchMedia(media);
    const menu = document.getElementById(boton.getAttribute('aria-controls'));
    function actualizar(abierto) {
        document.body.classList.toggle(clase, abierto);
        boton.setAttribute('aria-expanded', String(abierto));
        menu.inert = !abierto;
    }
    const estadoInicial = () => pantalla.matches && (clase !== 'eco-lateral-visible' || document.documentElement.dataset.lateral !== 'contraido');
    actualizar(estadoInicial());
    pantalla.addEventListener('change', () => actualizar(estadoInicial()));
    if (clase === 'eco-lateral-visible') document.addEventListener('eco:lateral', () => actualizar(estadoInicial()));
    boton.addEventListener('click', () => actualizar(boton.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && !pantalla.matches && boton.getAttribute('aria-expanded') === 'true') {
            actualizar(false);
            boton.focus();
        }
    });
}
