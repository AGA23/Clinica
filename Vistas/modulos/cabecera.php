<?php

// 1. INSTANCIACIÓN DEL CONTROLADOR Y OBTENCIÓN DE DATOS
// Rompemos la dependencia directa con el Modelo. Instanciamos el Controlador correspondiente.
$infoClinica = [];
if (class_exists('ClinicaC')) {
    $clinicaControlador = new ClinicaC();
    // Asumimos que creaste este método en ClinicaC. Si no, devuélveme ClinicaC para refactorizarlo.
    if (method_exists($clinicaControlador, 'VerClinicaC')) {
        $infoClinica = $clinicaControlador->VerClinicaC();
    }
}

// Valor por defecto si la base de datos falla o está vacía
$nombreClinica = !empty($infoClinica['nombre_clinica']) ? $infoClinica['nombre_clinica'] : 'Clínica Médica';

// 2. CONFIGURACIÓN DEL USUARIO (PERFIL Y FOTO)
$rol = $_SESSION["rol"] ?? "";
$foto = $_SESSION["foto"] ?? "";

// Verificamos no solo que la ruta exista en BD, sino que el archivo físico esté en el servidor
$rutaFoto = (!empty($foto) && file_exists($foto)) ? BASE_URL . $foto : BASE_URL . 'Vistas/img/user-default.png';

// 3. ENRUTADOR DEL MENÚ "MI PERFIL"
$perfiles = [
    "Secretario"    => "perfil-secretario", 
    "Administrador" => "perfil-Administrador",
    "Doctor"        => "perfil-Doctor",
    "Paciente"      => "perfil-Paciente"
];
$nombreModulo = $perfiles[$rol] ?? 'inicio';
$urlPerfil = BASE_URL . "index.php?url=" . $nombreModulo;

// 4. RUTA DE SALIDA
// Nota: Si en tu enrutador (index.php) tienes configurada la ruta "salir", lo ideal sería:
// $urlSalir = BASE_URL . "index.php?url=salir";
// Por ahora mantengo tu ruta original para no romper tu sistema.
$urlSalir = BASE_URL . "Vistas/modulos/salir.php";

?>
<header class="main-header">
  
  <a href="<?= BASE_URL ?>index.php?url=inicio" class="logo">
    <span class="logo-mini"><b>CM</b></span>
    <span class="logo-lg"><b><?= htmlspecialchars($nombreClinica) ?></b></span>
  </a>

  <nav class="navbar navbar-static-top">
    
    <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
      <span class="sr-only">Toggle navigation</span>
    </a>

    <div class="navbar-custom-menu">
      <ul class="nav navbar-nav">
        
        <li class="dropdown user user-menu">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <img src="<?= htmlspecialchars($rutaFoto) ?>" class="user-image" alt="Foto de Usuario">
            <span class="hidden-xs">
              <?= htmlspecialchars(($_SESSION["nombre"] ?? "") . " " . ($_SESSION["apellido"] ?? "")); ?>
            </span>
          </a>

          <ul class="dropdown-menu shadow-sm">
            
            <li class="user-header">
              <img src="<?= htmlspecialchars($rutaFoto) ?>" class="img-circle" alt="Foto de Usuario">
              <p>
                <?= htmlspecialchars(($_SESSION["nombre"] ?? "") . " " . ($_SESSION["apellido"] ?? "")); ?>
                <small>Rol: <?= htmlspecialchars($rol); ?></small>
              </p>
            </li>
            
            <li class="user-footer">
              <div class="pull-left">
                <a href="<?= $urlPerfil ?>" class="btn btn-primary btn-flat">
                    <i class="fa fa-user"></i> Mi Perfil
                </a>
              </div>
              <div class="pull-right">
                <a href="<?= $urlSalir ?>" class="btn btn-danger btn-flat">
                    <i class="fa fa-sign-out"></i> Salir
                </a>
              </div>
            </li>
            
          </ul>
        </li>
        
      </ul>
    </div>
  </nav>
</header>