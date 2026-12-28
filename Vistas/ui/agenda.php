<?php
$hoy = date('Y-m-d');
$inicio = $url==='inicio';
$fecha = $inicio ? $hoy : ($get->fecha('fecha',false) ?? $hoy);
$portal = $rol==='Paciente';
$historial = $url==='historial';
$periodos = ['hoy'=>'Hoy','proximos'=>'Próximos','anteriores'=>'Anteriores'];
$periodo = $historial ? ($get->texto('periodo',15) ?? 'hoy') : 'inicio';
if ($historial && !isset($periodos[$periodo])) throw new DomainException('Período no válido.');
$pagina = $historial ? ($get->id('pagina',false) ?? 1) : 1;
$pendientes = ($recepcion && $url==='calendario') ? $get->id('pendientes',false) : null;
$alertas = ($inicio && $recepcion) ? $agenda->sinProfesional() : [];
$mas = false;
if ($portal && ($historial || $inicio)) {
    $turnos = $agenda->misTurnos($periodo,$pagina);
    $mas = count($turnos)>25;
    $turnos = array_slice($turnos,0,$inicio?3:25);
} elseif ($pendientes) {
    $turnos = $agenda->pendientes($pendientes);
} else {
    $turnos = $agenda->dia($fecha);
    if ($inicio) {
        // La portada es la cola de trabajo. El calendario conserva el día completo.
        $prioridad = $recepcion ? ['Pendiente'=>1,'En Espera'=>2,'En Curso'=>3] : ['En Curso'=>1,'En Espera'=>2];
        $turnos = array_filter($turnos,static fn($t)=>isset($prioridad[$t['estado']]));
        usort($turnos,static fn($a,$b)=>$prioridad[$a['estado']] <=> $prioridad[$b['estado']]);
    }
}
$tituloLista = match (true) {
    $historial => $periodos[$periodo],
    (bool)$pendientes => 'Turnos abiertos',
    !$inicio => 'Turnos del día',
    $portal => 'Próximos turnos',
    $recepcion => 'Recepción de hoy',
    default => 'Pacientes por atender'
};
$estados = array_count_values(array_column($turnos,'estado'));
$edicion = $get->id('editar',false);
$reserva = $edicion ? $agenda->turno($edicion) : null;
$elegido = $portal ? $_SESSION['perfil'] : ($reserva['id_paciente'] ?? $get->id('paciente',false));
$iconosEstado = ['Pendiente'=>'clock-3','En Espera'=>'hourglass','En Curso'=>'stethoscope',
    'Completada'=>'circle-check','Ausente'=>'user-round','Cancelada'=>'calendar-x'];
$textoEstado = ['Pendiente'=>'Pendiente','En Espera'=>'En espera','En Curso'=>'En atención',
    'Completada'=>'Completada','Ausente'=>'Ausente','Cancelada'=>'Cancelada'];
$etiquetas = ['Pendiente'=>'ambar','En Espera'=>'azul','En Curso'=>'violeta','Completada'=>'verde','Ausente'=>'gris','Cancelada'=>'rojo'];
$mes = new DateTimeImmutable(substr($fecha,0,7).'-01');
$turnosPorCobertura = [];
foreach ($turnos as $t) {
    if (in_array($t['estado'],['Cancelada','Ausente'],true)) continue;
    $nombre = $t['obra_social_snapshot'] ?? 'Particular';
    $turnosPorCobertura[$nombre] = ($turnosPorCobertura[$nombre]??0)+1;
}
arsort($turnosPorCobertura);
$cantidadActivos = array_sum($turnosPorCobertura);
?>
<?php if (!$inicio): ?>
<div class="encabezado">
    <div><h1><?= $historial?'Mis turnos':'Agenda de turnos' ?></h1>
        <?php if ($historial): ?>
            <nav class="periodos" aria-label="Período de turnos">
                <?php foreach ($periodos as $clave=>$titulo): ?>
                    <a href="historial?periodo=<?= $clave ?>" <?= $periodo===$clave?'aria-current="page"':'' ?>><?= $titulo ?></a>
                <?php endforeach ?>
            </nav>
        <?php elseif ($pendientes): ?>
            <p><?= h($turnos[0]['profesional']??'Sin turnos abiertos') ?> · <a class="enlace" href="calendario">Volver al calendario</a></p>
        <?php else: ?><p><?= larga($fecha) ?></p><?php endif ?>
    </div>
    <?php if ($recepcion || $portal): ?>
        <button class="boton" data-abrir="reservar"><?= icono('calendar-plus') ?> <?= $edicion?'Reprogramar turno':'Nuevo turno' ?></button>
    <?php endif ?>
