<?php
function h(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}
function icono(string $nombre): string {
    static $dibujos;
    $dibujos ??= require __DIR__.'/assets/icons.php';
    return '<svg class="ico" aria-hidden="true" viewBox="0 0 256 256">'.($dibujos[$nombre]??'').'</svg>';
}
function simboloClinica(): string {
    // Cuatro hojas en torno a una cruz en negativo.
    $hojas = '';
    foreach ([0,90,180,270] as $giro) {
        $hojas .= '<path transform="rotate('.$giro.' 24 24)" d="M21.8 21.8H10C3 21.8 1 16.7 1 12V9h8V1h3c5.8 0 9.8 3.8 9.8 9.4z"/>';
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="#2067ad">'.$hojas.'</svg>';
}
function marca(): string {
    return '<span class="marca" aria-hidden="true">'.simboloClinica().'</span>';
}
function contactoRecepcion(?array $turno, ?string $correo): string {
    $datos = array_filter([$turno['telefono_sede']??null, $turno['direccion_sede']??null, $correo]);
    return $datos ? '<p>Recepción · '.h(implode(' · ',$datos)).'</p>' : '';
}

function oculto(string $campo, mixed $valor): string {
    return '<input type="hidden" name="'.h($campo).'" value="'.h($valor).'">';
}
function csrf(string $accion='', ?array $fila=null): string {
    $datos = oculto('csrf_token',$_SESSION['csrf_token']);
    if ($accion) $datos .= oculto('accion',$accion);
    if ($fila) $datos .= oculto('id',$fila['id']).(isset($fila['version'])?oculto('version',$fila['version']):'');
    return $datos;
}
function iniciales(string $nombre): string {
    $partes = preg_split('/\s+/u',trim($nombre));
    return h(mb_strtoupper(mb_substr($partes[0],0,1).(count($partes)>1?mb_substr(end($partes),0,1):'')));
}
function fechaAr(?string $fecha,bool $hora=false): string {
    return $fecha ? date($hora?'d/m/Y H:i':'d/m/Y',strtotime($fecha)) : '—';
}
const DIAS = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
const MESES = ['','enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
function larga(string $fecha): string {
    $t = strtotime($fecha);
    return ucfirst(DIAS[date('w',$t)]).' '.date('j',$t).' de '.MESES[date('n',$t)].' de '.date('Y',$t);
}
function busqueda(string $texto): string {
    return '<label class="buscar">'.icono('search').'<input type="search" data-filtro placeholder="'.h($texto).'" aria-label="'.h($texto).'"></label>';
}
function cerrar(): string {
    return '<button type="button" class="solo" aria-label="Cerrar" data-cerrar>'.icono('x').'</button>';
}

function selectorTema(): string {
    return '<div class="temas" role="group" aria-label="Apariencia">
        <button type="button" data-elegir-tema="claro" aria-label="Modo claro" title="Modo claro">'.icono('sun').'</button>
        <button type="button" data-elegir-tema="oscuro" aria-label="Modo oscuro" title="Modo oscuro">'.icono('moon').'</button>
    </div>';
}
