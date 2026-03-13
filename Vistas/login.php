<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Clínica Médica - Iniciar Sesión</title>
    <base href="<?= BASE_URL ?>">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    
    <link rel="stylesheet" href="Vistas/bower_components/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="Vistas/bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="Vistas/dist/css/AdminLTE.min.css">
</head>
<body class="hold-transition login-page">
    <div class="login-box">
        <div class="login-logo">
            <b>Clínica</b>Médica
        </div>
        
        <div class="login-box-body">
            <p class="login-box-msg">Inicia sesión para continuar</p>

            <form method="post" action="">
                <div class="form-group has-feedback">
                    <input type="text" name="usuario-Ing" class="form-control" placeholder="Usuario" required autocomplete="off">
                    <span class="glyphicon glyphicon-user form-control-feedback"></span>
                </div>
                
                <div class="form-group has-feedback">
                    <input type="password" name="clave-Ing" class="form-control" placeholder="Contraseña" required>
                    <span class="glyphicon glyphicon-lock form-control-feedback"></span>
                </div>
                
                <div class="row">
                    <div class="col-xs-12">
                        <button type="submit" class="btn btn-primary btn-block btn-flat">Iniciar Sesión</button>
                    </div>
                </div>

                <?php
                if (isset($_POST["usuario-Ing"]) && isset($_POST["clave-Ing"])) {
                    // Aquí asumimos que tienes un controlador general para el ingreso
                    // Si tu clase se llama diferente, ajusta el nombre aquí.
                    $ingreso = new AdminC(); 
                    $ingreso->IngresarC();
                }
                ?>
            </form>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger text-center" style="margin-top: 20px;">
                    <?php
                    $errors = [
                        '1' => 'Usuario o contraseña incorrectos.', 
                        '2' => 'Ambos campos son requeridos.',
                        '3' => 'Acceso denegado o sesión expirada.'
                    ];
                    // Si el error no está en el array, muestra un error genérico para evitar inyección XSS
                    echo $errors[$_GET['error']] ?? 'Error de validación desconocido.';
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="Vistas/bower_components/jquery/dist/jquery.min.js"></script>
    <script src="Vistas/bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
</body>
</html>