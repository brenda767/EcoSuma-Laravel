import '../css/ecopersonajes-10g.css';
import '../css/preferencias-privadas.css';

if (document.querySelector('[data-preferencias], [data-clave], [data-cambiar-consulta]')) import('./preferencias');
if (document.querySelector('[data-form-canje]')) import('./canjes');
if (document.querySelector('[data-lote], [data-entrega-ktor], [data-busqueda-titular]')) import('./entregas');
if (document.querySelector('[data-avisos], [data-probar-sonido]')) import('./notificaciones');
if (document.querySelector('[data-directorio-url]')) import('./directorio');
if (document.querySelector('[data-eco-personaje]')) import('./ecopersonaje');