</div>
<?php endif ?>
<?php if ($alertas): ?>
<section class="tarjeta bloque">
    <h2>Turnos que necesitan coordinación</h2>
    <p>El profesional no tiene acceso. Contactá a los pacientes y revisá la agenda con administración.</p>
    <?php foreach ($alertas as $alerta): ?>
        <a class="enlace" href="calendario?pendientes=<?= $alerta['id'] ?>"><?= h($alerta['nombre'].' '.$alerta['apellido']) ?> · <?= (int)$alerta['total'] ?> abiertos</a>
    <?php endforeach ?>
</section>
<?php endif ?>
<?php if (!$portal && !$pendientes && (!$inicio || $recepcion)): ?>
<div class="metricas" role="group" aria-label="Filtrar agenda por estado">
    <?php foreach ([
        [$inicio?'Por gestionar':'Turnos del día','','calendar-days','info'],
        ['En espera','En Espera','clock-3','espera'],
        ['En atención','En Curso','stethoscope','violeta'],
        $inicio ? ['Pendientes','Pendiente','calendar-clock','info'] : ['Completados','Completada','circle-check','exito']
    ] as [$texto,$filtro,$dibujo,$color]): ?>
    <button type="button" class="metrica metrica-<?= $color ?>" data-resumen="<?= h($filtro) ?>"
            aria-pressed="<?= $filtro===''?'true':'false' ?>" <?= !$turnos?'disabled':'' ?>>
        <span class="simbolo"><?= icono($dibujo) ?></span>
        <span><strong><?= $filtro===''?count($turnos):($estados[$filtro]??0) ?></strong><?= h($texto) ?></span>
    </button>
    <?php endforeach ?>
