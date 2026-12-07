@php
    $animal = $preferencias['animal'] ?? 'tortuga';
    $seleccion = \App\Http\Controllers\PerfilEcoSumaController::paraMostrar($preferencias)['accesorios'];
    $colores = ['tortuga'=>'#80aa70','mapache'=>'#9aa6a1','zorro'=>'#d57942','ajolote'=>'#e79aab','conejo'=>'#ccb58e','oso'=>'#ad7956',
        'panda'=>'#f0ece0','abeja'=>'#edbc52','buho'=>'#b68462','capibara'=>'#b7825f','ardilla'=>'#bd6840','rana'=>'#82a865'];
@endphp
<svg viewBox="0 0 120 120" class="eco-personaje" role="img" aria-label="EcoPersonaje {{ $animal }}" data-fondo="{{ $preferencias['fondo'] ?? 'bosque' }}" data-color="{{ $preferencias['color'] ?? 'natural' }}" data-animo="{{ $animo ?? 'reposo' }}" data-movimientos="{{ ($preferencias['movimientos'] ?? true) ? 'si' : 'no' }}">
    <circle cx="60" cy="60" r="57" class="eco-avatar-fondo"/>
    <path d="M9 86q16-8 27 0m49-63q12-4 18 8M17 39q3-10 11-15" fill="none" stroke="#fff" stroke-width="2" opacity=".7"/>
    <ellipse cx="61" cy="103" rx="33" ry="5" fill="#174a36" opacity=".12"/>
    <path class="eco-personaje-entorno" d="M10 90q21-27 38-9 19-29 38-9 12-3 24 19" fill="#a8c99a" opacity=".42"/>
    <g class="eco-paisaje-mascota eco-paisaje-bosque" fill="#639363" opacity=".4">
        <path d="M15 85l13-46 13 46H15Zm69 0 12-43 14 43H84Z"/><path d="M27 83v10m69-10v10" stroke="#526546" stroke-width="3"/>
    </g>
    <g class="eco-paisaje-mascota eco-paisaje-jardin" stroke="#628b55" stroke-width="2">
        <path d="M25 97V77m-7 15 7 3 8-6m62 8V76" fill="none"/><circle cx="25" cy="77" r="5" fill="#e59eae"/><circle cx="95" cy="77" r="5" fill="#eacb73"/>
    </g>
    <g class="eco-paisaje-mascota eco-paisaje-huerto" fill="#a27b52" opacity=".6"><path d="M12 89h35l-8 11H18Zm59 0h36l-7 11H79Z"/><path d="M23 89v-9m7 9V77m54 12V78m9 11v-9" stroke="#477344" stroke-width="3"/></g>
    <g class="eco-paisaje-mascota eco-paisaje-natural" fill="#96bca0" opacity=".65"><path d="M5 85 33 43l18 36 25-25 27 33H5Z"/><circle cx="91" cy="34" r="9" fill="#f1cf72"/></g>
    <path class="eco-personaje-destellos" d="m22 44 3-6 3 6-3 6zM95 40l3-6 3 6-3 6zm-3 35 3-6 3 6-3 6z" fill="#d99a35"/>
    <g class="eco-avatar-rig">
    @foreach(['mochila','capa'] as $accesorio)
        @if($vistaPrevia || in_array($accesorio, $seleccion, true))
            <g data-accesorio="{{ $accesorio }}" data-anclaje="espalda" @if(!in_array($accesorio, $seleccion, true)) hidden @endif>
                @include('perfil.capa')
            </g>
        @endif
    @endforeach
    @foreach($colores as $especie => $color)
        @if($vistaPrevia || $animal === $especie)
            <g data-animal="{{ $especie }}" fill="{{ $color }}" stroke="#564939" stroke-width="1.1" stroke-linejoin="round" @if($animal !== $especie) hidden @endif>
                @php
                    [$cuerpo, $cara, $pecho] = match($especie) {
                        'tortuga'=>['M31 86c10-18 42-19 58 0l-8 12H39Z','M33 55c0-16 12-27 27-27s27 11 27 27c0 13-13 22-27 22S33 68 33 55Z','#b5d47a'],
                        'mapache'=>['M39 83q8-15 21-13 17 0 22 15l4 13q-7 12-26 11-18 0-26-11Z','M29 52q6-23 31-23 22 0 31 23l-4 11q-9 14-27 16-18-2-27-16Z','#cbd9ce'],
                        'zorro'=>['M44 76q16 4 30 0l9 21q-8 11-23 11T38 97Z','M28 46q14 0 22-12l10-3 10 3q8 12 22 12-2 17-15 23L60 78 43 69Q30 63 28 46Z','#f4d2ab'],
                        'ajolote'=>['M45 73c24-5 38 6 34 19-4 16-26 16-45 12 10-5 8-18 11-31Z','M27 56c0-14 14-25 33-25s33 11 33 25-15 19-33 19-33-5-33-19Z','#f9cace'],
                        'conejo'=>['M40 90c2-14 8-19 20-19s18 6 20 19c5 14-4 18-20 18s-25-4-20-18Z','M34 54c0-15 12-25 26-25s26 10 26 25c3 14-7 23-26 23s-29-9-26-23Z','#f4e5c7'],
                        'oso'=>['M37 80q7-10 23-10t23 10l7 16q-7 13-30 13T30 96Z','M30 55c0-18 13-26 30-26s30 8 30 26-12 25-30 25-30-7-30-25Z','#ebbb8f'],
                        'panda'=>['M35 85c1-10 11-16 25-16s24 6 25 16c10 17 0 24-25 24s-35-7-25-24Z','M30 54c0-16 14-26 30-26s30 10 30 26-13 25-30 25-30-9-30-25Z','#fff2d8'],
                        'abeja'=>['M38 79q10-10 22-10 13 0 22 10 9 15-9 24l-13 5-13-5q-18-9-9-24Z','M32 54c0-12 12-24 28-24s28 12 28 24-11 21-28 21-28-9-28-21Z','#f5d775'],
                        'buho'=>['M41 77q8-6 19-6t19 6l8 12q-6 19-27 21-21-2-27-21Z','M32 56c-4-17 11-25 28-25s32 8 28 25c-2 14-12 22-28 22S34 70 32 56Z','#e9bd87'],
                        'capibara'=>['M38 88c3-11 8-17 22-17 15 0 27 7 27 18l-2 13q-24 12-48-1Z','M34 49q0-17 26-18 18 0 21 13l10 11q2 16-14 20-22 4-34-6-9-6-9-20Z','#e6b48a'],
                        'ardilla'=>['M43 93q-1-15 17-24 18 9 17 24l5 8q-14 9-22 8-9 1-22-8Z','M30 54q2-20 30-25 28 5 30 25 1 18-19 21H49Q29 72 30 54Z','#efbd8c'],
                        'rana'=>['M37 87q4-17 23-17 18 0 23 17 10 2 13 16-16-6-25 4H49q-9-10-25-4 3-13 13-16Z','M27 57q0-19 17-23 8-2 16 4 8-6 16-4 17 4 17 23 0 20-33 20T27 57Z','#c6d980'],
                    };
                @endphp
                <g class="eco-extremidades" stroke-linecap="round">
                    <path class="eco-pata-saludo" d="M42 76q-13 2-13 15 5 5 14-6"/>
                    <path d="M78 76q12 2 13 15-5 5-14-6M46 95q-11 5-5 10 8 4 18-6m3 0q10 10 18 6 6-5-5-10"/>
                </g>
                <path d="{{ $cuerpo }}" class="eco-animal-torso"/>
                <path d="M50 80c4-4 16-4 20 0s6 15-1 18c-5 3-13 3-18 0-7-3-5-14-1-18Z" fill="{{ $pecho }}" stroke="none" opacity=".68"/>
                @switch($especie)
                    @case('tortuga')<ellipse cx="61" cy="84" rx="26" ry="21" fill="#4d784f"/><path d="m49 84 12-11 12 11-12 11z" stroke="#a4c580" stroke-width="2"/>@break
                    @case('mapache')<path class="eco-avatar-cola" d="M76 89q24-24 32-13-4 25-32 22" fill="#636d66"/><g class="eco-avatar-orejas"><circle cx="38" cy="38" r="10"/><circle cx="82" cy="38" r="10"/></g>@break
                    @case('zorro')<path d="m36 47-2-25 24 17m26 8 2-25-24 17"/><path class="eco-avatar-cola" d="M76 81q26-19 31-4-6 19-26 23"/><path d="m39 32 2 13 10-5m31-8-2 13-10-5" fill="#f6d6bd"/>@break
                    @case('ajolote')<g class="eco-apendice" stroke="#c25d84" stroke-width="5" stroke-linecap="round"><path d="m38 50-18-9m15 16-17-1m20 8-15 9m59-23 18-9m-15 16 17-1m-20 8 15 9"/></g>@break
                    @case('conejo')<g class="eco-avatar-orejas"><ellipse cx="47" cy="33" rx="8" ry="21" transform="rotate(-12 47 33)"/><ellipse cx="73" cy="33" rx="8" ry="21" transform="rotate(12 73 33)"/><ellipse cx="47" cy="29" rx="3" ry="12" fill="#e6aa9c"/><ellipse cx="73" cy="29" rx="3" ry="12" fill="#e6aa9c"/></g>@break
                    @case('oso')<circle cx="37" cy="39" r="11"/><circle cx="83" cy="39" r="11"/><circle cx="37" cy="39" r="5" fill="#d3a37a"/><circle cx="83" cy="39" r="5" fill="#d3a37a"/>@break
                    @case('panda')<circle cx="37" cy="36" r="11" fill="#344041"/><circle cx="83" cy="36" r="11" fill="#344041"/><path d="M42 76q16 10 36 0l6 14q-20 10-49 0z" fill="#344041"/>@break
                    @case('abeja')<path class="eco-apendice eco-avatar-alas" d="M48 86C11 85 20 48 43 67l8 15m21 4c37-1 28-38 5-19l-8 15" fill="#daedf1"/><path d="M49 42q0-13-11-17m33 17q0-13 11-17" fill="none" stroke="#4a392c" stroke-width="2.8"/><circle cx="38" cy="24" r="3" fill="#4a392c"/><circle cx="82" cy="24" r="3" fill="#4a392c"/>@break
                    @case('buho')<path d="m36 45-3-18 22 13m30 5 3-18-22 13"/><path class="eco-avatar-alas" d="M45 72q-17 3-15 21 11 4 18-9m25-12q19 3 17 21-10 4-18-9" fill="#775140"/>@break
                    @case('capibara')<path d="M39 43q-12-14-3-20 11-3 14 15m27 5q10-15 3-19-10-2-14 14" fill="#965e47"/>@break
                    @case('ardilla')<path class="eco-apendice eco-avatar-cola" d="M74 96c6-19 8-44 27-43 20 3 8 39-21 47" fill="#a65336"/><path d="m37 45 1-21 16 16m29 5-1-21-16 16" fill="#bd6840"/><path d="M89 86q16-14 13-23" fill="none" stroke="#e3a572" stroke-width="2"/>@break
                    @case('rana')<path d="M32 51q-6-18 6-21 10-3 15 12m14 0q7-16 17-12 12 6 5 21"/><path d="M38 90q-8 2-10 11l23-1m31-10q9 2 10 11l-23-1" stroke="#64804d" stroke-width="2"/>@break
                @endswitch
                @if($especie === 'abeja')<path d="M39 81q21 8 42 0m-39 12q16 6 36 0" fill="none" stroke="#4a392c" stroke-width="4"/>@endif
                <g class="eco-avatar-cabeza">
                <path d="{{ $cara }}" class="eco-animal-cara"/>
                <path d="{{ match ($especie) {
                    'tortuga' => 'M36 58q2 11 15 14m33-14q-2 11-15 14',
                    'mapache' => 'M34 62l8 5m43-5-8 5',
                    'zorro' => 'M32 49q5 13 15 16m41-16q-5 13-15 16',
                    'ajolote' => 'M33 62q8 10 20 10m34-10q-8 10-20 10',
                    'conejo' => 'M37 58q2 13 13 15m33-15q-2 13-13 15',
                    'oso' => 'M36 49q-4 13 7 21m41-21q4 13-7 21',
                    'panda' => 'M34 59q1 11 12 15m40-15q-1 11-12 15',
                    'abeja' => 'M36 57q4 13 16 15m32-15q-4 13-16 15',
                    'buho' => 'm38 62 3 4 3-4m32 0 3 4 3-4',
                    'capibara' => 'M37 53q2 13 12 18m27-1 6-4',
                    'ardilla' => 'M34 52q-1 13 10 18m42-18q1 13-10 18',
                    default => 'M33 60q4 10 16 14m38-14q-4 10-16 14',
                } }}" fill="none" stroke="currentColor" stroke-opacity=".17" stroke-width="2.6" stroke-linecap="round"/>
                @if(in_array($especie, ['ajolote','rana','tortuga'], true))
                    <g fill="#765447" stroke="none" opacity=".42"><circle cx="39" cy="58" r="1.2"/><circle cx="42" cy="56" r="1"/><circle cx="80" cy="58" r="1.2"/><circle cx="77" cy="56" r="1"/></g>
                @elseif(in_array($especie, ['conejo','mapache','ardilla','zorro'], true))
                    <path d="M57 61q3-2 6 0l-3 2zM37 62l-5-2m5 5-5 1m51-4 5-2m-5 5 5 1" fill="#785642" stroke="#785642" stroke-width=".9" stroke-linecap="round"/>
                @endif
                <path d="M40 44q17-12 33-4" fill="none" stroke="#fff" stroke-width="2" opacity=".4"/>
                @if($especie === 'panda')<ellipse cx="48" cy="54" rx="9" ry="11" transform="rotate(18 48 54)" fill="#344041"/><ellipse cx="72" cy="54" rx="9" ry="11" transform="rotate(-18 72 54)" fill="#344041"/>@endif
                @if($especie === 'buho')<path d="M34 57c-4-17 18-23 26-10 8-13 30-7 26 10-7 15-21 14-26 10-5 4-19 5-26-10Z" fill="#f4d8a9"/><path d="m56 62 4 7 4-7z" fill="#d29638"/>@endif
                @if(in_array($especie,['capibara','ardilla','rana'],true))<path d="M43 66q17-7 34 0-4 12-17 12-13 0-17-12" fill="#f0d0a0" opacity=".75"/>@endif
                @if($especie === 'mapache')<path d="M35 51q15-12 25 3 12-15 25-3-4 16-25 10-21 6-25-10" fill="#45554e"/>@endif
                @if(in_array($especie, ['oso','zorro','conejo'], true))<ellipse cx="60" cy="64" rx="18" ry="10" fill="#f4dfc6"/>@endif
                <g class="eco-avatar-ojos" stroke="none">
                    <ellipse cx="48" cy="54" rx="{{ in_array($especie, ['buho','abeja','rana'], true) ? 4.8 : 4.05 }}" ry="{{ in_array($especie, ['capibara','oso'], true) ? 5.2 : 5.9 }}" fill="#173c2a"/><ellipse cx="72" cy="54" rx="{{ in_array($especie, ['buho','abeja','rana'], true) ? 4.8 : 4.05 }}" ry="{{ in_array($especie, ['capibara','oso'], true) ? 5.2 : 5.9 }}" fill="#173c2a"/>
                    <circle cx="49" cy="52" r="1.65" fill="#fff"/><circle cx="73" cy="52" r="1.65" fill="#fff"/>
                </g>
                <path d="M36 62q3-3 7 0m34 0q4-3 7 0" fill="none" stroke="#f6a697" stroke-width="2.2" stroke-linecap="round"/>
                <path class="eco-personaje-sonrisa" d="M55 64q5 6 10 0" fill="none" stroke="#173c2a" stroke-width="2" stroke-linecap="round"/>
                <path class="eco-personaje-pensativo" d="M55 67q5-2 10-1" fill="none" stroke="#173c2a" stroke-width="2" stroke-linecap="round"/>
                <path class="eco-personaje-preocupado" d="M54 68q6-6 12 0" fill="none" stroke="#173c2a" stroke-width="2" stroke-linecap="round"/>
                </g>
            </g>
        @endif
    @endforeach
    @foreach(['sombrero','gorra','corona','casco','lentes','sol','proteccion','camiseta','overol','bata','uniforme','chaleco','bufanda','guantes','bolsa','regadera','contenedor','planta','flor','botella','pala','libro','distintivo'] as $accesorio)
        @if($vistaPrevia || in_array($accesorio, $seleccion, true))
            @php($uneCabeza = in_array($accesorio, ['sombrero','gorra','corona','casco','lentes','sol','proteccion'], true))
            @if($uneCabeza)<g class="eco-avatar-cabeza">@endif
            <g data-accesorio="{{ $accesorio }}" data-anclaje="{{ match(true) {
                in_array($accesorio,['sombrero','gorra','corona','casco'],true) => 'cabeza',
                in_array($accesorio,['lentes','sol','proteccion'],true) => 'rostro',
                in_array($accesorio,['camiseta','overol','bata','uniforme','chaleco','bufanda','distintivo'],true) => 'ropa',
                in_array($accesorio,['bolsa','regadera','pala'],true) => 'mano-izquierda',
                in_array($accesorio,['botella','libro','planta','flor','contenedor'],true) => 'mano-derecha',
                'guantes' === $accesorio => 'brazos',
                default => 'ropa',
            } }}" @if(!in_array($accesorio, $seleccion, true)) hidden @endif>
                @if(in_array($accesorio, ['overol','bata','uniforme','chaleco','camiseta'], true))
                    @include('perfil.ropa-especie')
                @else
                    @include('perfil.capa')
                @endif
                @if($accesorio === 'regadera')<path class="eco-avatar-efecto eco-avatar-gotas" d="m8 91-2 3m6-1-2 4m-2 0-2 3" fill="none" stroke="#478da8" stroke-width="1.5" stroke-linecap="round"/>@endif
                @if($accesorio === 'contenedor')<path class="eco-avatar-efecto eco-avatar-reciclaje" d="m100 83 4-6m0 2 3-3m-9 2 1-4" fill="none" stroke="#4f8d55" stroke-width="1.5" stroke-linecap="round"/>@endif
            </g>
            @if($uneCabeza)</g>@endif
        @endif
    @endforeach
    </g>
</svg>
