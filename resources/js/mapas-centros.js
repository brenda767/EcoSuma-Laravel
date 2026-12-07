import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import iconoUrl from 'leaflet/dist/images/marker-icon.png';
import iconoRetinaUrl from 'leaflet/dist/images/marker-icon-2x.png';
import sombraUrl from 'leaflet/dist/images/marker-shadow.png';

const icono = L.icon({
    iconUrl: iconoUrl, iconRetinaUrl: iconoRetinaUrl, shadowUrl: sombraUrl,
    iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41],
});

function popup(centro) {
    const contenido = document.createElement('div');
    const nombre = document.createElement('strong');
    nombre.textContent = centro.nombre;
    contenido.append(nombre);
    for (const detalle of [centro.direccion, centro.horario]) {
        if (!detalle) continue;
        const linea = document.createElement('p');
        linea.textContent = detalle;
        contenido.append(linea);
    }
    const vinculo = document.createElement('a');
    vinculo.href = centro.url;
    vinculo.textContent = 'Ver ficha del centro';
    contenido.append(vinculo);
    return contenido;
}

function ubicarVisitante(panel, mapa, centros, estado) {
    const boton = panel.querySelector('[data-eco-geolocalizar]');
    if (!boton) return;
    const formulario = document.querySelector('[data-eco-buscar-cercanos]');
    let marcador;
    boton.hidden = false;
    boton.addEventListener('click', () => {
        if (!window.isSecureContext || !navigator.geolocation) {
            estado.textContent = 'La ubicación automática no está disponible. Puedes buscar con tus coordenadas.';
            return;
        }
        boton.disabled = true;
        estado.textContent = 'Solicitando tu ubicación…';
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            const punto = L.latLng(coords.latitude, coords.longitude);
            marcador?.remove();
            marcador = L.circleMarker(punto, { radius: 9, color: '#0b56ba', fillOpacity: .8 }).addTo(mapa).bindTooltip('Tu ubicación');
            const resultado = centros.map(centro => ({
                centro, distancia: punto.distanceTo([centro.latitud, centro.longitud]),
            })).sort((a, b) => a.distancia - b.distancia);
            const cercano = resultado[0];
            if (cercano) {
                mapa.fitBounds([punto, [cercano.centro.latitud, cercano.centro.longitud]], { padding: [28, 28], maxZoom: 15 });
                estado.textContent = 'Centro más cercano: ' + cercano.centro.nombre + ' · ' +
                    new Intl.NumberFormat('es-MX', { maximumFractionDigits: 2 }).format(cercano.distancia / 1000) + ' km en línea recta.';
            } else {
                mapa.setView(punto, 13);
                estado.textContent = 'Ubicación localizada. No hay centros con coordenadas para comparar.';
            }
            if (formulario) {
                formulario.elements.latitud.value = coords.latitude.toFixed(7);
                formulario.elements.longitud.value = coords.longitude.toFixed(7);
            }
            boton.disabled = false;
        }, error => {
            boton.disabled = false;
            estado.textContent = error.code === 1
                ? 'No se concedió el permiso de ubicación. Puedes buscar con tus coordenadas.'
                : 'No se pudo obtener tu ubicación. Puedes reintentar o buscar con tus coordenadas.';
        }, { timeout: 12000, maximumAge: 60000 });
    });
}

