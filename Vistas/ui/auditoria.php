<?php $eventos = $db->eventosAuditoria($get->id('antes',false)); ?>
<div class="encabezado"><div><h1>Auditoría</h1><p>Accesos y operaciones recientes. Horario de Argentina.</p></div><?= busqueda('Filtrar esta página') ?></div>
<section class="tarjeta listado">
    <p class="vacio" hidden data-sin-resultados>Sin coincidencias para esa búsqueda.</p>
    <?php if (!$eventos): ?><p class="vacio">No hay eventos anteriores.</p><?php endif ?>
    <?php foreach (array_slice($eventos,0,50) as $evento): ?>
    <div class="fila-paciente" data-fila><?= icono('history') ?><span class="datos"><strong><?= h($evento['accion']) ?></strong>
        <small><?= h($evento['entidad'].' '.$evento['referencia']) ?> · <?= h($evento['usuario']) ?></small></span>
        <small><?= fechaAr($evento['fecha'],true) ?></small></div>
    <?php endforeach ?>
    <?php if (count($eventos)>50): ?><div class="acciones"><a class="enlace" href="auditoria?antes=<?= $eventos[49]['id'] ?>">Ver anteriores <?= icono('arrow-right') ?></a></div><?php endif ?>
</section>
