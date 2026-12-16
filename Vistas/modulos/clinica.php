<?php
// En Vistas/modulos/clinica.php

// 1. SEGURIDAD: Solo Administradores
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Administrador") {
    echo '<script>window.location.href = "' . BASE_URL . 'inicio";</script>';
    exit();
}

$clinicaController = new ClinicaC();

// 2. PROCESAMIENTO
$clinicaController->ActualizarClinicaC();

// 3. OBTENCIÓN DE DATOS
$clinica = $clinicaController->VerClinicaC();
if (!$clinica) { $clinica = []; }
?>

<div class="content-wrapper">
    <section class="content-header">
        <h1>Configuración Global <small>Datos de la Clínica</small></h1>
        <ol class="breadcrumb">
            <li><a href="<?= BASE_URL ?>inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
            <li class="active">Clínica</li>
        </ol>
    </section>

    <section class="content">
        
        <?php if (isset($_SESSION['mensaje_clinica'])): ?>
            <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_clinica']) ?> alert-dismissible shadow-sm">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <h4><i class="icon fa fa-info-circle"></i> Notificación</h4>
                <?= htmlspecialchars($_SESSION['mensaje_clinica']) ?>
            </div>
            <?php unset($_SESSION['mensaje_clinica'], $_SESSION['tipo_mensaje_clinica']); ?>
        <?php endif; ?>

        <div class="box box-primary shadow-sm">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-building-o"></i> Datos Generales de la Empresa</h3>
            </div>
            
            <form method="post" enctype="multipart/form-data" id="formClinica"><?= csrf() ?>
                <input type="hidden" name="actualizar_clinica" value="ok">
                
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nombre_clinica">Nombre de la Clínica (Público):</label>
                                <div class="input-group">
                                    <span class="input-group-addon"><i class="fa fa-h-square text-blue"></i></span>
                                    <input type="text" id="nombre_clinica" name="nombre_clinica" class="form-control input-lg" 
                                           value="<?= htmlspecialchars($clinica['nombre_clinica'] ?? '') ?>" 
                                           placeholder="Ej: Clínica Santa Fe" required>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="cuit_clinica">CUIT / RUC (Facturación):</label>
                                <div class="input-group">
                                    <span class="input-group-addon"><i class="fa fa-id-card-o text-green"></i></span>
                                    <input type="text" id="cuit_clinica" name="cuit_clinica" class="form-control input-lg" 
                                           value="<?= htmlspecialchars($clinica['cuit_clinica'] ?? '') ?>" 
                                           placeholder="Ej: 30-12345678-9">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="correo_clinica">Email General de Contacto:</label>
                                <div class="input-group">
                                    <span class="input-group-addon"><i class="fa fa-envelope text-red"></i></span>
                                    <input type="email" id="correo_clinica" name="correo_clinica" class="form-control" 
                                           value="<?= htmlspecialchars($clinica['correo'] ?? '') ?>" 
                                           placeholder="contacto@miclinica.com">
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr style="border-top: 1px solid var(--borde); margin: 25px 0;">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="logoNuevo">Logotipo Institucional:</label>
                                <div class="input-group">
                                    <span class="input-group-addon"><i class="fa fa-image text-purple"></i></span>
                                    <input type="file" id="logoNuevo" name="logoNuevo" class="form-control preview-img" accept="image/png,image/jpeg">
                                </div>
                                <input type="hidden" name="logoActual" value="<?= htmlspecialchars($clinica['logo_clinica'] ?? '') ?>">
                                <p class="help-block text-muted small">Formatos permitidos: JPG o PNG. Tamaño máximo recomendado: 2MB.</p>
                            </div>
                        </div>
                        
                        <div class="col-md-6 text-center">
                            <label>Vista Previa del Logotipo</label>
                            <div style="border: 2px dashed var(--contorno); padding: 15px; background: var(--tenue); border-radius: 5px; height: 120px; display: flex; align-items: center; justify-content: center;">
                                <?php if(!empty($clinica['logo_clinica'])): ?>
                                    <img src="<?= BASE_URL . htmlspecialchars($clinica['logo_clinica']) ?>" id="img-preview" class="img-responsive" style="max-height: 80px;" alt="Logo Actual">
                                <?php else: ?>
                                    <img src="" id="img-preview" class="img-responsive" style="max-height: 80px; display: none;" alt="Preview Logo">
                                    <span id="txt-preview" class="text-muted"><i class="fa fa-image fa-3x"></i><br>Sin logo</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="box-footer" style="background-color: var(--tenue); padding: 15px;">
                    <button type="submit" class="btn btn-primary btn-lg pull-right btn-flat shadow-sm">
                        <i class="fa fa-save"></i> Guardar Configuración
                    </button>
                </div>
            </form>
        </div>
    </section>
</div>

<?php 