function seleccionarUbicacion(panel, mapa, estado, centros) {
    const coordenadas = panel.closest('form').elements.coordenadas;
    const lugar = panel.querySelector('[data-eco-lugar]');
    const buscar = panel.querySelector('[data-eco-buscar-lugar]');
    const resultados = panel.querySelector('[data-eco-lugar-resultados]');
    const geolocalizar = panel.querySelector('[data-eco-ubicacion-actual]');
    panel.querySelector('[data-eco-mapa-herramientas]').hidden = false;
    const boton = panel.querySelector('[data-eco-mapa-centro]');
    const salida = panel.querySelector('[data-eco-punto]');
    const recentrar = panel.querySelector('[data-eco-centrar-punto]');
    const iconoEco = L.divIcon({
        className: 'eco-pin-centro', iconSize: [34, 42], iconAnchor: [17, 42],
        html: '<svg viewBox="0 0 34 42" aria-hidden="true"><path d="M17 1C8 1 1 8 1 17c0 10 16 24 16 24s16-14 16-24C33 8 26 1 17 1Z" fill="#215d43" stroke="#fff" stroke-width="2"/><path d="M10 23c0-9 5-13 15-13 0 10-5 14-13 14l-3 3" fill="none" stroke="#dcf0cb" stroke-width="2.5" stroke-linecap="round"/></svg>',
    });
    let marcador;

    function mostrar(punto, centrar = false) {
        salida.textContent = 'Coordenadas válidas · ' + coordenadas.value;
        salida.dataset.valido = 'si';
        recentrar.hidden = false;
        if (!marcador) {
            marcador = L.marker(punto, { icon: iconoEco, draggable: true, title: 'Ubicación del centro', alt: 'Ubicación del centro' }).addTo(mapa);
            marcador.on('dragend', () => elegir(marcador.getLatLng()));
        } else {
            marcador.setLatLng(punto);
        }
        if (centrar) mapa.setView(punto, 15);
    }

    function elegir(punto) {
        const ajustado = punto.wrap();
        coordenadas.value = ajustado.lat.toFixed(7) + ', ' + ajustado.lng.toFixed(7);
        mostrar(ajustado);
        estado.textContent = 'Ubicación seleccionada. Guarda el formulario para confirmar.';
    }

    function leer(centrar = false) {
        const valores = coordenadas.value.match(/^\s*([+-]?\d+(?:\.\d+)?)\s*,\s*([+-]?\d+(?:\.\d+)?)\s*$/);
        if (valores && Math.abs(Number(valores[1])) <= 90 && Math.abs(Number(valores[2])) <= 180) {
            mostrar([Number(valores[1]), Number(valores[2])], centrar);
        } else {
            marcador?.remove();
            marcador = null;
            salida.textContent = coordenadas.value.trim() ? 'Formato o rango inválido' : 'Sin seleccionar';
            salida.dataset.valido = 'no';
            recentrar.hidden = true;
        }
    }

    recentrar.addEventListener('click', () => { if (marcador) mapa.setView(marcador.getLatLng(), 15); });
    leer(true);
    coordenadas.addEventListener('input', () => leer());
    coordenadas.addEventListener('change', () => leer(true));
    const normaliza = texto => texto.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');
    buscar.addEventListener('click', () => {
        const texto = normaliza(lugar.value.trim());
        const coincidencias = texto.length < 2 ? [] : centros.filter(centro =>
            normaliza([centro.nombre, centro.direccion, centro.colonia].join(' ')).includes(texto)).slice(0, 12);
        resultados.replaceChildren();
        for (const centro of coincidencias) {
            const fila = document.createElement('li');
            const botonLugar = document.createElement('button');
            botonLugar.className = 'eco-button-secondary';
            botonLugar.type = 'button';
            botonLugar.textContent = [centro.nombre, centro.direccion, centro.colonia].filter(Boolean).join(' · ');
            botonLugar.addEventListener('click', () => {
                const punto = L.latLng(Number(centro.latitud), Number(centro.longitud));
                elegir(punto);
                mapa.setView(punto, 15);
            });
            fila.append(botonLugar);
            resultados.append(fila);
        }
        resultados.hidden = !coincidencias.length;
        estado.textContent = coincidencias.length ? 'Selecciona una coincidencia del catálogo de centros.' :
            'No encontramos coincidencias en el catálogo. Usa el mapa o escribe las coordenadas.';
    });
    lugar.addEventListener('keydown', evento => {
        if (evento.key === 'Enter') {
            evento.preventDefault();
            buscar.click();
        }
    });
    geolocalizar.hidden = !navigator.geolocation;
    geolocalizar.addEventListener('click', () => {
        geolocalizar.disabled = true;
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            geolocalizar.disabled = false;
            const punto = L.latLng(coords.latitude, coords.longitude);
            elegir(punto);
            mapa.setView(punto, 15);
        }, () => {
            geolocalizar.disabled = false;
            estado.textContent = 'No pudimos obtener tu ubicación. Usa el mapa o introduce las coordenadas.';
        }, { timeout: 10000 });
    });
    mapa.on('click', ({ latlng }) => elegir(latlng));
    boton.hidden = false;
    boton.addEventListener('click', () => elegir(mapa.getCenter()));
}

for (const panel of document.querySelectorAll('[data-eco-mapa]')) {
    const lienzo = panel.querySelector('[data-eco-mapa-lienzo]');
    const estado = panel.querySelector('[data-eco-mapa-estado]');
    const centros = JSON.parse(panel.querySelector('[data-eco-mapa-centros]').textContent);
    const selector = panel.dataset.ecoMapa === 'selector';
    lienzo.hidden = false;
    panel.classList.remove('eco-mapa-pendiente');
    const mapa = L.map(lienzo, { scrollWheelZoom: false }).setView([0, 0], 2);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).on('tileerror', () => {
        if (!panel.querySelector('[data-eco-mapa-error]')) {
            const aviso = document.createElement('p');
            aviso.dataset.ecoMapaError = '';
            aviso.textContent = 'No se pudo cargar parte del mapa base.';
            estado.after(aviso);
        }
    }).addTo(mapa);
    const posiciones = centros.map(centro => [centro.latitud, centro.longitud]);
    if (posiciones.length) mapa.fitBounds(posiciones, { padding: [24, 24], maxZoom: 14 });
    if (selector) {
        seleccionarUbicacion(panel, mapa, estado, centros);
    } else {
        for (const centro of centros) {
            L.marker([centro.latitud, centro.longitud], { icon: icono, title: centro.nombre, alt: centro.nombre })
                .addTo(mapa).bindPopup(popup(centro));
        }
        ubicarVisitante(panel, mapa, centros, estado);
    }
}
