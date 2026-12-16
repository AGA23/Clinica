<div class="encabezado"><div><h1>Mi cuenta</h1><p><?= h($_SESSION['nombre'].' '.$_SESSION['apellido'].' · '.$rol) ?></p></div></div>
<div class="tarjeta bloque">
    <h2>Cambiar contraseña</h2>
    <p>Al guardar tendrás que volver a iniciar sesión en todos los dispositivos.</p>
    <form class="formulario" method="post"><?= csrf('clave') ?>
        <label>Contraseña actual<input name="actual" type="password" autocomplete="current-password" required></label>
        <label>Nueva contraseña<input name="nueva" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
        <button class="boton">Cambiar contraseña</button>
    </form>
</div>

<?php if ($rol==='Paciente'):
    $preferencia = $db->fila('SELECT p.recordatorios,u.email FROM pacientes p JOIN usuarios u ON u.id=p.id_usuario WHERE p.id=?',[$_SESSION['perfil']]); ?>
<div class="tarjeta bloque">
    <h2>Recordatorios por correo</h2>
    <p>Si aceptás, la clínica podrá enviarte datos de tus turnos a <?= h($preferencia['email']??'tu correo registrado') ?>. Podés cambiar esta preferencia cuando quieras.</p>
    <form method="post">
        <?= csrf('avisos').oculto('recordatorios',$preferencia['recordatorios']?'0':'1') ?>
        <button class="boton secundario"><?= $preferencia['recordatorios']?'Dejar de recibir correos':'Aceptar recordatorios' ?></button>
    </form>
</div>
<?php endif ?>
