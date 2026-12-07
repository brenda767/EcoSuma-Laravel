for (const chart of document.querySelectorAll('[data-eco-chart]')) {
    const output = chart.querySelector('output');
    for (const control of chart.querySelectorAll('[data-eco-chart-expand]')) {
        control.addEventListener('click', () => {
            const lista = control.previousElementSibling;
            const expandida = lista.toggleAttribute('data-expandida');
            control.setAttribute('aria-expanded', String(expandida));
            control.textContent = expandida ? 'Ver principales' : 'Ver ' + lista.children.length + ' categorías';
        });
    }
    chart.querySelector('[data-alternar-pastel]')?.addEventListener('click', ({ currentTarget: boton }) => {
        const barras = chart.toggleAttribute('data-mostrar-barras');
        boton.setAttribute('aria-pressed', String(barras));
        boton.textContent = barras ? 'Ver pastel' : 'Ver barras';
    });
    const mostrarValor = (event) => {
        const bar = event.target.closest('[data-chart-label]');
        if (!bar || !output) return;

        for (const button of chart.querySelectorAll('[data-chart-label]')) {
            button.setAttribute('aria-pressed', String(button === bar));
        }
        output.textContent = bar.dataset.chartLabel + ' · ' + new Intl.NumberFormat('es-MX').format(Number(bar.dataset.chartValue)) + (bar.dataset.chartUnit ? ' ' + bar.dataset.chartUnit : '');
    };
    chart.addEventListener('click', mostrarValor);
    chart.addEventListener('focusin', mostrarValor);
    chart.addEventListener('keydown', evento => {
        if (evento.target.matches('g[data-chart-label]') && ['Enter', ' '].includes(evento.key)) {
            evento.preventDefault();
            mostrarValor(evento);
        }
    });
}

for (const form of document.querySelectorAll('[data-eco-loading]')) {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type=submit], .eco-acciones button:not([type])');
        if (!button) return;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Procesando…';
    });
}
if (!matchMedia('(prefers-reduced-motion: reduce)').matches && !['no','reducido'].includes(document.documentElement.dataset.movimiento)) {
    const formato = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 3 });
    for (const dato of document.querySelectorAll('[data-metrica]')) {
        const valor = Number(dato.textContent.replaceAll(',', ''));
        if (!Number.isFinite(valor) || valor === 0) continue;
        const inicio = performance.now();
        const animar = (momento) => {
            const paso = Math.min(1, (momento - inicio) / 400);
            dato.textContent = formato.format(Number.isInteger(valor) ? Math.round(valor * paso) : valor * paso);
            if (paso < 1) requestAnimationFrame(animar);
        };
        requestAnimationFrame(animar);
    }
}