</div>
<?php endif ?>
<div class="columnas <?= ($historial||$pendientes)?'completo':'' ?>">
<section class="tarjeta listado agenda<?= $portal?' portal-turnos':'' ?>">
    <div class="titulo-lista">
        <h2><?= $tituloLista ?></h2>
        <?php if ($inicio && ($recepcion || $portal)): ?>
            <button class="boton" data-abrir="reservar"><?= icono('calendar-plus') ?> <?= $edicion?'Reprogramar turno':'Nuevo turno' ?></button>
        <?php elseif ($inicio): ?>
            <a class="enlace" href="calendario">Ver agenda <?= icono('arrow-right') ?></a>
        <?php elseif (!$historial && !$pendientes): ?>
        <div class="grupo">
            <a class="solo" aria-label="Día anterior" href="calendario?fecha=<?= date('Y-m-d',strtotime($fecha.' -1 day')) ?>"><?= icono('chevron-left') ?></a>
            <input class="compacto" type="date" data-fecha value="<?= h($fecha) ?>" aria-label="Fecha de agenda">
            <a class="solo" aria-label="Día siguiente" href="calendario?fecha=<?= date('Y-m-d',strtotime($fecha.' +1 day')) ?>"><?= icono('chevron-right') ?></a>
            <a class="enlace" href="calendario">Hoy</a>
        </div>
        <?php endif ?>
    </div>
    <?php if ($turnos): ?>
        <div class="herramientas">
            <?= busqueda($portal?'Buscar profesional o sede':'Buscar paciente o profesional') ?>
            <select data-estado aria-label="Filtrar estado">
                <option value="">Todos los estados</option>
                <?php foreach ($textoEstado as $valor=>$texto): ?>
                    <option value="<?= h($valor) ?>"><?= h($texto) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="filas">
        <div class="guia-turnos" aria-hidden="true">
            <span><?= $portal?'Turno':'Hora' ?></span><span><?= $portal?'Profesional':'Paciente' ?></span><span>Cobertura</span><span>Estado</span>
        </div>
        <?php foreach ($turnos as $t):
            $id = $t['id']; $estado = $t['estado']; $dia = substr($t['inicio'],0,10);
            $nombre = $portal?$t['profesional']:$t['paciente'];
            $detalle = $portal || $rol==='Doctor' ? $t['consultorio'] : $t['profesional'];
        ?>
        <button class="turno" data-abrir="turno-<?= $id ?>" data-fila data-valor="<?= h($estado) ?>">
            <span class="hora"><strong><?= substr($t['inicio'],11,5) ?></strong><small><?= ($portal||$pendientes)?fechaAr($dia):substr($t['fin'],11,5) ?></small></span>
            <span class="avatar tono<?= $t['id_paciente']%4 ?>"><?= iniciales($nombre) ?></span>
            <span class="datos"><strong><?= h($nombre) ?></strong><small><?= h($detalle) ?></small>
                <?php if (!$t['profesional_activo'] && in_array($estado,['Pendiente','En Espera','En Curso'],true)): ?>
                    <small class="pendiente-cobertura">Requiere coordinación</small>
                <?php elseif ($recepcion && $t['autorizacion']==='Rechazada' && in_array($estado,['Pendiente','En Espera'],true)): ?>
                    <small class="pendiente-cobertura">Autorización rechazada</small>
                <?php endif ?></span>
            <span class="cobertura"><?= h($t['obra_social_snapshot']??'Particular') ?>
                <?php if ($recepcion && !$t['vigente'] && in_array($estado,['Pendiente','En Espera'],true)): ?>
                    <small class="pendiente-cobertura"><?= icono('shield-alert') ?> Revisar cobertura</small>
                <?php endif ?>
            </span>
            <span class="estado <?= $etiquetas[$estado] ?>"><?= icono($iconosEstado[$estado]).h($textoEstado[$estado]) ?></span><?= icono('chevron-right') ?>
        </button>
        <?php require __DIR__.'/turno.php'; endforeach ?>
        </div>
        <p class="vacio" role="status" hidden data-sin-resultados>Sin coincidencias para esos filtros.</p>
    <?php else: ?>
        <div class="vacio"><span class="insignia"><?= icono('calendar-check') ?></span>
            <h3><?= ($historial||$pendientes)?'Sin turnos en esta lista':($inicio?($portal?'No tenés turnos próximos':'No hay tareas pendientes hoy'):'No hay turnos para este día') ?></h3>
            <?php if (!$historial && !$pendientes && !$inicio): ?><p>Elegí otra fecha en el calendario.</p><?php endif ?>
        </div>
    <?php endif ?>
    <?php if ($historial && ($pagina>1 || $mas)): ?>
        <nav class="acciones" aria-label="Páginas de turnos">
            <?php if ($pagina>1): ?><a class="enlace" href="historial?periodo=<?= $periodo ?>&amp;pagina=<?= $pagina-1 ?>">Anterior</a><?php endif ?>
            <?php if ($mas): ?><a class="enlace" href="historial?periodo=<?= $periodo ?>&amp;pagina=<?= $pagina+1 ?>">Siguiente</a><?php endif ?>
        </nav>
    <?php elseif ($inicio && $portal): ?>
        <a class="enlace pie-agenda" href="historial">Ver turnos de hoy y anteriores <?= icono('arrow-right') ?></a>
        <?php if (count($turnos)===3): ?><a class="enlace pie-agenda" href="historial?periodo=proximos">Ver todos los próximos</a><?php endif ?>
    <?php elseif ($inicio && $recepcion): ?>
        <a class="enlace pie-agenda" href="calendario">Ver agenda completa <?= icono('arrow-right') ?></a>
    <?php endif ?>
