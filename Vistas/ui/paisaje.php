<svg class="paisaje" viewBox="0 0 640 390" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
<defs>
 <linearGradient id="cielo" x2="0" y2="1"><stop stop-color="var(--cielo)" stop-opacity="0"/><stop offset="1" stop-color="var(--horizonte)"/></linearGradient>
 <linearGradient id="vidrio" x2=".8" y2="1"><stop stop-color="var(--vidrio)"/><stop offset="1" stop-color="var(--reflejo)"/></linearGradient>
 <linearGradient id="muro"><stop stop-color="var(--fachada)"/><stop offset="1" stop-color="var(--pared)"/></linearGradient>
 <g id="arbol"><path d="M-22 0C-58-14-29-104 2-113 28-110 56-18 21-2Q3 8-22 0" fill="currentColor"/><path d="M1 32V-78m0 45 18-21M1-15l-17-24" fill="none" stroke="var(--ramas)" stroke-width="3" stroke-linecap="round"/></g>
 <g id="piso"><path d="M0 0h178v34H0z" fill="url(#vidrio)"/><path d="M28 0v34M58 0v34M88 0v34M118 0v34M148 0v34" stroke="var(--marcos)" stroke-width="3"/><path d="M0 1h178" stroke="var(--alero)" stroke-width="5"/></g>
 <g id="ala"><use href="#piso"/><use href="#piso" y="50"/><use href="#piso" y="100"/></g>
 <path id="ave" d="M0 0Q9-1 15 7Q18-1 30-3" fill="none" stroke="#537eaf" stroke-width="2.6" stroke-linecap="round"/>
</defs>
<path fill="url(#cielo)" d="M0 0h640v390H0z"/>
<circle class="diurno" cx="490" cy="98" r="62" fill="#ffd19c"/>
<g class="nocturno" fill="#e0efff">
 <circle cx="492" cy="83" r="61" opacity=".055"/>
 <circle cx="492" cy="83" r="49" opacity=".09"/>
 <path d="M499 46a38 38 0 1 0 30 49 34 34 0 0 1-30-49"/>
 <path class="estrellas-izquierda" d="M148 52l2 8 8 2-8 2-2 8-2-8-8-2 8-2z"/><path d="M391 27l2 7 7 2-7 2-2 7-2-7-7-2 7-2zM583 89l2 7 7 2-7 2-2 7-2-7-7-2 7-2z"/>
 <g class="estrellas-izquierda"><circle cx="201" cy="30" r="2"/><circle cx="66" cy="68" r="2.5"/></g><circle cx="174" cy="123" r="2"/>
 <circle cx="342" cy="32" r="1.8"/><circle cx="429" cy="70" r="2.4"/><circle cx="560" cy="31" r="2"/>
 <circle cx="593" cy="63" r="1.8"/><circle cx="305" cy="7" r="1.9"/><circle cx="524" cy="139" r="2"/>
</g>
<g fill="var(--nubes)" opacity=".85"><path d="M384 112q6-13 29-10 21-44 60-14 23 0 27 24z"/><path d="M38 123q4-13 26-11 22-39 52-6 24-2 30 17z"/></g>
<g class="diurno"><use href="#ave" x="142" y="67"/><use href="#ave" x="185" y="42" transform="scale(.82)"/><use href="#ave" x="214" y="60"/></g>
<path d="M0 226Q106 138 195 184T398 207Q468 206 532 163T640 140V390H0" fill="var(--colina)"/>
<path d="M0 157Q61 177 115 225T318 249Q526 153 640 238V390H0" fill="var(--valle)"/>
<path d="M0 308l640-49v131H0" fill="var(--plaza)"/>
<use href="#arbol" x="550" y="257" color="var(--arbol)"/><use href="#arbol" x="106" y="264" color="var(--arbol-claro)"/>
<path fill="var(--techo)" d="M81 217l72-28h341l46 17v103H81z"/>
<path d="M96 208h410v101H96z" fill="url(#muro)"/>
<use href="#piso" transform="translate(114 222) scale(.8)"/><use href="#piso" transform="translate(114 264) scale(.8)"/>
<use href="#piso" transform="translate(362 222) scale(.72)"/><use href="#piso" transform="translate(362 264) scale(.72)"/>
<path d="M92 208h425v-9H92z" fill="var(--cornisa)"/>
<path d="M204 96l122-20 69 25v211H204z" fill="var(--sombra)"/>
<path d="M194 96l132-21v239H194z" fill="url(#muro)"/>
<path d="M186 88l140-23 76 27v10l-76-27-140 23z" fill="var(--nubes)"/>
<path d="M326 65v10l76 27V92z" fill="var(--borde-techo)"/>
<path class="cruz-edificio" d="M249 102h18v14h14v18h-14v14h-18v-14h-14v-18h14z" fill="var(--cruz)"/>
<use href="#ala" transform="translate(209 162) scale(.58 .69)"/><use href="#ala" transform="matrix(.23 .045 0 .75 339 129)"/>
<path d="M187 261h153v53H187z" fill="var(--entrada)"/><path d="M215 265h94v49h-94z" fill="url(#vidrio)"/>
<path d="M241 265v49m20-49v49m22-49v49" stroke="var(--marcos)" stroke-width="3"/>
<path d="M172 252h175v11H172z" fill="var(--marquesina)"/><path d="M347 252l42 6v7l-42-2z" fill="var(--lateral-marquesina)"/>
<path d="M166 314h224l9 5H156z" fill="var(--escalon)"/><path d="M192 320h143l149 70H55z" fill="var(--camino)"/>
<path d="M0 313Q85 289 172 312T0 390M345 320q98-39 295-13v83H443" fill="var(--parque)"/>
<use href="#arbol" x="61" y="276" transform="translate(-12 -117) scale(1.45)" color="var(--pino)"/>
<use href="#arbol" x="134" y="290" color="var(--pino-claro)"/><use href="#arbol" x="475" y="295" color="var(--pino-medio)"/>
<use href="#arbol" transform="translate(581 274) scale(1.55)" color="var(--pino-oscuro)"/>
<path d="M0 296q39-39 84 2 25-15 48 12 35-13 58 8Q88 335 27 390H0M640 272q-57-22-90 27-44-35-83 2-61-17-89 15 109 15 167 74h95" fill="var(--arbustos)"/>
<path d="M0 325q56-8 105 16l-73 49H0M640 301q-50-18-84 26-41-18-77 2 53 16 86 61h75" fill="var(--hojas)"/>
<path d="M0 367l87-16m490-8 63 17M540 294l34 65M125 307l-43 18" stroke="var(--nervios)" stroke-width="3" opacity=".65"/>
</svg>
