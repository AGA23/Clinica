<?php $solicitudes=$historia->solicitudes(); ?>
<div class="encabezado"><div><h1>Copias de historia clínica</h1>
    <p>El plazo ordinario para entregar una copia autenticada es de 48 horas desde la solicitud.</p></div>
    <?php if (!$administrador && !array_filter($solicitudes,fn($s)=>!$s['entregada'])): ?>
    <form method="post"><?= csrf('solicitar') ?><button class="boton"><?= icono('files') ?> Solicitar copia</button></form>
    <?php endif ?>
</div>
<div class="aviso"><?= icono('circle-alert') ?> <?= $administrador?'Verificá identidad y representación. Registrá la entrega solo después de proporcionar la copia autenticada por un canal seguro.':'La clínica gestiona la entrega. En caso de emergencia, contactala de inmediato.' ?></div>
<div class="tarjeta listado">
    <?php if (!$solicitudes): ?><p class="vacio">Sin solicitudes registradas.</p><?php endif ?>
    <?php foreach ($solicitudes as $s): ?>
        <div class="bloque">
            <h3>#<?= $s['id'] ?> · <?= h($s['nombre'].' '.$s['apellido']) ?></h3>
            <p>Solicitud del <?= fechaAr($s['solicitada'],true) ?></p>
            <?php if ($s['entregada']): ?>
                <span class="estado verde">Entregada el <?= fechaAr($s['entregada'],true) ?></span>
            <?php else: ?>
                <span class="estado <?= strtotime($s['vence'])<time()?'rojo':'ambar' ?>">Pendiente · Plazo hasta <?= fechaAr($s['vence'],true) ?></span>
                <?php if ($administrador): ?>
                <form class="grupo" method="post" data-confirmar="¿Confirmás que se verificó la identidad y se entregó la copia autenticada?">
                    <?= csrf('entregar',$s) ?><input name="comprobante" aria-label="Referencia de entrega" maxlength="80" required placeholder="Referencia del comprobante">
                    <button class="boton secundario">Registrar entrega</button>
                </form>
                <?php endif ?>
            <?php endif ?>
        </div>
    <?php endforeach ?>
</div>
