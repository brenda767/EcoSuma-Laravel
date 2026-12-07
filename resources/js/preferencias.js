const ajustes = document.querySelector('[data-preferencias]');
if (ajustes) {
    ajustes.addEventListener('change', ({ target }) => {
        if (!(target instanceof HTMLSelectElement || target.matches('input[type=radio]:checked'))) return;
        document.documentElement.dataset[target.name] = target.value;
        if (target.name === 'lateral') document.dispatchEvent(new Event('eco:lateral'));
    });
}
const clave = document.querySelector('[data-clave]');
if (clave) {
    const form = clave.form;
    const requisito = (selector, valido) => form.querySelector(selector).dataset.cumple = String(valido);
    function comprobarClave() {
        const valor = clave.value;
        const longitud = [...valor].length;
        requisito('[data-clave-min]', longitud >= 12);
        requisito('[data-clave-max]', longitud > 0 && new TextEncoder().encode(valor).length <= 72);
        requisito('[data-clave-distinta]', longitud > 0 && valor !== form.elements.current_password.value);
        form.querySelector('[data-fortaleza]').value = [
            longitud >= 12, longitud >= 16, /[0-9]/.test(valor), /[^\p{L}\p{N}]/u.test(valor),
        ].filter(Boolean).length;
    }
    for (const mostrar of form.querySelectorAll('[data-mostrar-clave]')) {
        mostrar.addEventListener('click', () => {
            const campo = document.getElementById(mostrar.getAttribute('aria-controls'));
            const visible = campo.type === 'password';
            campo.type = visible ? 'text' : 'password';
            mostrar.setAttribute('aria-pressed', String(visible));
            mostrar.textContent = visible ? 'Ocultar' : 'Mostrar';
        });
    }
    form.addEventListener('input', comprobarClave);
    form.addEventListener('reset', () => setTimeout(comprobarClave));
}
for (const selector of document.querySelectorAll('[data-cambiar-consulta]')) {
    selector.addEventListener('change', () => {
        const url = new URL(selector.form.action);
        url.searchParams.set('tipo', selector.value);
        location.assign(url);
    });
}
