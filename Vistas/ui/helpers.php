<?php
function h(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}
function icono(string $nombre): string {
    static $dibujos;
    $dibujos ??= require __DIR__.'/assets/icons.php';
    return '<svg class="ico" aria-hidden="true" viewBox="0 0 24 24">'.($dibujos[$nombre]??'').'</svg>';
}
function marca(): string {
    return '<span class="marca" aria-hidden="true"><svg viewBox="0 0 38 38"><path d="M15 3h8a3 3 0 0 1 3 3v6h6a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3h-6v6a3 3 0 0 1-3 3h-8a3 3 0 0 1-3-3v-6H6a3 3 0 0 1-3-3v-8a3 3 0 0 1 3-3h6V6a3 3 0 0 1 3-3Z" fill="currentColor"/><path d="M3 19h9l3-5 5 11 3-6h12" stroke="var(--sobre-primario)" fill="none" stroke-width="2.5" stroke-linejoin="round"/></svg></span>';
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
