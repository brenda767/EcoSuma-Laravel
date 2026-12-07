const claveNueva = document.getElementById('eco-reset-password');
if (claveNueva) {
    const fortaleza = document.getElementById('eco-clave-fortaleza');
    const nivel = document.getElementById('eco-clave-nivel');
    fortaleza.hidden = false;
    claveNueva.addEventListener('input', () => {
        const clave = claveNueva.value;
        const excede = new TextEncoder().encode(clave).length > 72;
        claveNueva.setCustomValidity(excede ? 'La contraseña debe tener hasta 72 bytes.' : '');
        const diversidad = [/[a-z]/, /[A-Z]/, /[0-9]/, /[^a-zA-Z0-9]/].filter(regla => regla.test(clave)).length;
        const valor = clave.length >= 12 && !excede ? Math.min(4, diversidad + Number(clave.length >= 16)) : Number(Boolean(clave));
        fortaleza.value = valor;
        nivel.textContent = clave ? ['','Débil','Aceptable','Buena','Alta'][valor] : '';
    });
}

for (const boton of document.querySelectorAll('[data-visibilidad-clave]')) {
    boton.hidden = false;
    boton.addEventListener('click', () => {
        const campo = document.getElementById(boton.getAttribute('aria-controls'));
        const mostrar = campo.type === 'password';
        campo.type = mostrar ? 'text' : 'password';
        boton.setAttribute('aria-pressed', String(mostrar));
        boton.textContent = mostrar ? 'Ocultar' : 'Mostrar';
    });
}
