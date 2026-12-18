<?php
$catalogo = $obras->catalogo();
$pendientes = $obras->pendientesRevision();
$tipos = ['obra_social'=>'Obra social','prepaga'=>'Prepaga'];
?>
<div class="encabezado">
    <div><h1>Obras sociales</h1><p>Entidades, planes y afiliaciones vigentes.</p></div>
    <?php if ($administrador): ?><button class="boton" data-abrir="obra-0"><?= icono('plus') ?> Nueva entidad</button><?php endif ?>
</div>
<?php if ($pendientes): ?>
<section class="tarjeta bloque revision-os">
    <h3><?= icono('shield-alert') ?> Turnos con cobertura sin vigencia</h3>
    <p>Revisá la afiliación antes de registrar la llegada. Se muestran las próximas diez fechas afectadas.</p>
    <div class="acciones">
    <?php foreach ($pendientes as $dia): ?>
        <a class="boton secundario" href="calendario?fecha=<?= h($dia['dia']) ?>"><?= fechaAr($dia['dia']) ?> · <?= $dia['total'] ?> <?= $dia['total']===1?'turno':'turnos' ?></a>
    <?php endforeach ?>
    </div>
</section>
<?php endif ?>
<section class="tarjeta listado">
    <div class="titulo-lista"><h2>Catálogo <span class="cantidad"><?= count($catalogo) ?></span></h2>
        <?= busqueda('Buscar por nombre, CUIT o plan') ?>
    </div>
    <?php if (!$catalogo): ?>
    <div class="vacio"><span class="insignia"><?= icono('shield-plus') ?></span><h3>Comenzá con tu primera cobertura</h3><p>La atención particular ya está disponible para todos los pacientes.</p></div>
    <?php endif ?>
    <p class="vacio" hidden data-sin-resultados>Sin coincidencias.</p>
    <?php foreach ($catalogo as $o):
        $id=$o['id'];
        $prepaga=$o['tipo']==='prepaga';
        $planes=count($o['planes']);
        $afiliados=(int)$o['afiliados']; ?>
        <details class="entidad" data-fila>
            <summary><span class="insignia <?= $prepaga?'violeta':'azul' ?>"><?= icono($prepaga?'contact-round':'shield-plus') ?></span>
                <span class="datos"><strong><?= h($o['nombre']) ?> <?= $o['sigla']?'· '.h($o['sigla']):'' ?></strong>
                    <small><?= $tipos[$o['tipo']] ?> <?= $o['cuit']?' · CUIT '.h($o['cuit']):'' ?> <?= h($o['registro']) ?></small>
                </span>
                <span class="detalle-os">
                    <span><strong><?= $planes ?></strong> <?= $planes===1?'plan':'planes' ?></span>
                    <span><strong><?= $afiliados ?></strong> <?= $afiliados===1?'afiliado':'afiliados' ?></span>
                </span>
                <span class="estado <?= $o['activo']?'verde':'gris' ?>"><?= $o['activo']?'Activa':'Inactiva' ?></span>
                <?= icono('chevron-down') ?>
            </summary>
            <div class="planes">
                <h3>Planes</h3>
                <?php if (!$o['planes']): ?><p>Esta entidad admite afiliación sin plan.</p><?php endif ?>
                <?php foreach ($o['planes'] as $plan): ?>
                <div class="separados">
                    <span><?= h($plan['nombre_plan']) ?> <?= !$plan['activo']?' · Inactivo':'' ?></span>
                    <?php if ($administrador && $o['activo']): ?>
                    <form method="post" data-confirmar="¿Cambiar la disponibilidad del plan? Si lo desactivás se deberá repetir la verificación de los turnos abiertos.">
                        <?= csrf('estadoPlan',$o).oculto('plan',$plan['id']) ?>
                        <button class="enlace"><?= $plan['activo']?'Desactivar':'Activar' ?></button>
                    </form>
                    <?php endif ?>
                </div>
                <?php endforeach ?>
                <?php if ($administrador): ?>
                    <?php if ($o['activo']): ?>
                    <form method="post" class="grupo"><?= csrf('plan',$o) ?>
                        <input type="text" name="plan" aria-label="Nombre del plan" placeholder="Nombre del plan" required maxlength="100">
                        <button class="boton suave"><?= icono('plus') ?> Agregar plan</button>
                    </form>
                    <?php endif ?>
                    <div class="acciones">
                        <button class="boton secundario" data-abrir="obra-<?= $id ?>"><?= icono('pencil') ?> Editar</button>
                        <form method="post" data-confirmar="¿Cambiar la disponibilidad de la entidad? Al desactivarla se conservan las afiliaciones y se deberá repetir la verificación de los turnos abiertos.">
                            <?= csrf('estadoObra',$o) ?><button class="boton secundario"><?= $o['activo']?'Desactivar':'Activar' ?></button>
                        </form>
                    </div>
                <?php endif ?>
            </div>
        </details>
    <?php endforeach ?>
</section>
<p class="nota"><?= icono('shield-check') ?> El catálogo es local. Verificá los datos en el registro correspondiente antes de aceptar una cobertura.</p>
<?php if ($administrador): foreach ([null,...$catalogo] as $o): ?>
<dialog id="obra-<?= $o['id']??0 ?>" aria-label="Datos de la entidad">
    <div class="encabezado"><h2><?= $o?'Editar entidad':'Nueva entidad' ?></h2><?= cerrar() ?></div>
    <form method="post" class="formulario">
        <?= csrf('obra',$o) ?>
        <label class="todo">Nombre de la entidad<input name="nombre" maxlength="150" required value="<?= h($o['nombre']??'') ?>"></label>
        <label>Tipo<select name="tipo"><?php foreach ($tipos as $tipo=>$texto): ?><option value="<?= $tipo ?>" <?= ($o['tipo']??'')===$tipo?'selected':'' ?>><?= $texto ?></option><?php endforeach ?></select></label>
        <label>Sigla<input name="sigla" maxlength="20" value="<?= h($o['sigla']??'') ?>"></label>
        <label>CUIT<input name="cuit" placeholder="XX-XXXXXXXX-X" maxlength="13" value="<?= h($o['cuit']??'') ?>"></label>
        <label>RNAS u otro registro<input name="registro" maxlength="32" value="<?= h($o['registro']??'') ?>"></label>
        <button class="boton todo"><?= icono('check') ?> Guardar entidad</button>
    </form>
</dialog>
<?php endforeach; endif ?>
