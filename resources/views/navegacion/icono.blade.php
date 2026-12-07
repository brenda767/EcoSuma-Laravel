@php($trazos = [
    'menu'=>'M4 6h16M4 12h16M4 18h16', 'campana'=>'M18 9a6 6 0 0 0-12 0v5l-2 3h16l-2-3V9M10 21h4',
    'casa'=>'m3 11 9-8 9 8M5 10v10h14V10M10 20v-6h4v6', 'sede'=>'M3 20h18M5 20V9l7-5 7 5v11M9 20v-5h6v5',
    'hoja'=>'M20 4C9 3 4 7 5 14c1 6 13 8 15-10ZM4 21l10-10', 'libro'=>'M4 5h7l1 2 1-2h7v14h-7l-1 1-1-1H4ZM12 7v13',
    'bandera'=>'M5 21V4h13l-3 4 3 4H5', 'regalo'=>'M4 10h16v10H4zM3 7h18v3H3zM12 7v13M12 7c-8 0-6-7-2-3l2 3c8 0 6-7 2-3z',
    'canje'=>'M4 8h15l-3-3M20 16H5l3 3', 'tabla'=>'M4 20h16V4H4zM8 15v2M12 12v5M16 8v9', 'mapa'=>'M3 6l6-2 6 2 6-2v14l-6 2-6-2-6 2zM9 4v14m6-12v14',
    'caja'=>'m4 8 8-4 8 4v10l-8 3-8-3zM4 8l8 4 8-4M12 12v9', 'persona'=>'M16 8a4 4 0 1 0-8 0 4 4 0 0 0 8 0ZM4 20c0-7 16-7 16 0',
    'salir'=>'M10 5H4v14h6m3-7h8m-3-3 3 3-3 3',
    'buscar'=>'M16 10a6 6 0 1 1-12 0 6 6 0 0 1 12 0Zm-2 4 6 6',
    'reiniciar'=>'M4 8a8 8 0 1 1 0 8M4 4v5h5',
    'confirmar'=>'m5 12 4 4L19 6',
    'descargar'=>'M12 3v12m-4-4 4 4 4-4M4 16v5h16v-5',
    'llave'=>'M7 10V7a5 5 0 0 1 10 0v3M5 10h14v10H5zM12 14v2',
    'imagen'=>'M4 4h16v16H4zM4 16l5-5 4 4 2-2 5 5M15 8h.1',
    'calendario'=>'M4 6h16v14H4zM8 3v6m8-6v6M4 11h16', 'sol'=>'M12 2v2m0 16v2M2 12h2m16 0h2M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2M16 12a4 4 0 1 0-8 0 4 4 0 0 0 8 0',
    'luna'=>'M20 15.5A8 8 0 1 1 8.5 4 7 7 0 0 0 20 15.5Z', 'pantalla'=>'M3 4h18v13H3zM8 21h8m-4-4v4',
    'editar'=>'M4 20h5L20 9l-5-5L4 15v5Zm9-14 5 5',
])
<svg class="eco-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $trazos[$icono] }}"/></svg>
