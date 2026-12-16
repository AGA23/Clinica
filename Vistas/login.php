<!doctype html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Cpath fill='%232260b4' d='M13 2h14v11h11v14H27v11H13V27H2V13h11z'/%3E%3C/svg%3E">
    <base href="<?= h(BASE_URL) ?>">
<script src="Vistas/ui/tema.js"></script>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Ingresar · Clínica</title>
    <link rel="stylesheet" href="Vistas/ui/clinica.css">
    <script defer src="Vistas/ui/clinica.js"></script>
</head>
<body class="acceso">
<main class="ingreso">
    <?= selectorTema() ?>
    <section class="portada">
        <div class="identidad"><?= marca() ?>Clínica</div>
        <div class="presentacion">
            <span class="sobretitulo">Gestión de salud</span>
            <h1>Tu clínica,<br>en un solo lugar.</h1>
            <p>Turnos, coberturas e historias clínicas.</p>
        </div>
        <?php require __DIR__.'/ui/paisaje.php' ?>
    </section>
    <section class="autenticacion">
        <form method="post" action="inicio">
            <?= csrf() ?>
            <div class="insignia"><?= icono('lock-keyhole') ?></div>
            <h2>Iniciar sesión</h2>
            <p>Ingresá con tu cuenta para continuar.</p>
            <?php if ($error): ?><div role="alert" class="aviso mal"><?= h($error) ?></div><?php endif ?>
            <label>Usuario
                <span class="campo"><?= icono('user-round') ?><input name="usuario-Ing" maxlength="100" autocomplete="username" placeholder="Tu usuario" required></span>
            </label>
            <label for="clave">Contraseña</label>
            <span class="campo"><?= icono('lock-keyhole') ?><input type="password" id="clave" name="clave-Ing" autocomplete="current-password" placeholder="Tu contraseña" required>
                <button class="solo" type="button" data-ver aria-label="Mostrar contraseña"><?= icono('eye').icono('eye-off') ?></button>
            </span>
            <button class="boton ancho">Ingresar <?= icono('arrow-right') ?></button>
            <details><summary>¿Necesitás ayuda para ingresar?</summary><p>Contactá a la administración de tu clínica para recuperar el acceso. Nunca compartas tu contraseña.</p></details>
        </form>
        <small><?= icono('shield-check') ?> Acceso exclusivo para usuarios autorizados</small>
    </section>
</main>
</body></html>
