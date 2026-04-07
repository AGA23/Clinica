<?php

$url = $_GET['url'] ?? 'inicio';
if ($url === '') $url = 'inicio';

$rol = $_SESSION['rol'] ?? '';

$mapa_menus = [
    'Administrador' => 'menuAdmin.php',
    'Doctor'        => 'menuDoctor.php',
    'Paciente'      => 'menuPaciente.php',
    'Secretario'    => 'menuSecretarios.php',
];

if (!isset($mapa_menus[$rol])) {
    session_destroy();
    header("Location: " . BASE_URL);
    exit();
}

$menuPath = VIEWS_PATH . "modulos/" . $mapa_menus[$rol];

$rutasPermitidas = [

    'Administrador' => [
        'inicio','obras-sociales','calendario','historial-d',
        'reportes','exportar-reportes','secretarios','admins',
        'doctores','consultorios','tratamientos','medicamentos',
        'pacientes','citas-log','plantillas-correo','clinica',
        'plantillas-documentos','salir','perfil','perfil-Administrador',
        'paciente','editar-paciente'
    ],

    'Secretario' => [
        'inicio','calendario','historial-d','reportes',
        'pacientes','doctores','consultorios','tratamientos',
        'plantillas-correo','salir','perfil','perfil-Secretario',
        'paciente','editar-paciente'
    ],

    'Doctor' => [
        'inicio','calendario','mis-pacientes','historial-d',
        'historia-clinica','salir','perfil','perfil-Doctor',
        'paciente'
    ],

    'Paciente' => [
        'inicio','citas','mi-historia-clinica','perfil-Paciente',
        'salir','historial','Ver-consultorios'
    ],

];

$moduloPath = VIEWS_PATH . "modulos/404.php";

if (isset($rutasPermitidas[$rol]) && in_array($url, $rutasPermitidas[$rol])) {

    $rutaArchivo = VIEWS_PATH . "modulos/" . $url . ".php";

    if (file_exists($rutaArchivo)) {
        $moduloPath = $rutaArchivo;
    }

} else {

    header("Location: " . BASE_URL . "index.php?url=inicio");
    exit();

}

?>
<!DOCTYPE html>
<html lang="es">
<head>

    <meta charset="utf-8">
    <title>Clinica - <?= htmlspecialchars($rol) ?></title>
    <base href="<?= BASE_URL ?>">

    <!--
        BASE_URL se define como var (no const) para que sea accesible
        como variable global desde cualquier archivo .js externo.
    -->
    <script>
        var BASE_URL = "<?= BASE_URL ?>";
    </script>

    <link rel="stylesheet" href="Vistas/bower_components/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="Vistas/bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="Vistas/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css">
    <link rel="stylesheet" href="Vistas/bower_components/select2/dist/css/select2.min.css">
    <link rel="stylesheet" href="Vistas/dist/css/AdminLTE.min.css">
    <link rel="stylesheet" href="Vistas/dist/css/skins/skin-blue.min.css">
    <link rel="stylesheet" href="Vistas/plugins/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="Vistas/bower_components/fullcalendar/dist/fullcalendar.min.css">

</head>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

    <?php include VIEWS_PATH . 'modulos/cabecera.php'; ?>

    <?php
    if (file_exists($menuPath)) {
        include $menuPath;
    }
    ?>

    <div class="content-wrapper">
        <?php include $moduloPath; ?>
    </div>

    <footer class="main-footer">
        <strong>Clinica &copy; <?= date('Y') ?></strong>
    </footer>

</div>

<!--
    SCRIPTS GLOBALES — disponibles en todos los módulos.
    IMPORTANTE: calendario.js NO se incluye acá porque solo
    debe cargarse en el módulo calendario.php via $scriptDinamico.
    Incluirlo acá causaría doble instancia de FullCalendar.
-->
<script src="Vistas/bower_components/jquery/dist/jquery.min.js"></script>
<script src="Vistas/bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="Vistas/bower_components/datatables.net/js/jquery.dataTables.min.js"></script>
<script src="Vistas/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
<script src="Vistas/bower_components/select2/dist/js/select2.full.min.js"></script>
<script src="Vistas/plugins/sweetalert2/sweetalert2.all.min.js"></script>
<script src="Vistas/bower_components/chart.js/Chart.js"></script>
<script src="Vistas/bower_components/moment/moment.js"></script>
<script src="Vistas/bower_components/fullcalendar/dist/fullcalendar.min.js"></script>
<script src="Vistas/bower_components/fullcalendar/dist/locale/es.js"></script>
<script src="Vistas/dist/js/adminlte.min.js"></script>

<script src="Vistas/js/plantilla.js"></script>
<script src="Vistas/js/gestorImagenes.js"></script>
<script src="Vistas/js/gestorConsultorios.js"></script>
<script src="Vistas/js/historiaClinica.js"></script>
<script src="Vistas/js/medicamentos.js"></script>


<!--
    $scriptDinamico: cada módulo inyecta acá su JS específico.
    El módulo calendario.php carga calendario.js desde acá,
    garantizando una sola instancia de FullCalendar.
-->
<?php
global $scriptDinamico;
if (isset($scriptDinamico)) echo $scriptDinamico;
?>

</body>
</html>