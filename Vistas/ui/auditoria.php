<?php
$antes = $get->id('antes',false)??2147483647;
$eventos = $db->lista('SELECT a.*,u.usuario FROM auditoria a JOIN usuarios u ON a.actor=u.id WHERE a.id<? ORDER BY a.id DESC LIMIT 51',[$antes]);
?>
<div class="encabezado"><div><h1>Auditoría</h1><p>Accesos y operaciones recientes. Horario de Argentina.</p></div><?= busqueda('Filtrar esta página') ?></div>
<section class="tarjeta listado">
    <?php foreach (array_slice($eventos,0,50) as $evento): ?>
    <div class="fila-paciente" data-fila><?= icono('history') ?><span class="datos"><strong><?= h($evento['accion']) ?></strong>
        <small><?= h($evento['entidad'].' '.$evento['referencia']) ?> · <?= h($evento['usuario']) ?></small></span>
        <small><?= fechaAr($evento['fecha'],true) ?></small></div>
    <?php endforeach ?>
    <?php if (count($eventos)>50): ?><div class="acciones"><a class="enlace" href="auditoria?antes=<?= $eventos[49]['id'] ?>">Ver anteriores <?= icono('arrow-right') ?></a></div><?php endif ?>
</section>
