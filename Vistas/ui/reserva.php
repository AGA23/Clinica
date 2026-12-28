<?php
$opciones = $agenda->profesionales();
$practicas = $agenda->practicas($opciones);
$programada = $reserva['id_practica'] ?? null;
$ficha = $elegido ? $pacientes->ficha($elegido) : null;
$anterior = null;
if (!$ficha && $recepcion && ($valores['accion']??'')==='reservar'
    && preg_match('/^[1-9][0-9]{0,9}$/D',$valores['paciente']??'')) {
    $anterior = $pacientes->opcionReserva((int)$valores['paciente']);
}
?>
<dialog id="reservar" aria-label="Reserva de turno" <?= ($elegido && !$portal)||$edicion||isset($_GET['nuevo'])?'data-auto':'' ?>>
    <div class="encabezado"><h2><?= $edicion?'Reprogramar turno':'Nuevo turno' ?></h2><?= cerrar() ?></div>
    <?php if (!$opciones): ?>
        <p><?= $portal ? 'No hay profesionales disponibles. Contactá a recepción para coordinar tu turno.' : 'No hay profesionales con consultorio activo. Revisá la asignación y los horarios.' ?></p>
        <?php if ($portal) echo contactoRecepcion($reserva,$correoClinica); ?>
    <?php elseif ($programada && !isset($practicas[$programada])): ?>
        <p>La práctica reservada ya no tiene profesionales y consultorios habilitados. El turno se conserva.
            <?= $portal?'Contactá a recepción para coordinar una alternativa.':'Revisá las asignaciones con administración antes de reprogramar.' ?></p>
        <?php if ($portal) echo contactoRecepcion($reserva,$correoClinica); ?>
    <?php else: ?>
    <form method="post" id="form-turno" class="formulario" data-previo="<?= h($reserva ? ($reserva['id_cobertura_aplicada']??'particular') : '') ?>">
        <?= csrf('reservar',$reserva) ?>
        <?php if ($programada && $reserva['practica_programada']!==$practicas[$programada]['nombre']): ?>
            <p class="todo">Tu reserva figura como «<?= h($reserva['practica_programada']) ?>». La práctica cambió de nombre. Revisá la nueva denominación y duración antes de guardar.</p>
        <?php endif ?>
        <?php if ($ficha): ?>
            <?= oculto('paciente',$elegido) ?>
            <div class="todo destacado"><?= icono('user-round').h($ficha['apellido'].', '.$ficha['nombre'].' · '.$ficha['numero_documento']) ?></div>
        <?php else: ?>
            <label class="todo">Buscar paciente<input type="search" data-buscar placeholder="Nombre, apellido o documento" autocomplete="off"></label>
            <label class="todo">Paciente<select name="paciente" required>
                <option value="">Ingresá al menos dos caracteres</option>
                <?php if ($anterior): ?><option selected value="<?= $anterior['id'] ?>"><?= h($anterior['apellido'].', '.$anterior['nombre'].' · '.$anterior['numero_documento']) ?></option><?php endif ?>
            </select></label>
        <?php endif ?>
        <label class="todo">Motivo de la reserva
            <select name="practica">
                <?php if (!$programada): ?><option value="">Consulta general</option><?php endif ?>
                <?php foreach ($practicas as $clave=>$practica):
                    if ($programada && $programada!==$clave) continue; ?>
                    <option value="<?= $clave ?>" data-minutos="<?= $practica['minutos'] ?>"
                            data-nombre="<?= h($practica['nombre']) ?>" data-pares="<?= h(implode(',', $practica['pares'])) ?>"
                            <?= $programada===$clave?'selected':'' ?>><?= h($practica['nombre']) ?> · <?= $practica['minutos'] ?> min</option>
                <?php endforeach ?>
            </select>
        </label>
        <?= oculto('nombre_practica','') ?>
        <label class="todo">Profesional y consultorio
            <select name="doctor" required>
                <?php foreach ($opciones as $op): ?>
                <option value="<?= $op['id'] ?>" data-sede="<?= $op['sede'] ?>" <?= $reserva && $reserva['id_doctor']===$op['id']&&$reserva['id_consultorio']===$op['sede']?'selected':'' ?>><?= h($op['profesional'].' · '.$op['consultorio']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <?= oculto('sede','') ?>
        <label>Fecha<input type="date" name="fecha" value="<?= max($hoy,$fecha) ?>" min="<?= $hoy ?>" required></label>
        <label>Duración<select name="duracion">
            <?php $minutos = $reserva?(strtotime($reserva['fin'])-strtotime($reserva['inicio']))/60:30;
            foreach ($portal?[$minutos]:array_unique([15,30,45,60,90,120,$minutos]) as $duracion): ?>
                <option value="<?= $duracion ?>" <?= $duracion==$minutos?'selected':'' ?>><?= $duracion ?> minutos</option>
            <?php endforeach ?>
        </select></label>
        <label class="todo">Horario disponible<select name="hora" required></select></label>
        <label class="todo">Cobertura del turno<select name="cobertura" required></select></label>
        <small class="todo" aria-live="polite" data-resultado>La vigencia se consulta en la ficha local. Confirmá la autorización con la entidad.</small>
        <button type="submit" class="boton todo" disabled><?= icono('calendar-check') ?> Guardar turno</button>
        <button type="button" class="enlace todo" data-reintentar hidden><?= icono('refresh-cw') ?> Reintentar consulta</button>
    </form>
    <?php endif ?>
</dialog>
