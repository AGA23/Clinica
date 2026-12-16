<svg class="selva" viewBox="0 0 960 230" preserveAspectRatio="xMaxYMax slice" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <linearGradient id="salto" x2="0" y2="1">
            <stop stop-color="var(--espuma)"/>
            <stop offset="1" stop-color="var(--rio)"/>
        </linearGradient>
        <path id="copa" d="M-35 2q0-9 9-9 4-10 15-7 7-14 22-5 10-3 14 8 12-1 12 12l-20 7-40 1z"/>
        <g id="palmito">
            <path d="M-2 60Q0 9 0 0Q5 13 3 60" />
            <path d="M0 0Q-21-23-40-2q11-2 15-2l-3 4 8-4-1 3 11-2Q-43 3-35 22l7-9 1 4 10-10-1 5L0 1Q-19 15-10 31l3-12 2 2L0 3Q4 5 12 25l3-7 5 7Q19 6 4 2l22 8-3-4 8 2 12 7Q32-5 7-2l18-5-4-2 8 1 10-1Q22-22 2-3q6-16 13-18-13 1-17 14-5-14-19-15z"/>
        </g>
        <g id="araucaria">
            <path d="M-2 96L0-3 3 96ZM1 22Q23 10 31-6H18L1 18Q-18 9-28-6H-11L0 13zM0 34Q-27 24-33 3h6Q-20 19 0 30 27 15 31 5h4Q29 20 0 34"/>
            <use href="#copa" transform="translate(0 -4) scale(1.13 .63)"/>
            <use href="#copa" transform="translate(-32 2) scale(.42 .35)"/>
            <use href="#copa" transform="translate(34 3) scale(.43 .3)"/>
        </g>
        <g id="hoja">
            <path d="M0 0Q-31-3-61-28l12 3-19-9-24-24q34-1 60 21l7 12-1-8 11 9 6 14-2-10z"/>
            <path d="M0 0Q-40-21-83-52Q-57-27 0 0" fill="var(--espuma)" opacity=".34"/>
        </g>
        <g id="fronda">
            <path d="M0 0Q31-62 91-80Q30-59 0 7Z"/>
            <?php for ($i=0;$i<9;$i++): ?>
                <path transform="translate(<?= 6+$i*9 ?> <?= -8-$i*13+.57*$i*$i ?>) scale(<?= 1-$i*.08 ?>)" d="M0 0Q-12-26-2-43Q5-19 0 0Q25-10 45-1Q18-1 0 0"/>
            <?php endfor ?>
        </g>
    </defs>
    <g class="amanecer">
        <circle cx="521" cy="78" r="75" fill="#ffdf95" opacity=".2"/>
        <circle cx="521" cy="78" r="49" fill="#ffe2a3"/>
        <path fill="var(--espuma)" opacity=".82" d="M293 73l92-4 16-5 32 2 6 4 55 2zm194-18 53-4 14-7 23 3 11 5 52 3z"/>
        <path d="M360 36q9-2 14 4 3-8 15-10m6 18q4-1 8 3 4-6 9-6m-75 8q7 0 10 4 3-6 10-7" stroke="var(--selva)" stroke-width="2" fill="none" stroke-linecap="round"/>
    </g>
    <g class="anochecer" fill="var(--espuma)">
        <circle cx="520" cy="58" r="52" opacity=".09"/>
        <path d="M529 25a33 33 0 1 0 22 49 33 33 0 0 1-22-49z"/>
        <path d="M406 47l2 6 6 2-6 2-2 6-2-6-6-2 6-2zm205-27 2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/>
        <circle cx="442" cy="32" r="1.6"/><circle cx="573" cy="58" r="1.3"/><circle cx="688" cy="20" r="1.4"/>
        <circle cx="371" cy="53" r="1.2"/><circle cx="468" cy="51" r="1.2"/><circle cx="589" cy="41" r="1.2"/>
    </g>
    <!-- Selva paranaense, en planos de bruma y vegetación. -->
    <?php foreach (['bruma','monte'] as $capa=>$tono): ?>
    <g fill="var(--<?= $tono ?>)">
        <?php for ($i=0;$i<35;$i++):
            $x=$i*26+68;
            $y=round(84+9*$capa+11*sin($i*.34+2*$capa)+6*cos($i*2.4)+8*sin($i*.14)); ?>
            <use href="#copa" transform="translate(<?= $x ?> <?= $y ?>) scale(1 <?= .35+($i*7%6)*.1 ?>)"/>
            <path d="M<?= $x-19 ?> <?= $y ?>h40v180h-40z"/>
        <?php endfor ?>
    </g>
    <?php endforeach ?>
    <g fill="var(--selva)">
        <use href="#araucaria" transform="translate(322 61) scale(.82)"/>
        <use href="#araucaria" transform="translate(277 69) scale(.53)"/>
        <use href="#palmito" transform="translate(630 70) scale(.87)"/>
        <use href="#palmito" transform="translate(594 83) scale(.51)"/>
        <path d="M0 112q174-2 232-16t117 2l92-2 67 10 74-8q53-9 102-24l276-35v200H0z"/>
    </g>
    <!-- Saltos y remansos -->
    <path fill="var(--rio)" d="M83 152l296-6 17-11 178 1 76 10 131 2 36 82H0z"/>
    <path fill="url(#salto)" d="M347 99l51-6 52 2-5 12-2 20-5 20-78 3 6-18 4-21zm106-3 38 5-2 13-3 14 1 22h-41zm48 5 51-4 27 4-1 13 8 30h-81zm87 2 24 5-1 15 6 21h-22z"/>
    <path stroke="var(--espuma)" stroke-width="2.8" fill="none" d="M375 103l-7 34m23-36-1 27m13-28-6 35m11-22-2 19m18-28-7 37m17-32-3 21m34-23-4 33m18-29-3 19m37-26 4 37m4-37 3 25m11-22 2 31m16-35 6 38m6-35 5 25m31-20 5 25"/>
    <g fill="var(--espuma)" opacity=".78">
        <path d="M333 148q15-15 44-10 25-17 47 1 28-13 50 0 33-10 55-5 15-12 34-3 13-13 28-4 29-6 59 18l-70 6z"/>
        <path d="M383 155h124l-52 3zm110 7h160l-79 4zm-130 14h94l-40 2z"/>
    </g>
    <g fill="var(--ribera)">
        <path d="M0 87q163-21 261 7l76 18 26 16 21 7 54 9-18 2-114 3L0 209zM960 25l-158 7-94 51-47 15-42 15-16 20-43 14 172 11 228 28z"/>
        <use href="#palmito" transform="translate(245 71) scale(1.35)"/>
        <use href="#palmito" transform="translate(354 98) scale(.71)"/>
        <use href="#copa" transform="translate(321 119) scale(1.22 .94)"/>
        <use href="#copa" transform="translate(635 121) scale(.8)"/>
        <use href="#palmito" transform="translate(862 54) scale(1.75)"/>
    </g>
    <g fill="var(--follaje)">
        <path d="M960 37q-54 42-99 54-35 8-92 37l-25 5q-36-1-80 1l52 5-74 26 54-8 94-25q43-17 67-18l103-9z"/>
        <use href="#fronda" transform="translate(226 155) scale(-1.32 1.2)"/>
        <use href="#fronda" transform="translate(286 160) scale(.9 .6)"/>
        <use href="#fronda" transform="translate(882 169) scale(-1 1)"/>
        <use href="#hoja" transform="translate(964 108) rotate(28) scale(1.05)"/>
        <use href="#hoja" transform="translate(965 150) rotate(-7) scale(1.16)"/>
        <use href="#hoja" transform="translate(860 148) rotate(41) scale(.72)"/>
    </g>
    <!-- Tucán grande -->
    <g class="tucan" transform="translate(734 78)">
        <path d="M-7 37l1 18-5 3m31-16 4 10-4 5" stroke="var(--pico)" fill="none" stroke-width="3"/>
        <path fill="var(--tucan)" d="M-35-11C-35-32-9-39 6-23Q20-8 28 8L77 64q-29-1-49-19-33 16-48-6-11-15-6-30z"/>
        <path fill="var(--plumas)" d="M0 2q21-11 49 38l-17-6 14 9Q-1 41 0 2"/>
        <path fill="var(--espuma)" d="M-29-13q17-13 28-3 6 4 0 12-8 8-10 21l3 15q-19-2-19-23z"/>
        <path fill="var(--pico)" d="M-30-22Q-95-32-106 8q20-14 75-3z"/>
        <path fill="var(--coral)" d="M-31-9q-48-6-68 10l29-6 39 6zM9 49l16-7 8 5-19 5z"/>
        <path fill="var(--tucan)" d="M-106 8q3-11 13-20l7 12z"/>
        <circle cx="-15" cy="-13" r="7" fill="var(--pico)"/>
        <circle cx="-15" cy="-13" r="4.6" fill="var(--tucan)"/>
        <circle cx="-16.5" cy="-14.6" r="1.45" fill="var(--espuma)"/>
    </g>
    <g fill="var(--selva)">
        <use href="#hoja" transform="translate(960 176) rotate(12) scale(1.24)"/>
        <use href="#hoja" transform="translate(838 180) rotate(74) scale(.62)"/>
        <use href="#fronda" transform="translate(845 178) scale(1.16 .76)"/>
        <use href="#fronda" transform="translate(184 162) scale(.84 .78)"/>
    </g>
</svg>
