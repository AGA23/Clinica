<?php $visitas = $historia->consultar(); ?>
<div class="encabezado"><div><h1><?= $rol==='Paciente'?'Mi historia clínica':'Mis atenciones' ?></h1>
    <p>Evoluciones y anexos de consultas cerradas.</p></div>
    <?php if ($rol==='Paciente'): ?><a class="boton" href="solicitudes"><?= icono('files') ?> Solicitar copia</a>
    <?php else: ?><?= busqueda('Buscar por paciente o fecha') ?><?php endif ?>
</div>
<?php if ($rol==='Paciente'): ?>
<section class="tarjeta bloque antecedentes">
    <div class="separados"><h3>Alergias y antecedentes</h3><button class="enlace" data-abrir="antecedente">Informar dato</button></div>
    <?php foreach ($historia->condiciones($_SESSION['perfil']) as $c): ?>
        <p><?= h($c['tipo'].' · '.$c['nombre']) ?> · <?= $c['fecha_verificacion']
            ? 'Verificado por '.h($c['profesional']).' · '.fechaAr($c['fecha_verificacion'],true)
            : 'Sin verificar' ?></p>
    <?php endforeach ?>
    <dialog id="antecedente">
        <div class="encabezado"><h2>Informar antecedente</h2><?= cerrar() ?></div>
        <form class="formulario" method="post">
            <?= csrf('antecedente') ?>
            <label class="todo">Tipo<select name="tipo">
                <option value="alergia">Alergia</option><option value="enfermedad">Enfermedad</option>
                <option value="antecedente">Antecedente</option><option value="habito">Hábito</option>
            </select></label>
            <label class="todo">Descripción<input name="nombre" maxlength="255" required></label>
            <button class="boton todo">Guardar</button>
        </form>
    </dialog>
</section>
<?php endif ?>
<section class="tarjeta listado">
    <?php if (!$visitas): ?><p class="vacio">Todavía no hay atenciones cerradas.</p><?php endif ?>
    <p hidden data-sin-resultados class="vacio">No hay resultados.</p>
    <?php foreach ($visitas as $v): ?>
    <details class="entidad" data-fila>
        <summary><?= icono('file-check-2') ?><span class="datos"><strong><?= h($rol==='Doctor'?$v['paciente']:$v['profesional']) ?></strong>
            <small><?= fechaAr($v['inicio'],true) ?> · Atención #<?= $v['id'] ?></small></span><?= icono('chevron-down') ?></summary>
        <div class="planes">
            <h3><?= h($v['profesional']) ?> <?= h($v['matricula_nacional']?' · MN '.$v['matricula_nacional']:'') ?> <?= h($v['matricula_provincial']?' · MP '.$v['matricula_provincial']:'') ?></h3>
            <p><?= nl2br(h($v['observaciones'])) ?></p>
            <p>Peso (kg) <?= h($v['peso']??'—') ?> · Talla (cm) <?= h($v['talla']??'—') ?> · Presión (mmHg) <?= h($v['presion_arterial']??'—') ?></p>
            <?php if ($v['medicamentos']): ?><p>Medicación registrada · <?= nl2br(h($v['medicamentos'])) ?></p><?php endif ?>
            <?php if ($rol==='Doctor' && $v['con_catalogo']): ?>
                <a class="enlace" href="cobertura-medicacion?atencion=<?= $v['id'] ?>"><?= icono('shield-plus') ?> Solicitar cobertura de medicación</a>
            <?php endif ?>
            <?php if ($v['tratamientos']): ?><p>Tratamientos · <?= h($v['tratamientos']) ?></p><?php endif ?>
            <?php foreach (['receta','orden','certificado'] as $tipo): if (!$v[$tipo]) continue; ?>
                <a class="enlace" href="generar_documento.php?tipo=<?= $tipo ?>&amp;uuid=<?= urlencode($v[$tipo]) ?>"><?= icono('download') ?> Transcripción de <?= $tipo ?></a>
            <?php endforeach ?>
            <?php foreach ($v['anexos'] as $a): ?><h3>Anexo · <?= fechaAr($a['fecha_registro'],true) ?></h3><p><?= nl2br(h($a['nota_adicional'])) ?></p><?php endforeach ?>
            <?php if ($rol==='Doctor'): ?>
            <form method="post" data-confirmar="¿Guardar este anexo permanente?">
                <?= csrf('anexo',$v) ?>
                <label>Agregar aclaración<textarea required name="nota" maxlength="10000"></textarea></label>
                <button class="boton secundario">Guardar anexo</button>
            </form>
            <?php endif ?>
        </div>
    </details>
    <?php endforeach ?>
</section>
