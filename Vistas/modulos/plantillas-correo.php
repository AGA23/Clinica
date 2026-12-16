<?php
// --- Seguridad y Permisos ---
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Secretario', 'Administrador'])) {
    AlertasHelper::redirigir("inicio", "Acceso no autorizado.", "danger", "mensaje_inicio");
}

// --- Procesamiento del Formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['identificador'])) {
    $plantillasController = new PlantillasCorreoC();
    $plantillasController->ActualizarPlantillaC();
}

// --- Carga de datos (Delegada al Controlador con Fallback automático) ---
$plantilla = PlantillasCorreoC::ObtenerPlantillaC('recordatorio_cita');
?>

<section class="content-header">
    <h1>Gestor de Plantillas de Correo</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Plantillas de Correo</li>
    </ol>
</section>

<section class="content">
    
    <?php if (isset($_SESSION['mensaje_plantillas'])): ?>
        <div class="alert alert-<?= $_SESSION['tipo_mensaje_plantillas'] ?> alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-<?= $_SESSION['tipo_mensaje_plantillas'] == 'success' ? 'check' : 'ban' ?>"></i> Notificación</h4>
            <?= h($_SESSION['mensaje_plantillas']) ?>
        </div>
        <?php unset($_SESSION['mensaje_plantillas'], $_SESSION['tipo_mensaje_plantillas']); ?>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="box box-primary shadow-lg">
                <div class="box-header with-border bg-gradient-primary text-white">
                    <h3 class="box-title"><i class="fa fa-pencil-square-o"></i> Editar Plantilla: Recordatorio de Cita</h3>
                </div>
                
                <form method="post" action=""><?= csrf() ?>
                    <div class="box-body">
                        <input type="hidden" name="identificador" value="recordatorio_cita">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="asunto">Asunto del Correo</label>
                                    <input type="text" id="asunto" name="asunto" class="form-control" value="<?= htmlspecialchars($plantilla['asunto']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tiempo_envio_horas">Enviar Recordatorio:</label>
                                    <select id="tiempo_envio_horas" name="tiempo_envio_horas" class="form-control">
                                        <option value="8" <?= ($plantilla['tiempo_envio_horas'] == 8) ? 'selected' : '' ?>>8 horas antes</option>
                                        <option value="12" <?= ($plantilla['tiempo_envio_horas'] == 12) ? 'selected' : '' ?>>12 horas antes</option>
                                        <option value="24" <?= ($plantilla['tiempo_envio_horas'] == 24) ? 'selected' : '' ?>>1 día antes (24 hs)</option>
                                        <option value="48" <?= ($plantilla['tiempo_envio_horas'] == 48) ? 'selected' : '' ?>>2 días antes (48 hs)</option>
                                        <option value="72" <?= ($plantilla['tiempo_envio_horas'] == 72) ? 'selected' : '' ?>>3 días antes (72 hs)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="cuerpo_html">Cuerpo del Correo (HTML)</label>
                            <textarea id="cuerpo_html" name="cuerpo_html" class="form-control" rows="15" required><?= htmlspecialchars($plantilla['cuerpo_html']) ?></textarea>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-success pull-right btn-flat shadow-sm"><i class="fa fa-save"></i> Guardar Plantilla</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="box box-solid shadow-sm">
                <div class="box-header with-border bg-info text-white">
                    <h3 class="box-title"><i class="fa fa-tags"></i> Variables Disponibles</h3>
                </div>
                <div class="box-body">
                    <p class="text-light" style="font-size: 13px;">Use estas etiquetas en su plantilla:</p>
                    <ul class="placeholder-list">
                        <li><code class="bg-warning text-dark">{CLINICA_NOMBRE}</code></li>
                        <li><code class="bg-warning text-dark">{PACIENTE_NOMBRE}</code></li>
                        <li><code class="bg-warning text-dark">{DOCTOR_NOMBRE}</code></li>
                        <li><code class="bg-warning text-dark">{CONSULTORIO_NOMBRE}</code></li>
                        <li><code class="bg-warning text-dark">{CITA_FECHA_HORA}</code></li>
                    </ul>
                </div>
            </div>

            <p>Los recordatorios se procesan por tarea programada solo para cuentas que aceptaron recibirlos.</p>
        </div>
    </div>
</section>
