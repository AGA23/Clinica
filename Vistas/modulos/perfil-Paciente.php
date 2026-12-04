<?php

// 1. SEGURIDAD: Validación de rol
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Paciente") {
    echo '<script>window.location = "inicio";</script>';
    return;
}

// 2. LÓGICA DE ACTUALIZACIÓN (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizarPerfilPaciente'])) {
    $pacienteController = new PacientesC();
    $pacienteController->ActualizarPerfilPacienteC();
}

// 3. CARGA DE DATOS PARA LA VISTA (GET)
$paciente = null;
try {
    $pacienteC = new PacientesC();
    $paciente = $pacienteC->VerPerfilPacienteC();

    if (!$paciente) {
        throw new Exception("El perfil del paciente no fue encontrado.");
    }
} catch (Exception $e) {
    error_log("Error al cargar perfil de paciente: " . $e->getMessage());
    $_SESSION['mensaje_perfil'] = "No se pudieron cargar los datos del perfil.";
    $_SESSION['tipo_mensaje_perfil'] = "danger";
}
?>

<section class="content-header">
    <h1>Mi Perfil</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Mi Perfil</li>
    </ol>
</section>

<section class="content">
    
    <?php if (isset($_SESSION['mensaje_perfil'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_perfil'] ?? 'info') ?> alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <?= htmlspecialchars($_SESSION['mensaje_perfil']) ?>
        </div>
        <?php unset($_SESSION['mensaje_perfil'], $_SESSION['tipo_mensaje_perfil']); ?>
    <?php endif; ?>

    <?php if ($paciente): ?>
    <div class="row">
        <div class="col-md-4">
            <div class="box box-primary">
                <div class="box-body box-profile">
                    <?php $fotoPerfil = !empty($paciente['foto']) ? $paciente['foto'] : 'Vistas/img/usuarios/default.png'; ?>
                    <img class="profile-user-img img-responsive img-circle" 
                         src="<?= BASE_URL . htmlspecialchars($fotoPerfil) ?>" 
                         alt="Foto de perfil">
                    
                    <h3 class="profile-username text-center"><?= htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellido']) ?></h3>
                    <p class="text-muted text-center">Paciente</p>
                    
                    <button class="btn btn-primary btn-block" data-toggle="modal" data-target="#modalEditarPerfil">
                        <b><i class="fa fa-pencil"></i> Editar Perfil</b>
                    </button>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Mi Información</h3>
                </div>
                <div class="box-body">
                    <strong><i class="fa fa-user margin-r-5"></i> Usuario</strong>
                    <p class="text-muted"><?= htmlspecialchars($paciente['usuario']) ?></p>
                    <hr>

                    <strong><i class="fa fa-id-card-o margin-r-5"></i> Documento de Identidad</strong>
                    <p class="text-muted">
                        <?= htmlspecialchars(($paciente['tipo_documento'] ?? '') . ' ' . ($paciente['numero_documento'] ?? 'No registrado')) ?>
                        <br>
                        <small>Para modificar este dato, por favor contacte a la administración.</small>
                    </p>
                    <hr>

                    <strong><i class="fa fa-envelope margin-r-5"></i> Correo Electrónico</strong>
                    <p class="text-muted"><?= !empty($paciente['correo']) ? htmlspecialchars($paciente['correo']) : 'No registrado' ?></p>
                    <hr>
                    
                    <strong><i class="fa fa-phone margin-r-5"></i> Teléfono</strong>
                    <p class="text-muted"><?= !empty($paciente['telefono']) ? htmlspecialchars($paciente['telefono']) : 'No registrado' ?></p>
                    <hr>
                    
                    <strong><i class="fa fa-map-marker margin-r-5"></i> Dirección</strong>
                    <p class="text-muted"><?= !empty($paciente['direccion']) ? htmlspecialchars($paciente['direccion']) : 'No registrada' ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditarPerfil">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" enctype="multipart/form-data" action="">
                    <!-- CSRF TOKEN -->
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                    
                    <div class="modal-header bg-primary">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true" style="color: white;">&times;</span>
                        </button>
                        <h4 class="modal-title">Editar Mi Perfil</h4>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="actualizarPerfilPaciente" value="ok">
                        <input type="hidden" name="idPaciente" value="<?= (int) $paciente['id'] ?>">
                        <input type="hidden" name="fotoActual" value="<?= htmlspecialchars($paciente['foto'] ?? '') ?>">
                        <!-- ELIMINADO: <input type="hidden" name="claveActual" ...> -->

                        <div class="form-group"><label>Nombre *</label><input type="text" class="form-control" name="nombreE" value="<?= htmlspecialchars($paciente['nombre']) ?>" required></div>
                        <div class="form-group"><label>Apellido *</label><input type="text" class="form-control" name="apellidoE" value="<?= htmlspecialchars($paciente['apellido']) ?>" required></div>
                        <div class="form-group"><label>Usuario *</label><input type="text" class="form-control" name="usuarioE" value="<?= htmlspecialchars($paciente['usuario']) ?>" required></div>
                        <div class="form-group"><label>Nueva Contraseña</label><input type="password" class="form-control" name="claveE" placeholder="Dejar en blanco para no cambiar"><p class="help-block">Mínimo 6 caracteres</p></div>
                        <div class="form-group"><label>Correo</label><input type="email" class="form-control" name="correoE" value="<?= htmlspecialchars($paciente['correo'] ?? '') ?>"></div>
                        <div class="form-group"><label>Teléfono</label><input type="text" class="form-control" name="telefonoE" value="<?= htmlspecialchars($paciente['telefono'] ?? '') ?>"></div>
                        <div class="form-group"><label>Dirección</label><textarea class="form-control" name="direccionE" rows="2"><?= htmlspecialchars($paciente['direccion'] ?? '') ?></textarea></div>
                        <div class="form-group"><label>Foto</label><input type="file" name="fotoE" class="form-control" accept="image/jpeg,image/png"><p class="help-block">Formatos JPG, PNG. Máx 2MB</p></div>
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
        <div class="alert alert-danger"><strong>Error:</strong> No se pudieron cargar los datos del perfil en este momento.</div>
    <?php endif; ?>
</section>