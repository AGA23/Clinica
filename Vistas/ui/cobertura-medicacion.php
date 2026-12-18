<?php
$atencion = $rol==='Doctor' ? $get->id('atencion',false) : null;
$solicitudes = $gestiones->listar();
$pendientes = count(array_filter($solicitudes,fn($s)=>$s['estado']==='Pendiente'));
$hoy = date('Y-m-d');
?>
<div class="encabezado">
    <div><h1>Cobertura de medicación</h1><p><?= $rol==='Paciente'?'Consultá el estado informado por la clínica.':'Solicitudes por paciente y presentación. La gestión con la entidad es manual.' ?></p></div>
    <?php if ($rol==='Doctor'): ?><a class="boton secundario" href="historia-clinica"><?= icono('notebook-tabs') ?> Mis atenciones</a><?php endif ?>
</div>
<?php if ($atencion): [$lineas,$planes] = $gestiones->opciones($atencion); ?>
<section class="tarjeta bloque nueva-gestion">
    <h2>Nueva gestión · Atención #<?= $atencion ?></h2>
    <?php if (!$lineas): ?>
        <p>Esta atención no tiene medicación habilitada para iniciar otra gestión. Revisá las solicitudes pendientes.</p>
    <?php elseif (!$planes): ?>
        <p>No hay una afiliación vigente. Pedí a recepción que revise la cobertura del paciente.</p>
    <?php else: ?>
    <p><?= h($lineas[0]['nombre'].' '.$lineas[0]['apellido']) ?></p>
    <form method="post" class="formulario" data-confirmar="¿Enviar esta solicitud interna a recepción?">
        <?= csrf('solicitarMedicacion').oculto('atencion',$atencion) ?>
        <label>Medicación de la atención
            <select name="medicacion" required><option value="">Seleccioná una presentación</option>
                <?php foreach ($lineas as $m): ?><option value="<?= $m['id'] ?>"><?= h($m['nombre_generico'].' · '.$m['presentacion']) ?></option><?php endforeach ?>
            </select>
        </label>
        <label>Cobertura vigente
            <select name="afiliacion" required><option value="">Seleccioná una cobertura</option>
                <?php foreach ($planes as $a): ?><option value="<?= $a['id'] ?>"><?= h($a['nombre'].' · '.($a['nombre_plan']?:'Sin plan')) ?></option><?php endforeach ?>
            </select>
        </label>
        <label class="todo conformidad"><input type="checkbox" name="confirmado" value="1" required> Confirmé con el paciente que desea iniciar esta gestión.</label>
        <button class="boton todo">Enviar a recepción</button>
    </form>
    <?php endif ?>
</section>
<?php endif ?>
<section class="tarjeta listado farmacia">
    <div class="titulo-lista">
        <h2>Pendientes <span class="cantidad"><?= $pendientes ?></span></h2>
        <div class="grupo filtros-gestion">
            <?= busqueda($rol==='Paciente'?'Buscar presentación o entidad':'Buscar paciente, presentación o entidad') ?>
            <select class="compacto" data-estado aria-label="Filtrar por estado">
                <option value="">Todos los estados</option>
                <?php foreach (['Pendiente','Autorizada','Rechazada','No requiere','Cancelada','Vencida','Revisar'] as $op): ?><option><?= $op ?></option><?php endforeach ?>
            </select>
        </div>
    </div>
    <?php if (!$solicitudes): ?><div class="vacio"><span class="insignia"><?= icono('shield-plus') ?></span>
        <h3>Todavía no hay gestiones</h3>
        <p><?= $rol==='Doctor'?'Para comenzar, abrí una consulta cerrada en Mis atenciones y elegí Solicitar cobertura de medicación.':'Las solicitudes iniciadas por el profesional aparecerán acá.' ?></p>
    </div><?php endif ?>
    <p hidden data-sin-resultados class="vacio">Sin coincidencias.</p>
    <?php foreach ($solicitudes as $s):
        $pendiente = $s['estado']==='Pendiente';
        $vigente = $s['vigente'] && $s['disponible'];
        $estado = $s['estado'];
        if ($estado==='Autorizada' && $s['hasta'] && $s['hasta']<$hoy) $estado='Vencida';
        if (!$vigente && in_array($estado,['Autorizada','No requiere'],true)) $estado='Revisar';
        $color = match($estado) {'Autorizada','No requiere'=>'verde','Pendiente','Revisar'=>'ambar',default=>'gris'};
    ?>
    <details class="entidad" data-fila data-valor="<?= h($estado) ?>">
        <summary><span class="insignia azul"><?= icono('pill') ?></span>
            <span class="datos"><strong><?= h($s['nombre_generico'].' · '.$s['presentacion']) ?></strong>
                <small><?= $rol!=='Paciente'?h($s['apellido'].', '.$s['nombre']).' · ':'' ?><?= h($s['entidad']) ?> · <?= fechaAr($s['solicitada']) ?></small>
            </span>
            <span class="estado <?= $color ?>"><?= h($estado) ?></span><?= icono('chevron-down') ?>
        </summary>
        <div class="planes">
            <h3>Solicitud #<?= $s['id'] ?> · <?= h($s['entidad']) ?> · <?= h($s['plan']?:'Sin plan') ?></h3>
            <?php if ($recepcion): ?><p>Afiliación <?= h($s['numero_afiliado']) ?></p><?php endif ?>
            <?php if (!$vigente): ?><p class="aviso mal"><?= icono('shield-alert') ?> Revisá la afiliación o la disponibilidad de la presentación.</p><?php endif ?>
            <?php if (!$pendiente): ?>
                <p>Resultado registrado el <?= fechaAr($s['resuelta'],true) ?> · <?= h($s['estado']) ?></p>
                <?php if ($s['referencia']!==null): ?><p>Referencia de la entidad · <?= h($s['referencia']) ?></p><?php endif ?>
                <?php if ($s['hasta']): ?><p>Vigencia informada hasta el <?= fechaAr($s['hasta']) ?></p><?php endif ?>
                <?php if ($s['motivo']): ?><p><?= h($s['motivo']) ?></p><?php endif ?>
            <?php elseif ($recepcion): ?>
            <form method="post" class="formulario" data-confirmar="¿Guardar esta respuesta definitiva y mostrarla en el portal del paciente?">
                <?= csrf('resolverMedicacion',$s) ?>
                <label>Resultado informado
                    <select name="resultado" required><option value="">Seleccioná el resultado</option>
                        <?php if ($vigente): ?><option>Autorizada</option><option>No requiere</option><?php endif ?>
                        <option>Rechazada</option><option>Cancelada</option>
                    </select>
                </label>
                <label>Referencia de la entidad<input name="referencia" maxlength="80"></label>
                <label>Vence el día (si corresponde)<input name="hasta" type="date" min="<?= $hoy ?>"></label>
                <label>Motivo para el paciente<input name="motivo" maxlength="500"></label>
                <small class="todo">Autorizada y No requiere exigen referencia. Para rechazar o cancelar, indicá el motivo. Evitá incluir datos clínicos.</small>
                <button class="boton todo">Guardar respuesta</button>
            </form>
            <?php else: ?><p>La clínica debe registrar la respuesta de la entidad.</p><?php endif ?>
        </div>
    </details>
    <?php endforeach ?>
</section>
<p class="nota"><?= icono('shield-check') ?> Estos registros son independientes de la cobertura del turno y de la emisión de recetas.</p>
