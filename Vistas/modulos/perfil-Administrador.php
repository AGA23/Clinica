<?php
// En Vistas/modulos/perfil-Administrador.php

// 1. SEGURIDAD: Validación de rol (usando return)
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Administrador") {
    echo '<script>window.location = "inicio";</script>';
    return;
}

// 2. LÓGICA DE ACTUALIZACIÓN (POST)
// El autoloader carga la clase AdminC automáticamente, no necesitas require_once
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizarPerfilAdmin'])) {
    $adminController = new AdminC();
    $adminController->ActualizarPerfilAdminC();
}

// 3. CARGA DE DATOS PARA LA VISTA (GET)
try {
    $adminC = new AdminC();
    $admin = $adminC->ObtenerPerfilAdminC();
} catch (Exception $e) {
    $_SESSION['mensaje_perfil'] = "Error al cargar los datos del perfil.";
    $_SESSION['tipo_mensaje_perfil'] = "danger";
    $admin = null;
}
?>

<section class="content-header">
    <h1>Mi Perfil de Administrador</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Mi Perfil</li>
    </ol>
</section>

<section class="content">
    
    <?php if (isset($_SESSION['mensaje_perfil'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_perfil']) ?> alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <?= htmlspecialchars($_SESSION['mensaje_perfil']) ?>
        </div>
        <?php unset($_SESSION['mensaje_perfil'], $_SESSION['tipo_mensaje_perfil']); ?>
    <?php endif; ?>

    <?php if ($admin): ?>
    <div class="row">
        <div class="col-md-4">
            <div class="box box-primary">
                <div class="box-body box-profile">
                    <?php 
                    // Validación de imagen por defecto usando BASE_URL
                    $fotoPerfil = !empty($admin['foto']) ? $admin['foto'] : 'Vistas/img/usuarios/default.png'; 
                    ?>
                    <img class="profile-user-img img-responsive img-circle" 
                         src="<?= BASE_URL . $fotoPerfil ?>" 
                         alt="Foto de perfil">
                    
                    <h3 class="profile-username text-center"><?= htmlspecialchars($admin['nombre'] . ' ' . $admin['apellido']) ?></h3>
                    <p class="text-muted text-center">Administrador del Sistema</p>
                    
                    <button class="btn btn-primary btn-block" data-toggle="modal" data-target="#modalEditarPerfilAdmin">
                        <b><i class="fa fa-pencil"></i> Editar Perfil</b>
                    </button>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Información de la Cuenta</h3>
                </div>
                <div class="box-body">
                    <strong><i class="fa fa-user margin-r-5"></i> Usuario de Acceso</strong>
                    <p class="text-muted"><?= htmlspecialchars($admin['usuario']) ?></p>
                    <hr>
                    <strong><i class="fa fa-shield margin-r-5"></i> Rol</strong>
                    <p class="text-muted"><?= htmlspecialchars($admin['rol']) ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditarPerfilAdmin">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-header bg-primary">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true" style="color: white;">&times;</span>
                        </button>
                        <h4 class="modal-title">Editar Mi Perfil</h4>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="actualizarPerfilAdmin" value="ok">
                        <input type="hidden" name="idAdmin" value="<?= $admin['id'] ?>">
                        <input type="hidden" name="claveActual" value="<?= $admin['clave'] ?>">
                        <input type="hidden" name="fotoActual" value="<?= $admin['foto'] ?>">

                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" class="form-control" name="nombreE" value="<?= htmlspecialchars($admin['nombre']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Apellido *</label>
                            <input type="text" class="form-control" name="apellidoE" value="<?= htmlspecialchars($admin['apellido']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Usuario *</label>
                            <input type="text" class="form-control" name="usuarioE" value="<?= htmlspecialchars($admin['usuario']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Nueva Contraseña</label>
                            <input type="password" class="form-control" name="claveE" placeholder="Dejar en blanco para conservar la actual">
                        </div>
                        <div class="form-group">
                            <label>Foto de Perfil</label>
                            <input type="file" name="fotoE" accept="image/jpeg,image/png,image/jpg">
                            <p class="help-block">Formatos soportados: JPG, PNG.</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php else: ?>
        <div class="alert alert-danger">
            <h4><i class="icon fa fa-ban"></i> Error Crítico</h4>
            No se pudieron cargar los datos del perfil.
        </div>
    <?php endif; ?>
</section>