<?php
// 1. SEGURIDAD: Validación de rol
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Doctor") {
    echo '<script>window.location = "inicio";</script>';
    return;
}

$doctorC = new DoctoresC();

// 2. PROCESAMIENTO DE ACCIONES (POST)
// ARQUITECTURA: Delegamos la lógica al controlador inyectando los datos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizarPerfilDoctor'])) {
    $doctorC->ActualizarPerfilDoctorC($_POST, $_FILES);
}

// 3. CARGA DE DATOS MEDIANTE VIEWMODEL
// Este método centraliza la seguridad y prepara el array de horarios agrupados
$datosVista      = $doctorC->PrepararVistaPerfilC();
$doctor          = $datosVista['doctor'];
$horariosPorSede = $datosVista['horariosPorSede'];
?>

<style>
    /* Estilos para la Grilla de Horarios Moderna */
    .schedule-card { border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 25px; border-top: 3px solid #3c8dbc !important; }
    .schedule-venue-title { padding: 15px; border-bottom: 1px solid #f4f4f4; background-color: #fcfcfc; }
    .schedule-venue-title h4 { margin: 0; color: #333; font-weight: 700; }
    .schedule-day-row { display: flex; align-items: center; padding: 12px 15px; border-bottom: 1px solid #f9f9f9; transition: background 0.2s; }
    .schedule-day-row:last-child { border-bottom: none; }
    .schedule-day-row:hover { background: #fbfcfd; }
    .day-name { width: 110px; font-weight: 700; color: #444; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
    .time-slots-container { display: flex; flex-wrap: wrap; gap: 8px; flex: 1; }
    .time-badge { 
        background: #eef4ff; color: #2c7be5; padding: 5px 12px; 
        border-radius: 15px; font-size: 12px; font-weight: 600;
        border: 1px solid #d2e3fc; display: inline-flex; align-items: center;
    }
    .time-badge i { margin-right: 5px; font-size: 10px; opacity: 0.7; }
    .no-schedule-msg { padding: 40px; text-align: center; color: #999; }
</style>

<section class="content-header">
    <h1>Mi Perfil Profesional <small>Gestión de datos y agenda</small></h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Mi Perfil</li>
    </ol>
</section>

<section class="content">
    
    <?php if (isset($_SESSION['mensaje_perfil'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_perfil']) ?> alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-info-circle"></i> Notificación</h4>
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
                         alt="Foto de perfil"
                         style="width: 120px; height: 120px; object-fit: cover;">
                    
                    <h3 class="profile-username text-center"><?= htmlspecialchars($doctor['nombre'] . ' ' . $doctor['apellido']) ?></h3>
                    <p class="text-muted text-center"><?= htmlspecialchars($doctor['especialidad'] ?? 'Médico Especialista') ?></p>
                    
                    <ul class="list-group list-group-unbordered">
                        <li class="list-group-item">
                            <b>Usuario</b> <span class="pull-right text-primary"><?= htmlspecialchars($doctor['usuario']) ?></span>
                        </li>
                        <li class="list-group-item">
                            <b>Email</b> <span class="pull-right"><?= htmlspecialchars($doctor['email'] ?? 'N/A') ?></span>
                        </li>
                        <li class="list-group-item">
                            <b>Matrícula Nac.</b> <span class="pull-right"><?= htmlspecialchars($doctor['matricula_nacional'] ?? 'S/D') ?></span>
                        </li>
                        <li class="list-group-item">
                            <b>Matrícula Prov.</b> <span class="pull-right"><?= htmlspecialchars($doctor['matricula_provincial'] ?? 'S/D') ?></span>
                        </li>
                    </ul>

                    <button class="btn btn-primary btn-block btn-flat" data-toggle="modal" data-target="#modalEditarPerfilDoctor">
                        <i class="fa fa-edit"></i> Editar Información General
                    </button>
                </div>
            </div>

            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-pencil-square-o"></i> Firma Digital</h3>
                </div>
                <div class="box-body text-center" style="min-height: 150px; display: flex; align-items: center; justify-content: center;">
                    <?php if (!empty($doctor['firma_digital'])): ?>
                        <img src="<?= BASE_URL . htmlspecialchars($doctor['firma_digital']) ?>" 
                             class="img-responsive" 
                             alt="Firma Digital" 
                             style="max-height: 100px; border: 1px dashed #ddd; padding: 10px; background: #fff;">
                    <?php else: ?>
                        <div class="text-muted">
                            <i class="fa fa-cloud-upload fa-3x" style="display:block; margin-bottom:10px;"></i>
                            <small>Sin firma digital registrada</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#tab_horarios" data-toggle="tab"><i class="fa fa-calendar-check-o"></i> Mi Agenda de Atención</a></li>
                </ul>
                <div class="tab-content" style="background: #fdfdfd;">
                    <div class="tab-pane active" id="tab_horarios">
                        
                        <?php if (empty($horariosPorSede)): ?>
                            <div class="no-schedule-msg">
                                <i class="fa fa-calendar-times-o fa-4x" style="opacity:0.2;"></i>
                                <h4>No hay horarios asignados</h4>
                                <p>Comuníquese con el administrador para configurar sus turnos de atención.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($horariosPorSede as $id_con => $info): ?>
                                <div class="box schedule-card">
                                    <div class="schedule-venue-title">
                                        <h4><i class="fa fa-hospital-o text-primary"></i> Sede: <?= htmlspecialchars($info['nombre']) ?></h4>
                                    </div>
                                    <div class="box-body no-padding">
                                        <?php foreach ($info['dias'] as $dia => $slots): ?>
                                            <div class="schedule-day-row">
                                                <div class="day-name"><?= $dia ?></div>
                                                <div class="time-slots-container">
                                                    <?php foreach ($slots as $slot): ?>
                                                        <span class="time-badge">
                                                            <i class="fa fa-clock-o"></i> <?= $slot['inicio'] ?> - <?= $slot['fin'] ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <div class="alert alert-warning btn-flat" style="margin-top: 10px;">
                            <small><i class="fa fa-info-circle"></i> Los horarios de atención son gestionados exclusivamente por la administración clínica.</small>
                        </div>
                    </div>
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
                        <h4 class="modal-title">Editar Mi Perfil Profesional</h4>
                    </div>
                    <div class="modal-body">
                        
                        <input type="hidden" name="actualizarPerfilDoctor" value="ok">
                        <input type="hidden" name="idDoctor" value="<?= (int)$doctor['id'] ?>">
                        <input type="hidden" name="passwordActual" value="<?= htmlspecialchars($doctor['clave'] ?? '') ?>">
                        <input type="hidden" name="fotoActual" value="<?= htmlspecialchars($doctor['foto'] ?? '') ?>">
                        <input type="hidden" name="firmaActual" value="<?= htmlspecialchars($doctor['firma_digital'] ?? '') ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nombre *</label>
                                    <input type="text" class="form-control" name="nombreE" value="<?= htmlspecialchars($doctor['nombre'] ?? '') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Apellido *</label>
                                    <input type="text" class="form-control" name="apellidoE" value="<?= htmlspecialchars($doctor['apellido'] ?? '') ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Correo Electrónico *</label>
                            <input type="email" class="form-control" name="emailE" value="<?= htmlspecialchars($doctor['email'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Actualizar Contraseña</label>
                            <input type="password" class="form-control" name="clave" placeholder="Dejar en blanco para mantener la actual">
                        </div>

                        <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Foto de Perfil</label>
                                    <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Firma Digital (PNG)</label>
                                    <input type="file" name="firma_digital" class="form-control" accept="image/png">
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-primary btn-flat">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php else: ?>
        <div class="alert alert-danger btn-flat">
            <h4><i class="icon fa fa-ban"></i> Error</h4>
            No se pudo recuperar la información de su perfil profesional. Reintente el acceso más tarde.
        </div>
    <?php endif; ?>
</section>