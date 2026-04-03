<?php
// 1. SEGURIDAD: Solo Secretario o Administrador
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Administrador"])) {
    echo '<script>window.location = "inicio";</script>'; return;
}

// 2. CARGAR DATOS
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pacienteC = new PacientesC();
$paciente = $pacienteC->ObtenerPacienteC($id);

// Cargar Obras Sociales para el select
$obrasSociales = [];
if (class_exists('ObrasSocialesC')) {
    $obrasSociales = (new ObrasSocialesC())->ObtenerTodasC();
}

if (!$paciente) { 
    echo '<script>window.location = "pacientes";</script>'; 
    return; 
}

// 3. PROCESAR ACTUALIZACIÓN
if (isset($_POST["id_paciente_editar"])) {
    $pacienteC->ActualizarPacienteC();
}
?>

<section class="content-header">
    <h1><i class="fa fa-user-edit"></i> Editar Ficha de Paciente</h1>
    <small><?= htmlspecialchars($paciente['apellido'] . ", " . $paciente['nombre']) ?></small>
</section>

<section class="content">
    <div class="box box-warning shadow-sm">
        <form method="post" enctype="multipart/form-data">
            
            <div class="box-body">
                <input type="hidden" name="id_paciente_editar" value="<?= $paciente['id'] ?>">
                <input type="hidden" name="fotoActual" value="<?= htmlspecialchars($paciente['foto'] ?? '') ?>">

                <div class="row">
                    <div class="col-md-3 text-center" style="border-right: 1px solid #f4f4f4;">
                        <label>Foto de Perfil</label><br>
                        <?php 
                            $fotoRuta = (!empty($paciente['foto']) && file_exists($paciente['foto'])) 
                                        ? BASE_URL . $paciente['foto'] 
                                        : BASE_URL . 'Vistas/img/pacientes/default.png'; 
                        ?>
                        <img src="<?= $fotoRuta ?>" class="img-thumbnail img-circle preview-foto" id="previsualizar" 
                             style="width:160px; height:160px; object-fit:cover; margin-bottom:15px; border: 3px solid #ddd;">
                        
                        <div class="form-group" style="padding: 0 10px;">
                            <input type="file" name="foto_editar" class="form-control" id="foto_input" accept="image/jpeg,image/png">
                            <p class="help-block" style="font-size: 11px;">Formatos admitidos: JPG, PNG. Máx. 2MB</p>
                        </div>
                    </div>

                    <div class="col-md-9">
                        <h4 class="text-blue" style="margin-top:0;"><i class="fa fa-id-card"></i> Información Personal</h4>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Nombre(s):</label>
                                <input type="text" name="nombre_editar" class="form-control" value="<?= htmlspecialchars($paciente['nombre']) ?>" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Apellido(s):</label>
                                <input type="text" name="apellido_editar" class="form-control" value="<?= htmlspecialchars($paciente['apellido']) ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Tipo Documento:</label>
                                <select name="tipo_documento_editar" class="form-control">
                                    <?php 
                                    $tipos = ["DNI", "Pasaporte", "Cédula", "Otro"];
                                    foreach($tipos as $t): ?>
                                        <option value="<?= $t ?>" <?= ($paciente['tipo_documento'] == $t) ? 'selected' : '' ?>><?= $t ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-8 form-group">
                                <label>Número de Documento:</label>
                                <input type="text" name="numero_documento_editar" class="form-control" value="<?= htmlspecialchars($paciente['numero_documento']) ?>" required>
                            </div>
                        </div>

                        <h4 class="text-blue" style="margin-top:20px;"><i class="fa fa-phone"></i> Contacto y Ubicación</h4>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Teléfono:</label>
                                <input type="text" name="telefono_editar" class="form-control" value="<?= htmlspecialchars($paciente['telefono'] ?? '') ?>">
                            </div>
                            <div class="col-md-8 form-group">
                                <label>Correo Electrónico:</label>
                                <input type="email" name="correo_editar" class="form-control" value="<?= htmlspecialchars($paciente['correo'] ?? '') ?>">
                            </div>
                            <div class="col-md-12 form-group">
                                <label>Dirección:</label>
                                <input type="text" name="direccion_editar" class="form-control" value="<?= htmlspecialchars($paciente['direccion'] ?? '') ?>" placeholder="Calle, Número, Localidad...">
                            </div>
                        </div>
                    </div>
                </div>

                <hr>

                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-blue"><i class="fa fa-hospital-o"></i> Cobertura Médica</h4>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Obra Social / Prepaga:</label>
                        <select name="id_obra_social_editar" class="form-control select2">
                            <option value="">Particular (Sin Obra Social)</option>
                            <?php foreach ($obrasSociales as $os): ?>
                                <option value="<?= $os['id'] ?>" <?= ($paciente['id_obra_social'] == $os['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($os['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Plan:</label>
                        <input type="text" name="plan_editar" class="form-control" value="<?= htmlspecialchars($paciente['plan'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Nro. Afiliado:</label>
                        <input type="text" name="numero_afiliado_editar" class="form-control" value="<?= htmlspecialchars($paciente['numero_afiliado'] ?? '') ?>">
                    </div>
                </div>

                <hr>

                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-blue"><i class="fa fa-lock"></i> Credenciales de Acceso</h4>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Nombre de Usuario (Login):</label>
                        <input type="text" name="usuario_editar" class="form-control" value="<?= htmlspecialchars($paciente['usuario']) ?>" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Cambiar Contraseña:</label>
                        <input type="password" name="clave_editar" class="form-control" placeholder="Dejar en blanco para no modificar">
                        <p class="help-block">Mínimo 6 caracteres si decide cambiarla.</p>
                    </div>
                </div>

            </div>

            <div class="box-footer text-right" style="background: #fcfcfc;">
                <a href="<?= BASE_URL ?>index.php?url=historial-d" class="btn btn-default btn-flat"><b>CANCELAR</b></a>
                <button type="submit" name="btnEditar" class="btn btn-warning btn-flat btn-lg">
                    <i class="fa fa-save"></i> <b>GUARDAR CAMBIOS EN FICHA</b>
                </button>
            </div>

        </form>
    </div>
</section>

<script>
    // JS para previsualizar la foto antes de subirla
    document.getElementById('foto_input').onchange = function (evt) {
        var tgt = evt.target || window.event.srcElement,
            files = tgt.files;
        if (FileReader && files && files.length) {
            var fr = new FileReader();
            fr.onload = function () {
                document.getElementById('previsualizar').src = fr.result;
            }
            fr.readAsDataURL(files[0]);
        }
    }
</script>