</section>
<?php if (!$historial && !$pendientes): ?>
<div class="costado">
    <section class="tarjeta calendario" aria-label="Calendario mensual">
        <div class="grupo">
            <h3><?= ucfirst(MESES[(int)$mes->format('n')]).' '.$mes->format('Y') ?></h3>
            <a class="solo" aria-label="Mes anterior" href="calendario?fecha=<?= $mes->modify('-1 month')->format('Y-m-d') ?>"><?= icono('chevron-left') ?></a>
            <a class="solo" aria-label="Mes siguiente" href="calendario?fecha=<?= $mes->modify('+1 month')->format('Y-m-d') ?>"><?= icono('chevron-right') ?></a>
        </div>
        <div class="mes">
            <?php foreach (['Lu','Ma','Mi','Ju','Vi','Sá','Do'] as $d): ?><small><?= $d ?></small><?php endforeach ?>
            <?php $offset=(int)$mes->format('N')-1;
            for ($n=-$offset;$n<ceil(($mes->format('t')+$offset)/7)*7-$offset;$n++):
                $f = $mes->modify("$n days"); $iso = $f->format('Y-m-d'); ?>
                <a href="calendario?fecha=<?= $iso ?>" class="<?= $f->format('m')!==$mes->format('m')?'fuera':'' ?> <?= $iso===$hoy?'hoy':'' ?>"
                    <?= $iso===$fecha?'aria-current="date"':'' ?> aria-label="<?= larga($iso) ?>"><?= $f->format('j') ?></a>
            <?php endfor ?>
        </div>
    </section>
    <?php if ($recepcion && !$inicio): ?>
    <section class="tarjeta distribucion">
        <h3>Turnos por cobertura</h3>
        <?php if (!$cantidadActivos): ?><p>Sin turnos activos para esta fecha.</p>
        <?php else: ?>
        <div class="mezcla">
            <svg viewBox="0 0 100 100" class="anillo" aria-hidden="true">
                <?php $avance=0; $indice=0; foreach ($turnosPorCobertura as $total):
                    $porcentaje = 100*$total/$cantidadActivos; ?>
                    <circle class="serie-<?= $indice++%6 ?>" cx="50" cy="50" r="41" pathLength="100" fill="none"
                        transform="rotate(-90 50 50)" stroke-width="13" stroke="currentColor"
                        stroke-dasharray="<?= $porcentaje ?> 100" stroke-dashoffset="<?= -$avance ?>"/>
                <?php $avance+=$porcentaje; endforeach ?>
                <text x="50" y="57" text-anchor="middle" fill="currentColor"><?= $cantidadActivos ?></text>
            </svg>
            <ul>
                <?php $indice=0; foreach ($turnosPorCobertura as $nombre=>$total): ?>
                <li><i class="serie-<?= $indice++%6 ?>" aria-hidden="true"></i><span><?= h($nombre) ?></span><strong><?= $total ?></strong></li>
                <?php endforeach ?>
            </ul>
        </div>
        <?php endif ?>
        <?php if (count($turnos)>$cantidadActivos): ?>
            <p class="leyenda">Se excluyen cancelaciones y ausencias.</p>
        <?php endif ?>
        <a class="enlace" href="obras-sociales">Obras sociales <?= icono('arrow-right') ?></a>
    </section>
    <?php elseif ($portal): ?>
    <section class="tarjeta distribucion"><h3>Cobertura médica</h3><p>Revisá tus planes y fechas de vigencia.</p><a class="enlace" href="coberturas">Mis coberturas <?= icono('arrow-right') ?></a></section>
    <?php endif ?>
</div>
<?php endif ?>
</div>
<?php if ($recepcion||$portal) require __DIR__.'/reserva.php'; ?>
