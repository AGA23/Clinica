<?php
$catalogo = $medicamentos->catalogo();
$propuestas = $medicamentos->propuestas();
$pendientes = count(array_filter($propuestas,fn($p)=>$p['estado']==='Pendiente'));
$seccion = isset($_GET['seccion']) ? $get->opcion('seccion',['catalogo','pendientes','historial']) : ($pendientes?'pendientes':'catalogo');
?>
<div class="encabezado">
    <div><h1>Medicamentos</h1><p>Catálogo interno de genéricos y presentaciones.</p></div>
    <button class="boton" data-abrir="proponer"><?= icono('plus') ?> Nueva presentación</button>
</div>
<section class="tarjeta listado farmacia">
    <div class="titulo-lista">
        <nav class="pestanas" aria-label="Secciones de medicamentos">
        <?php foreach (['catalogo'=>'Catálogo','pendientes'=>'Por revisar','historial'=>'Revisiones'] as $ruta=>$etiqueta): ?>
            <a href="medicamentos?seccion=<?= $ruta ?>" <?= $ruta===$seccion?'aria-current="page"':'' ?>><?= $etiqueta ?>
            <?php if ($ruta==='pendientes'): ?><span class="cantidad"><?= $pendientes ?></span><?php endif ?></a>
        <?php endforeach ?>
        </nav>
        <?= busqueda('Buscar genérico o presentación') ?>
    </div>
    <p hidden data-sin-resultados class="vacio">Sin coincidencias.</p>
    <?php if ($seccion==='catalogo'): ?>
        <?php if (!$catalogo): ?><div class="vacio"><span class="insignia"><?= icono('pill') ?></span><h3>El catálogo está vacío</h3><p>Cargá una presentación para que otro profesional la revise.</p></div><?php endif ?>
        <?php foreach ($catalogo as $p):
            $activa = $p['generico_activo'] && $p['activo'] && $p['estado']==='aprobado';
            $retirada = !$p['generico_activo'] || $p['estado']==='retirado'; ?>
        <details class="entidad" data-fila>
            <summary><span class="insignia azul"><?= icono('pill') ?></span>
                <span class="datos"><strong><?= h($p['nombre_generico']) ?></strong><small><?= h($p['presentacion']) ?></small></span>
                <span class="estado <?= $activa?'verde':'gris' ?>"><?= $activa?'Habilitada':($retirada?'Fuera de uso':($p['pendiente']?'En revisión':'Suspendida')) ?></span>
                <?= icono('chevron-down') ?>
            </summary>
            <div class="planes">
                <h3><?= $p['aprobacion']?'Revisión #'.$p['aprobacion']:'Registro anterior a la revisión interna' ?></h3>
                <p><?= $p['es_cronico']?'Uso crónico indicado en el catálogo. ':'' ?><?= h($p['observaciones']) ?></p>
                <?php if ($activa): ?>
                <form class="formulario" method="post" data-confirmar="¿Suspender esta presentación para las próximas atenciones?">
                    <?= csrf('suspender',$p) ?>
                    <label class="todo">Motivo de suspensión<input name="motivo" maxlength="500" required></label>
                    <button class="boton secundario">Suspender presentación</button>
                </form>
                <?php elseif (!$retirada): ?>
                    <p><?= h($p['suspension']) ?></p>
                    <?php if (!$p['pendiente']): ?>
                    <form method="post"><?= csrf('reactivar',$p) ?><button class="boton suave">Solicitar reactivación</button></form>
                    <?php endif ?>
                <?php endif ?>
            </div>
        </details>
        <?php endforeach ?>
    <?php else:
        $filas = array_filter($propuestas,fn($p)=>($p['estado']==='Pendiente')===($seccion==='pendientes')); ?>
        <?php if (!$filas): ?><div class="vacio"><h3><?= $seccion==='pendientes'?'Sin propuestas pendientes':'Todavía no se registraron decisiones' ?></h3></div><?php endif ?>
        <?php foreach ($filas as $p): $abierta = $p['estado']==='Pendiente'; ?>
        <details class="entidad" data-fila>
            <summary><span class="insignia azul"><?= icono('pill') ?></span>
                <span class="datos"><strong><?= h($p['generico']) ?></strong><small><?= h($p['presentacion']) ?></small></span>
                <span class="estado <?= $abierta?'ambar':($p['estado']==='Aprobada'?'verde':'gris') ?>"><?= h($p['estado']) ?></span>
                <?= icono('chevron-down') ?>
            </summary>
            <div class="planes">
                <h3>Propuesta #<?= $p['id'] ?> <?= $abierta && $p['id_presentacion']?'· Reactivación':'' ?></h3>
                <p><?= h($p['solicitante']) ?> · <?= fechaAr($p['creada'],true) ?> <?= $p['cronico']?'· Uso crónico':'' ?></p>
                <?php if ($p['observaciones']): ?><p><?= h($p['observaciones']) ?></p><?php endif ?>
                <?php if (!$abierta): ?>
                    <p>Revisó <?= h($p['profesional']) ?> · <?= fechaAr($p['revisada'],true) ?></p>
                    <p><?= h($p['motivo']) ?></p>
                <?php elseif ($rol==='Doctor' && $p['autor']!==$_SESSION['id']): ?>
                <form method="post" class="formulario" data-confirmar="¿Registrar esta decisión definitiva sobre el catálogo interno?">
                    <?= csrf('revisar',$p) ?>
                    <label>Decisión<select name="decision" required><option value="">Elegí un resultado</option><option>Aprobada</option><option>Rechazada</option></select></label>
                    <label>Motivo si se rechaza<input name="motivo" maxlength="500"></label>
                    <button class="boton todo">Registrar revisión</button>
                </form>
                <?php else: ?><p>Debe revisarla un profesional distinto de quien la cargó.</p><?php endif ?>
            </div>
        </details>
        <?php endforeach ?>
    <?php endif ?>
</section>
<p class="nota"><?= icono('shield-check') ?> La revisión habilita el uso en el catálogo de la clínica. Consultá la cobertura del paciente por separado.</p>
<dialog id="proponer" aria-label="Nueva presentación">
    <div class="encabezado"><h2>Nueva presentación</h2><?= cerrar() ?></div>
    <p>Usá la denominación genérica y verificá los datos con la fuente oficial. Evitá incluir información de pacientes.</p>
    <form method="post" class="formulario">
        <?= csrf('proponer') ?>
        <label class="todo">Nombre genérico<input name="generico" required maxlength="255" list="genericos"></label>
        <datalist id="genericos"><?php foreach (array_unique(array_column($catalogo,'nombre_generico')) as $nombre): ?><option value="<?= h($nombre) ?>"></option><?php endforeach ?></datalist>
        <label class="todo">Presentación<input name="descripcion" placeholder="Forma farmacéutica, concentración y envase" required maxlength="255"></label>
        <label class="todo">Clasificación<select name="cronico"><option value="0">General</option><option value="1">Uso crónico</option></select></label>
        <label class="todo">Fuente y observaciones<textarea name="observaciones" maxlength="1000"></textarea></label>
        <button class="boton todo">Enviar a revisión</button>
    </form>
</dialog>
