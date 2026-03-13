<?php
// En Vistas/modulos/perfil-Doctor.php

// 1. SEGURIDAD: Validación de rol (usando return y redirección)
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Doctor") {
    echo '<script>window.location = "inicio";</script>';
    return;
}

// 2. LÓGICA DE ACTUALIZACIÓN (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizarPerfilDoctor'])) {
    $actualizarPerfil = new DoctoresC();
    $actualizarPerfil->ActualizarPerfilDoctorC();
}

// 3. CARGA DE DATOS PARA LA VISTA (GET)
$doctor = null;
try {
    $doctorC = new DoctoresC();
    $doctor = $doctorC->ObtenerPerfilDoctorC();

    if (!$doctor) {
        throw new Exception("El perfil no fue encontrado.");
    }
} catch (Exception $e) {
    error_log("Error al cargar perfil de doctor: " . $e->getMessage());
    $_SESSION['mensaje_perfil'] = "Error al cargar los datos del perfil.";
    $_SESSION['tipo_mensaje_perfil'] = "danger";
}
?>

<section class="content-header">
    <h1>Mi Perfil Profesional</h1>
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

    <?php if ($doctor): ?>
    <div class="row">
        <div class="col-md-4">
            
            <div class="box box-primary">
                <div class="box-body box-profile">
                    <?php $fotoPerfil = !empty($doctor['foto']) ? $doctor['foto'] : 'Vistas/img/usuarios/default.png'; ?>
                    <img class="profile-user-img img-responsive img-circle" 
                         src="<?= BASE_URL . $fotoPerfil ?>" 
                         alt="Foto de perfil">
                    
                    <h3 class="profile-username text-center"><?= htmlspecialchars($doctor['nombre'] . ' ' . $doctor['apellido']) ?></h3>
                    <p class="text-muted text-center"><?= htmlspecialchars($doctor['especialidad'] ?? 'Sin especialidad') ?></p>
                    
                    <ul class="list-group list-group-unbordered">
                        <li class="list-group-item">
                            <b>Usuario</b> <span class="pull-right"><?= htmlspecialchars($doctor['usuario']) ?></span>
                        </li>
                        <li class="list-group-item">
                            <b>Email</b> <span class="pull-right"><?= htmlspecialchars($doctor['email'] ?? 'No especificado') ?></span>
                        </li>
                        <li class="list-group-item">
                            <b>Consultorio</b> <span class="pull-right"><?= htmlspecialchars($doctor['nombre_consultorio'] ?? 'No asignado') ?></span>
                        </li>
                        <li class="list-group-item">
                            <b>Matrícula Nac.</b> <span class="pull-right"><?= htmlspecialchars($doctor['matricula_nacional'] ?? 'No especificada') ?></span>
                        </li>
                        <li class="list-group-item">
                            <b>Matrícula Prov.</b> <span class="pull-right"><?= htmlspecialchars($doctor['matricula_provincial'] ?? 'No especificada') ?></span>
                        </li>
                    </ul>
                    <button class="btn btn-primary btn-block" data-toggle="modal" data-target="#modalEditarPerfilDoctor">
                        <b><i class="fa fa-pencil"></i> Editar Perfil</b>
                    </button>
                </div>
            </div>

            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-pencil-square-o"></i> Firma para Documentos</h3>
                </div>
                <div class="box-body text-center">
                    <?php if (!empty($doctor['firma_digital'])): ?>
                        <img src="<?= BASE_URL . htmlspecialchars($doctor['firma_digital']) ?>" class="img-responsive" alt="Firma Digital" style="max-height: 120px; margin: auto; border: 1px solid #eee; padding: 5px; background: white;">
                    <?php else: ?>
                        <p class="text-muted"><i class="fa fa-file-image-o fa-3x" style="margin-bottom: 10px;"></i><br>Aún no ha subido una firma digital.</p>
                        <p class="text-muted"><small>Puede agregarla desde "Editar Perfil".</small></p>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>

        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-clock-o"></i> Mis Horarios de Atención</h3>
                </div>
                <div class="box-body">
                    <p class="text-muted">Aquí se mostrará el panel de horarios configurados para el doctor.</p>
                    </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="modalEditarPerfilDoctor">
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
                        
                        <input type="hidden" name="actualizarPerfilDoctor" value="ok">
                        <input type="hidden" name="idDoctor" value="<?= $doctor['id'] ?>">
                        <input type="hidden" name="passwordActual" value="<?= htmlspecialchars($doctor['clave'] ?? '') ?>">
                        <input type="hidden" name="fotoActual" value="<?= htmlspecialchars($doctor['foto'] ?? '') ?>">
                        <input type="hidden" name="firmaActual" value="<?= htmlspecialchars($doctor['firma_digital'] ?? '') ?>">
                        
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" class="form-control" name="nombreE" value="<?= htmlspecialchars($doctor['nombre'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Apellido *</label>
                            <input type="text" class="form-control" name="apellidoE" value="<?= htmlspecialchars($doctor['apellido'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" class="form-control" name="emailE" value="<?= htmlspecialchars($doctor['email'] ?? '') ?>" required>
                        </div>

                        <hr>
                        
                        <div class="form-group">
                            <label>Nueva Contraseña:</label>
                            <input type="password" class="form-control" name="clave" placeholder="Dejar en blanco para conservar la actual">
                        </div>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Foto de Perfil:</label>
                                    <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/jpg">
                                    <p class="help-block text-sm">Formato: JPG, PNG.</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Firma Digital:</label>
                                    <input type="file" name="firma_digital" class="form-control" accept="image/png">
                                    <p class="help-block text-sm">Formato recomendado: PNG transparente.</p>
                                </div>
                            </div>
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