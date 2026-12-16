<?php
$hoy = date('Y-m-d');
$inicio = $url==='inicio';
$fecha = $inicio ? $hoy : ($get->fecha('fecha',false) ?? $hoy);
$portal = $rol==='Paciente';
$historial = $url==='historial';
$turnos = $historial || ($portal && $inicio) ? $agenda->proximos($historial) : $agenda->dia($fecha);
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
    <div><h1><?= $historial?'Mis turnos anteriores':'Agenda de turnos' ?></h1><p><?= $historial?'Consultá tus últimas visitas.':larga($fecha) ?></p></div>
    <?php if ($recepcion || $portal): ?>
        <button class="boton" data-abrir="reservar"><?= icono('calendar-plus') ?> <?= $edicion?'Reprogramar turno':'Nuevo turno' ?></button>
    <?php endif ?>
</div>
<?php endif ?>
<?php if (!$historial && !$portal): ?>
<div class="metricas" role="group" aria-label="Filtrar agenda por estado">
    <?php foreach ([
        ['Turnos del día','','calendar-days','info'],
        ['En espera','En Espera','clock-3','espera'],
        ['En atención','En Curso','stethoscope','violeta'],
        ['Completados','Completada','circle-check','exito']
    ] as [$texto,$filtro,$dibujo,$color]): ?>
    <button type="button" class="metrica metrica-<?= $color ?>" data-resumen="<?= h($filtro) ?>"
            aria-pressed="<?= $filtro===''?'true':'false' ?>" <?= !$turnos?'disabled':'' ?>>
        <span class="simbolo"><?= icono($dibujo) ?></span>
        <span><strong><?= $filtro===''?count($turnos):($estados[$filtro]??0) ?></strong><?= h($texto) ?></span>
    </button>
    <?php endforeach ?>
</div>
<?php endif ?>
<div class="columnas <?= $historial?'completo':'' ?>">
<section class="tarjeta listado agenda<?= $portal?' portal-turnos':'' ?>">
    <div class="titulo-lista">
        <h2><?= $historial?'Historial':($inicio?($portal?'Próximos turnos':'Agenda de hoy'):'Turnos del día') ?></h2>
        <?php if ($inicio && ($recepcion || $portal)): ?>
            <button class="boton" data-abrir="reservar"><?= icono('calendar-plus') ?> <?= $edicion?'Reprogramar turno':'Nuevo turno' ?></button>
        <?php elseif ($inicio): ?>
            <a class="enlace" href="calendario">Ver agenda <?= icono('arrow-right') ?></a>
        <?php elseif (!$historial): ?>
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
            <span class="hora"><strong><?= substr($t['inicio'],11,5) ?></strong><small><?= ($portal||$historial)?fechaAr($dia):substr($t['fin'],11,5) ?></small></span>
            <span class="avatar tono<?= $t['id_paciente']%4 ?>"><?= iniciales($nombre) ?></span>
            <span class="datos"><strong><?= h($nombre) ?></strong><small><?= h($detalle) ?></small></span>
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
            <h3><?= $historial?'Todavía no hay turnos anteriores':($portal&&$inicio?'No tenés turnos próximos':'No hay turnos para este día') ?></h3>
            <p><?= $historial?'Las visitas aparecerán acá.':'Elegí otra fecha en el calendario o consultá la disponibilidad.' ?></p>
            <?php if ($recepcion||$portal): ?><button class="boton suave" data-abrir="reservar"><?= icono('calendar-plus') ?> Consultar horarios</button><?php endif ?>
        </div>
    <?php endif ?>
    <?php if ($inicio && ($recepcion || $portal)): ?>
        <a class="enlace pie-agenda" href="calendario">Ver agenda completa <?= icono('arrow-right') ?></a>
    <?php endif ?>
</section>
<?php if (!$historial): ?>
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
    <?php if ($recepcion): ?>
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
