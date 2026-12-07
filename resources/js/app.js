import '../css/interfaz.css';
import '../css/preferencias.css';
import '../css/interfaz-8f.css';
import '../css/interfaz-8g.css';
import '../css/interfaz-8h.css';
import '../css/mapas-centros.css';
import '../css/fase-10f.css';
import '../css/fase-10g.css';
import '../css/fase-10h.css';
import '../css/fase-10i.css';
import '../css/fase-10j.css';
import '../css/fase-10k.css';
import './navegacion';

if (document.querySelector('select:not([multiple]):not([data-eco-nativo])')) import('./selectores.js');
if (document.querySelector('[data-periodo], [data-personas], [data-selector], [data-imagen], [data-modal-materiales], [data-cerrar-revision], [data-aceptacion-filtros]')) import('./interfaz-8f');
if (document.querySelector('[data-eco-chart], [data-eco-loading], [data-metrica]')) import('./panel');
if (document.querySelector('#eco-reset-password, [data-visibilidad-clave]')) import('./acceso');

const mapas = [...document.querySelectorAll('[data-eco-mapa]')];
if (mapas.length) {
    const iniciarMapas = () => import('./mapas-centros.js').catch(() => {
        for (const mapa of mapas) {
            mapa.classList.remove('eco-mapa-pendiente');
            mapa.querySelector('[data-eco-mapa-estado]').textContent =
                'No se pudo iniciar el mapa. Puedes usar las coordenadas o consultar el listado.';
        }
    });
    if (!('IntersectionObserver' in window) || mapas.some(mapa => mapa.dataset.ecoMapa === 'selector')) {
        iniciarMapas();
    } else {
        const observador = new IntersectionObserver(entradas => {
            if (!entradas.some(entrada => entrada.isIntersecting)) return;
            observador.disconnect();
            iniciarMapas();
        }, { rootMargin: '240px' });
        for (const mapa of mapas) {
            mapa.classList.add('eco-mapa-pendiente');
            observador.observe(mapa);
        }
    }
}
