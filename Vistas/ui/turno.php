<dialog id="turno-<?= $id ?>" aria-label="Detalle del turno">
    <div class="encabezado"><h2>Turno #<?= $id ?></h2><?= cerrar() ?></div>
    <span class="estado <?= $etiquetas[$estado] ?>"><?= icono($iconosEstado[$estado]).h($textoEstado[$estado]) ?></span>
    <?php if (!$t['profesional_activo'] && in_array($estado,['Pendiente','En Espera','En Curso'],true)): ?>
        <p class="aviso mal"><?= $portal?'Contactá a recepción para coordinar tu atención.':'Profesional sin acceso. Revisá la continuidad de la atención con administración.' ?></p>
        <?php if ($portal) echo contactoRecepcion($t,$correoClinica); ?>
        <?php if ($recepcion): ?><a class="enlace" href="pacientes?id=<?= $t['id_paciente'] ?>">Ver ficha y contacto del paciente</a><?php endif ?>
    <?php endif ?>
    <dl class="pares">
        <dt>Fecha y hora</dt><dd><?= fechaAr($t['inicio'],true) ?> a <?= substr($t['fin'],11,5) ?></dd>
        <?php if ($t['id_practica']): ?><dt>Práctica reservada</dt><dd><?= h($t['practica_programada']) ?></dd><?php endif ?>
        <dt>Paciente</dt><dd><?= h($t['paciente']) ?></dd>
        <dt>Profesional</dt><dd><?= h($t['profesional']) ?></dd>
        <dt>Consultorio</dt><dd><?= h($t['consultorio']) ?></dd>
        <dt>Cobertura</dt><dd><?= h($t['obra_social_snapshot']??'Particular') ?> <?= h($t['plan_snapshot']) ?></dd>
        <?php if ($t['id_cobertura_aplicada'] && $rol!=='Doctor'): ?>
        <dt>Autorización</dt><dd><?= h($t['autorizacion']??'Sin verificar') ?> <?= h($t['codigo']) ?></dd>
        <?php if ($t['coseguro']!==null): ?><dt>Coseguro</dt><dd>ARS <?= number_format((float)$t['coseguro'],2,',','.') ?></dd><?php endif ?>
        <?php endif ?>
    </dl>
    <?php if ($recepcion && in_array($estado,['Pendiente','En Espera'],true)): ?>
        <?php if (!$t['vigente']): ?>
            <div class="aviso mal" role="alert"><?= icono('shield-alert') ?> La afiliación no está vigente para esta fecha. Actualizá la cobertura del turno antes de registrar la llegada.</div>
        <?php endif ?>
        <details class="verificacion" data-cambiar-cobertura data-paciente="<?= $t['id_paciente'] ?>"
            data-dia="<?= h($dia) ?>" data-actual="<?= h($t['id_cobertura_aplicada']??'particular') ?>">
            <summary><?= icono('shield-plus') ?> Cambiar cobertura del turno</summary>
            <p>Se conservan la fecha, el horario y el profesional. La autorización anterior queda en el historial.</p>
            <form method="post" class="formulario" data-confirmar="¿Confirmás el cambio de cobertura para este turno? La autorización anterior dejará de aplicarse.">
                <?= csrf('cambiarCobertura',$t) ?>
                <label class="todo">Nueva cobertura
                    <select name="cobertura" required disabled><option value="">Consultando…</option></select>
                </label>
                <small class="todo" data-resultado role="status"></small>
                <div class="todo separados">
                    <a class="enlace" href="pacientes?id=<?= $t['id_paciente'] ?>">Ver ficha</a>
                    <button class="boton suave" disabled>Guardar cobertura</button>
                </div>
            </form>
        </details>
    <?php endif ?>
    <?php if ($recepcion && $t['vigente'] && $t['id_cobertura_aplicada'] && in_array($estado,['Pendiente','En Espera'],true)): ?>
        <details class="verificacion"><summary>Registrar verificación de cobertura</summary>
            <p>Ingresá la respuesta obtenida de la entidad. Si cambia el turno, repetí la verificación.</p>
            <form class="formulario" method="post">
                <?= csrf('verificar',$t).oculto('fecha',$dia) ?>
                <label class="todo">Resultado<select name="estado" required>
                    <?php foreach (['Pendiente','Autorizada','Rechazada','No requiere'] as $valor): ?><option><?= $valor ?></option><?php endforeach ?>
                </select></label>
                <label>Código de autorización<input name="codigo" maxlength="60"></label>
                <label>Coseguro (ARS)<input name="coseguro" placeholder="0,00" inputmode="decimal"></label>
                <button class="boton suave todo">Guardar verificación</button>
            </form>
        </details>
    <?php endif ?>
    <div class="acciones">
    <?php if ($estado==='Pendiente' && ($recepcion || ($portal && strtotime($t['inicio'])>time()))): ?>
        <a class="boton secundario" href="calendario?fecha=<?= $dia ?>&amp;editar=<?= $id ?>"><?= icono('calendar-clock') ?> Reprogramar</a>
    <?php endif ?>
    <?php if ($dia===$hoy && $recepcion && $t['profesional_activo'] && $t['vigente'] && $estado==='Pendiente'): ?>
        <form method="post">
            <?= csrf('recibir',$t).oculto('fecha',$dia) ?>
            <?php if ($t['autorizacion']==='Rechazada'): ?>
                <div class="aviso mal" role="alert">Autorización rechazada. Cambiá la cobertura, registrá una nueva respuesta o dejá constancia del seguimiento.</div>
                <label class="confirmar-rechazo"><input type="checkbox" required name="revisar_rechazo" value="1">
                    Confirmo la llegada con el rechazo pendiente de gestión.</label>
            <?php endif ?>
            <button class="boton">Registrar llegada</button>
        </form>
    <?php endif ?>
    <?php if ($recepcion && $estado==='Pendiente' && strtotime($t['fin'])<=time()): ?>
        <form method="post" data-confirmar="¿Registrar la ausencia?"><?= csrf('ausente',$t).oculto('fecha',$dia) ?><button class="boton secundario">Marcar ausente</button></form>
    <?php endif ?>
    <?php if ($rol==='Doctor' && $estado==='En Espera' && $dia===$hoy): ?>
        <form method="post"><?= csrf('iniciar',$t).oculto('fecha',$dia) ?><button class="boton">Iniciar atención</button></form>
    <?php endif ?>
    </div>
    <?php if ($rol==='Doctor' && $estado==='En Curso'): ?>
        <?php $tratamientosPorSede[$t['id_consultorio']] ??= $historia->tratamientos($t['id_consultorio']);
            $presentaciones ??= $historia->presentaciones(); ?>
        <?php $condiciones=$historia->condiciones($t['id_paciente']); ?>
        <form method="post" data-confirmar="¿Cerrar la atención? Solo se podrán agregar anexos." class="formulario">
            <?= csrf('finalizar',$t).oculto('fecha',$dia) ?>
            <div class="verificacion todo">
                <strong>Antecedentes registrados</strong>
                <?php if (!$condiciones): ?><p>Sin registros. Confirmar con el paciente.</p><?php endif ?>
                <?php foreach ($condiciones as $condicion): ?>
                    <p><?= h($condicion['tipo'].' · '.$condicion['nombre']) ?></p>
                    <?php if ($condicion['fecha_verificacion']): ?>
                        <small>Verificado por <?= h($condicion['profesional']) ?> · <?= fechaAr($condicion['fecha_verificacion'],true) ?></small>
                    <?php else: ?>
                        <label class="revision"><input type="checkbox" name="verificados[]" value="<?= $condicion['id_condicion'] ?>">
                            Verifiqué este antecedente. Registrar al cerrar la atención.</label>
                    <?php endif ?>
                <?php endforeach ?>
            </div>
            <label class="todo">Evolución clínica<textarea name="evolucion" maxlength="12000" rows="6" required></textarea></label>
            <label>Peso (kg)<input type="number" name="peso" min="0.01" step="0.01" max="999.99"></label>
            <label>Talla (cm)<input name="talla" type="number" min="1" max="300"></label>
            <label>Presión (mmHg)<input name="presion" placeholder="120/80" pattern="[0-9]{1,3}/[0-9]{1,3}"></label>
            <label>Tratamiento realizado
                <select name="tratamiento">
                    <option value="">Sin especificar</option>
                    <?php foreach ($tratamientosPorSede[$t['id_consultorio']] as $tr): ?>
                        <option value="<?= $tr['id'] ?>"><?= h($tr['nombre']).($tr['profesional']?' · Mi práctica':'').($tr['sede']?' · Sede':'') ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <?php if ($presentaciones): ?>
            <label class="todo">Medicación del catálogo
                <select name="presentacion">
                    <option value="">Sin seleccionar</option>
                    <?php foreach ($presentaciones as $mp): ?>
                        <option value="<?= $mp['id'] ?>"><?= h($mp['nombre_generico'].' · '.$mp['presentacion']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <?php endif ?>
            <label class="todo">Medicación fuera del catálogo (opcional)<input name="medicamento" maxlength="255"></label>
            <label class="todo">Observaciones de medicación<input name="indicaciones" maxlength="2000"></label>
            <small class="todo">Este registro no emite recetas. Solo las presentaciones habilitadas del catálogo admiten una gestión de cobertura desde Mis atenciones.</small>
            <button class="boton todo"><?= icono('lock-keyhole') ?> Cerrar atención</button>
        </form>
    <?php endif ?>
    <?php if (in_array($estado,['Pendiente','En Espera'],true) && (!$portal || ($estado==='Pendiente' && strtotime($t['inicio'])>time()))): ?>
        <details class="cancelacion"><summary>Cancelar turno</summary>
            <form method="post" data-confirmar="¿Confirmás la cancelación del turno?">
                <?= csrf('cancelar',$t).oculto('fecha',$dia) ?>
                <label>Motivo administrativo<input name="motivo" maxlength="255" required placeholder="Sin incluir datos clínicos"></label>
                <button class="boton peligro">Confirmar cancelación</button>
            </form>
        </details>
    <?php endif ?>
</dialog>
