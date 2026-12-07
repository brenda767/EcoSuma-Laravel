@php
    [$colorPrenda, $borde, $detallePrenda] = match ($accesorio) {
        'overol' => ['#83a8b9', '#4d7587', 'M51 80v11h18V80m-15 14h12v7H54z'],
        'bata' => ['#f8f5e9', '#76968a', 'm51 77 9 12 9-12m-9 12v14m4-11h6'],
        'uniforme' => ['#628d75', '#345749', 'm53 79 7 7 7-7m-11 14 3 3 6-6'],
        'chaleco' => ['#e6b85b', '#825e2e', 'M52 79l-2 13m18-13 2 13m-10-7v16'],
        default => ['#e9dbb5', '#a99662', 'M51 79q9 7 18 0'],
    };
    // Cada manga se dibuja en relación con la extremidad de su especie.
    $mangas = [
        'tortuga' => 'M45 79q-9-2-12 6l7 4 6-5m29-5q8-2 12 6l-7 4-6-5',
        'mapache' => 'M46 77q-8 1-14 11l6 5 9-9m27-7q8 1 13 11l-6 5-8-9',
        'zorro' => 'M48 77q-10 1-15 10l8 5 7-9m24-6q10 1 15 10l-8 5-7-9',
        'ajolote' => 'M49 77q-5 5-8 11l6 3 5-8m16-7q6 3 9 9l-5 4-5-7',
        'conejo' => 'M48 79q-8 1-14 11l7 4 8-8m23-7q8 1 14 11l-7 4-8-8',
        'oso' => 'M44 77q-10 0-15 11l8 5 9-9m30-7q10 0 15 11l-8 5-9-9',
        'panda' => 'M45 77q-9 2-16 12l8 4 9-9m29-7q9 2 16 12l-8 4-9-9',
        'abeja' => 'M51 76q-5 1-8 6l3 4 5-4m18-6q5 1 8 6l-3 4-5-4',
        'buho' => 'M49 78q-5 2-8 6l3 3 5-4m22-5q5 2 8 6l-3 3-5-4',
        'capibara' => 'M47 80q-9 3-15 11l7 4 9-9m27-7q8 2 13 11l-7 5-7-9',
        'ardilla' => 'M52 78q-10 2-14 11l6 4 6-8m19-7q6 2 10 9l-6 4-5-7',
        'rana' => 'M47 80q-9 0-15 9l7 5 8-7m26-7q9 0 15 9l-7 5-8-7',
    ];
    $siluetas = [
        'tortuga' => 'M44 77q6-5 11-3 5 5 10 0 6-2 11 3l3 7-5 3 3 10q-17 12-34 0l3-10-5-3z',
        'mapache' => 'M45 77q6-6 15-6t15 6l7 16q-9 12-22 12t-22-12z',
        'zorro' => 'M46 77q14 5 28 0l8 19q-9 10-22 10t-22-10z',
        'ajolote' => 'M48 75q18-5 27 5 6 8 0 17-7 8-24 7l-6-4q5-10 3-25z',
        'conejo' => 'M47 78q13-10 26 0l6 14q3 13-19 13t-19-13z',
        'oso' => 'M42 77q18-10 36 0l10 18q-9 13-28 13T32 95z',
        'panda' => 'M43 76q17-9 34 0l8 17q4 14-25 14T35 93z',
        'abeja' => 'M49 75q12-7 22 0l4 13-5 12-10 5-10-5-5-12z',
        'buho' => 'M48 76q12-7 24 0l8 13q-4 16-20 19-16-3-20-19z',
        'capibara' => 'M46 79q19-12 32 1l7 10-2 11q-21 10-44-1z',
        'ardilla' => 'M51 78l9-7 9 7q7 7 7 16l4 7q-17 10-40 0l4-7q0-9 7-16z',
        'rana' => 'M46 79q14-10 28 0l9 14-5 9q-7 4-18 4t-18-4l-5-9z',
    ];
@endphp
@foreach($vistaPrevia ? $siluetas : array_intersect_key($siluetas, [$animal => true]) as $especiePrenda => $contorno)
    <g data-ropa-especie="{{ $especiePrenda }}" @if($animal !== $especiePrenda) hidden @endif>
        @if(in_array($accesorio, ['camiseta','bata','uniforme'], true))
            <path d="{{ $mangas[$especiePrenda] }}" fill="{{ $colorPrenda }}" stroke="{{ $borde }}" stroke-width="1.25" stroke-linejoin="round"/>
        @endif
        <path d="{{ $contorno }}" fill="{{ $colorPrenda }}" stroke="{{ $borde }}" stroke-width="1.3"/>
        @if($especiePrenda === 'tortuga')
            <path d="{{ $detallePrenda }} M47 96q13 7 26 0" fill="none" stroke="{{ $borde }}" stroke-width="1.15"/>
        @else
            <path d="{{ $detallePrenda }}" fill="none" stroke="{{ $borde }}" stroke-width="1.4" stroke-linecap="round"/>
            @if(in_array($accesorio, ['bata','chaleco','uniforme'], true))
                <path d="M65 94h5l-.7 4h-3.6z" fill="{{ $colorPrenda }}" stroke="{{ $borde }}" stroke-width=".9" stroke-linejoin="round"/>
            @endif
            @if(!in_array($especiePrenda, ['abeja','buho','ajolote'], true))
                <path d="M47 95q12 6 26 0" fill="none" stroke="{{ $borde }}" stroke-width=".6" stroke-dasharray="1.3 1.4" opacity=".7"/>
            @endif
        @endif
        @if(in_array($accesorio, ['bata','uniforme','chaleco'], true))
            <path fill="{{ $borde }}" d="M58 91a1 1 0 1 0 2 0 1 1 0 0 0-2 0m0 5a1 1 0 1 0 2 0 1 1 0 0 0-2 0"/>
        @endif
    </g>
@endforeach
