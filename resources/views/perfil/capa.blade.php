@switch($accesorio)
    @case('mochila')<path d="M79 66q0-8 9-8t9 8l3 23q0 9-9 10H80q-6-2-5-9Z" fill="#426957" stroke="#244738" stroke-width="1.7"/>
        <path d="M83 61v-3q4-6 8 0v4M88 78h11v11H88z" fill="#a8c99a" stroke="#244738" stroke-width="1.4"/>
        <path d="M91 77v4M84 66q6-6 11 0" fill="none" stroke="#f1db8e" stroke-width="1.7"/><path d="M79 70q4 1 5 5l2 16" fill="none" stroke="#b7d1b5" stroke-width="1.2" stroke-dasharray="1 1.6"/>@break
    @case('corona')<path d="M34 44q25-27 53 0" fill="none" stroke="#5d8f55" stroke-width="4"/><path d="m42 36 6-8 6 7 7-10 7 10 7-7 6 8" fill="none" stroke="#e9a4a8" stroke-width="6" stroke-linecap="round"/>@break
    @case('casco')<path d="M34 43q0-22 26-23 24 1 25 23z" fill="#f3cd71" stroke="#9e743a"/><path d="M36 43h52M60 22v14" stroke="#9e743a" stroke-width="3"/>@break
    @case('sol')<path d="M37 48h20v10q-10 7-20 0zm26 0h20v10q-10 7-20 0zm-6 4h6" fill="#294338" stroke="#18362a" stroke-width="2"/>@break
    @case('proteccion')<rect x="36" y="46" width="48" height="16" rx="7" fill="#a7d7dd" fill-opacity=".45" stroke="#3b818d" stroke-width="3"/>@break
    @case('overol')<path d="M43 79h6v13h22V79h6l3 22H41z" fill="#83a8b9" stroke="#4d7587"/><path d="M55 94h10v6H55z" fill="#437286"/>@break
    @case('bata')<path d="M38 83l13-7 9 9 9-9 13 7-4 19H42z" fill="#f8f5e9" stroke="#8aada0"/><path d="M60 85v15m5-8h9" stroke="#8aada0" stroke-width="2"/>@break
    @case('uniforme')<path d="M38 85l13-8 9 10 9-10 13 8-5 16H43z" fill="#628d75"/><path d="m57 92 3 4 8-8" fill="none" stroke="#d6ef9c" stroke-width="2"/>@break
    @case('capa')<path d="M47 72q13 5 26 0 8 4 13 14l11 16q-10 6-23 2l-14 4-14-4q-13 4-23-2l11-16q5-10 13-14Z" fill="#a279ae" stroke="#754d85" stroke-width="1.6"/>
        <path d="M38 89q-2 7-7 12m51-12q2 7 7 12M44 102l6-17m26 17-6-17" fill="none" stroke="#d6b4e1" stroke-width="1.45"/><path d="M28 100q16 2 24 4l8 3 8-3q12-2 24-4" fill="none" stroke="#70477c" stroke-width=".8" stroke-dasharray="1.2 1.3"/>@break
    @case('botella')<path d="M96 81h6v5l3 4v12H93V90l3-4z" fill="#78b9b9" stroke="#356d73"/>@break
    @case('pala')<path d="m22 101 11-19m-14 10 12 8-7 5z" fill="#a9c3ca" stroke="#526c77" stroke-width="2"/>@break
    @case('libro')<path d="M89 89q6-4 11 0 5-4 11 0v12q-7-2-11 1-5-3-11-1z" fill="#e8c781" stroke="#9a7846"/>@break
    @case('sombrero')
        <g class="eco-sombrero-general"><path d="M34 37h52l-3 5H34zM46 36l3-13h20l5 13" fill="#cfad70" stroke="#89673f" stroke-width="2"/></g>
        <g class="eco-sombrero-conejo"><path d="M37 40q8-2 14-1l5-8h8l5 8q8-1 14 1l3 5q-29 6-52 0z" fill="#cfad70" stroke="#89673f" stroke-width="1.6"/><path d="M56 38h8" stroke="#89673f" stroke-width="2"/></g>
        @break
    @case('bufanda')<path d="M39 74q20 10 42 0l-2 8-13 2 4 13h-8l-4-13-17-3z" fill="#a95360" stroke="#773c4b"/><path d="M42 79q16 7 31 2m-11 8 6-1m-5 6 6-1" fill="none" stroke="#e2a1a1" stroke-width="1.1" stroke-linecap="round"/>@break
    @case('guantes')<path d="M33 88q-8-5-10 3t10 8l6-4zM87 88q8-5 10 3t-10 8l-6-4z" fill="#efba5f" stroke="#94693c"/><path d="M24 91q4 1 8 5m64-5q-4 1-8 5" stroke="#ffe2a0" fill="none" stroke-width="1.3" stroke-linecap="round"/>@break
    @case('regadera')<path d="M15 87h17l-2 13H18ZM16 92 8 85l-2 2 8 8m16-4q10-6 10 1t-10 4" fill="#8199bb" stroke="#415777" stroke-width="1.6"/>@break
    @case('flor')<path d="M94 103V84" stroke="#3e704a" stroke-width="2"/><path d="M94 84c-10 6-13-5-6-7-6-6 3-11 6-5 4-6 12-1 7 5 7 3 2 12-7 7" fill="#e695a5"/><circle cx="94" cy="79" r="3" fill="#f3cd71"/>@break
    @case('chaleco')<path d="m41 81 9-5 10 9 10-9 9 5-4 19H45z" fill="#e6b85b" stroke="#825e2e"/><path d="M49 83v15m22-15v15" stroke="#fdf1c5" stroke-width="3"/>@break
    @case('contenedor')<path d="M92 89h16l-2 13H94zM91 88h18" fill="#438760" stroke="#27533f" stroke-width="2"/><path d="m97 95 3-3 3 3-3 4z" fill="#f2f7e9"/>@break
    @case('gorra')<path d="M36 42q2-18 24-19 16 1 23 19h15v5H35z" fill="#345749"/><path d="M53 32q9-5 14 0" fill="none" stroke="#a9c477" stroke-width="3"/>@break
    @case('lentes')<g fill="none" stroke="#244738" stroke-width="2.7"><rect x="38" y="47" width="19" height="14" rx="6"/><rect x="63" y="47" width="19" height="14" rx="6"/><path d="M57 53h6"/></g>@break
    @case('camiseta')<path d="M41 79 49 75l11 6 11-6 8 4 8 10-10 5-2 9H45l-2-9-10-5z" fill="#e9dbb5" stroke="#a99662"/>@break
    @case('bolsa')<path d="M18 78h18l4 23H15z" fill="#e2bd83"/><path d="M21 79q6-15 12 0" fill="none" stroke="#8b6132" stroke-width="2"/>@break
    @case('planta')<path d="M94 97V78m0 10q-13-2-13-14 12 1 13 14m0 5q15-5 14-16-14 6-14 16" fill="#72a461" stroke="#42754b" stroke-width="2" stroke-linejoin="round"/>
        <path d="M87 94h14l-2 10H89Z" fill="#bf805b" stroke="#895b42" stroke-width="1.5"/>@break
    @case('distintivo')<circle cx="68" cy="87" r="7" fill="#417850"/><path d="M65 90q0-6 7-6-1 6-7 6" fill="#eff7c9"/>@break
@endswitch
