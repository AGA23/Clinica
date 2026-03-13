<?php

// 1. SEGURIDAD: Verificar rol permitido.
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Doctor", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. INSTANCIAR CONTROLADORES
$pacientesControlador = new PacientesC();
$doctoresControlador = new DoctoresC();
$tratamientosControlador = new TratamientosC(); // Asumiendo que existe o usa el M
$citasControlador = new CitasC();

// 3. CARGA DE DATOS PARA LOS FILTROS
$pacientes_disponibles    = $pacientesControlador->ListarPacientesC();
$tratamientos_disponibles = TratamientosM::ListarTratamientosM(); // Si TratamientosC no tiene ListarTratamientosC
$doctores_disponibles     = ($_SESSION['rol'] !== 'Doctor') ? $doctoresControlador->ListarDoctoresC() : [];

// 4. RECOGER FILTROS DEL FORMULARIO
$filtros = [
    'id_paciente'    => filter_input(INPUT_GET, 'id_paciente', FILTER_VALIDATE_INT),
    'id_doctor'      => filter_input(INPUT_GET, 'id_doctor', FILTER_VALIDATE_INT),
    'id_tratamiento' => filter_input(INPUT_GET, 'id_tratamiento', FILTER_VALIDATE_INT),
    'fecha_desde'    => filter_input(INPUT_GET, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'fecha_hasta'    => filter_input(INPUT_GET, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'palabra_clave'  => trim(filter_input(INPUT_GET, 'palabra_clave', FILTER_SANITIZE_SPECIAL_CHARS) ?? '')
];

// --- LÓGICA DE BÚSQUEDA ---
$resultado_busqueda  = null;
$busqueda_realizada  = false;
$paciente_seleccionado = null;
$historial_citas     = [];

// Si el usuario es Doctor, la búsqueda se hace siempre.
// Si es Admin/Secretario, solo si aplica algún filtro.
if ($_SESSION['rol'] === 'Doctor' || !empty(array_filter($filtros))) {
    $busqueda_realizada = true;
    $resultado_busqueda = $citasControlador->VerHistorialClinicoC($filtros);
    $paciente_seleccionado = $resultado_busqueda['paciente'] ?? null;
    $historial_citas       = $resultado_busqueda['citas'] ?? [];
}

?>

<section class="content-header">
    <h1>Búsqueda de Historial Clínico</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Historial Clínico</li>
    </ol>
</section>

<section class="content container-fluid">
    
    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-search"></i> Filtros de Búsqueda Avanzada</h3>
        </div>
        <div class="box-body">
            <form method="get" action="<?= BASE_URL ?>index.php" class="form-horizontal">
                <input type="hidden" name="url" value="historial-d">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group" style="padding: 0 10px;">
                            <label>Paciente:</label>
                            <select name="id_paciente" class="form-control select2">
                                <option value="">Todos los Pacientes</option>
                                <?php foreach ($pacientes_disponibles as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= ($filtros['id_paciente'] == $p['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['apellido'] . ', ' . $p['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <?php if ($_SESSION['rol'] !== 'Doctor'): ?>
                        <div class="col-md-4">
                            <div class="form-group" style="padding: 0 10px;">
                                <label>Doctor:</label>
                                <select name="id_doctor" class="form-control">
                                    <option value="">Todos los Doctores</option>
                                    <?php foreach ($doctores_disponibles as $d): ?>
                                        <option value="<?= $d['id'] ?>" <?= ($filtros['id_doctor'] == $d['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($d['apellido'] . ', ' . $d['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="col-md-4">
                        <div class="form-group" style="padding: 0 10px;">
                            <label>Tratamiento:</label>
                            <select name="id_tratamiento" class="form-control">
                                <option value="">Todos los Tratamientos</option>
                                <?php foreach ($tratamientos_disponibles as $t): ?>
                                    <option value="<?= $t['id'] ?>" <?= ($filtros['id_tratamiento'] == $t['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($t['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group" style="padding: 0 10px;">
                            <label>Desde Fecha:</label>
                            <input type="date" name="fecha_desde" class="form-control" value="<?= htmlspecialchars($filtros['fecha_desde']) ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="form-group" style="padding: 0 10px;">
                            <label>Hasta Fecha:</label>
                            <input type="date" name="fecha_hasta" class="form-control" value="<?= htmlspecialchars($filtros['fecha_hasta']) ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group" style="padding: 0 10px;">
                            <label>Buscar en Motivo/Diagnóstico:</label>
                            <input type="text" name="palabra_clave" class="form-control" placeholder="Ej: Migraña, control, fractura..." value="<?= htmlspecialchars($filtros['palabra_clave']) ?>">
                        </div>
                    </div>
                </div>
                
                <div class="box-footer text-right" style="padding-top: 15px;">
                    <a href="<?= BASE_URL ?>index.php?url=historial-d" class="btn btn-default btn-flat">Limpiar Búsqueda</a>
                    <button type="submit" class="btn btn-primary btn-flat">Buscar en Historial</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($paciente_seleccionado): ?>
        <div class="box box-success shadow-sm">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-user"></i> Resumen del Paciente</h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <?php 
                        $rutaFoto = 'Vistas/img/pacientes/default.png'; 
                        if (!empty($paciente_seleccionado['foto']) && file_exists($paciente_seleccionado['foto'])) {
                            $rutaFoto = $paciente_seleccionado['foto'];
                        }
                        ?>
                        <img src="<?= BASE_URL . htmlspecialchars($rutaFoto) ?>" 
                             alt="Foto de <?= htmlspecialchars($paciente_seleccionado['nombre']) ?>" 
                             class="img-thumbnail" style="max-width:180px; border-radius:10px; margin-bottom: 15px;">
                    </div>

                    <div class="col-md-9">
                        <div class="row">
                            <div class="col-md-6">
                                <h4 style="margin-top: 0;"><strong><?= htmlspecialchars($paciente_seleccionado['nombre'] . ' ' . $paciente_seleccionado['apellido']) ?></strong></h4>
                                <p class="text-muted">
                                    <strong>Documento:</strong> 
                                    <?= htmlspecialchars($paciente_seleccionado['tipo_documento'] . ' ' . $paciente_seleccionado['numero_documento']) ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <strong><i class="fa fa-warning text-red"></i> Alergias:</strong><br>
                                <?php if(empty($paciente_seleccionado['alergias'])): ?>
                                    <span class="text-muted">Ninguna registrada</span>
                                <?php else: ?>
                                    <?php foreach($paciente_seleccionado['alergias'] as $item): ?>
                                        <span class="label label-danger" style="margin-right: 5px; display: inline-block; margin-bottom: 5px;"><?= htmlspecialchars($item['nombre']) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="row" style="margin-top:15px;">
                            <div class="col-md-12">
                                <strong><i class="fa fa-medkit text-blue"></i> Enfermedades Preexistentes:</strong><br>
                                <?php if(empty($paciente_seleccionado['enfermedades'])): ?>
                                    <span class="text-muted">Ninguna registrada</span>
                                <?php else: ?>
                                    <?php foreach($paciente_seleccionado['enfermedades'] as $item): ?>
                                        <span class="label label-warning" style="margin-right: 5px; display: inline-block; margin-bottom: 5px;"><?= htmlspecialchars($item['nombre']) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($busqueda_realizada): ?>
        <div class="box box-solid shadow-sm">
            <div class="box-header with-border">
                <h3 class="box-title">Resultados de la Búsqueda</h3>
            </div>
            <div class="box-body">
                <?php if (empty($historial_citas)): ?>
                    <div class="alert alert-warning text-center shadow-sm">
                        <h4><i class="fa fa-exclamation-triangle"></i> No se encontraron registros que coincidan con su búsqueda.</h4>
                        <?php if ($_SESSION['rol'] === 'Doctor'): ?>
                            <p>Recuerde que solo se muestra el historial de sus propios pacientes.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="panel-group" id="historial-acordeon" role="tablist" aria-multiselectable="true">
                        <?php foreach ($historial_citas as $cita): ?>
                            <div class="panel panel-default shadow-sm">
                                <div class="panel-heading" role="tab" id="heading<?= $cita['id'] ?>">
                                    <h4 class="panel-title">
                                        <a data-toggle="collapse" data-parent="#historial-acordeon" href="#collapse<?= $cita['id'] ?>" class="collapsed" style="display: block; width: 100%; text-decoration: none;">
                                            <strong>Fecha: <?= date("d/m/Y H:i", strtotime($cita["inicio"])) ?></strong>
                                            <small class="text-muted">- Paciente: <?= htmlspecialchars($cita['nombre_paciente'] . ' ' . $cita['apellido_paciente']) ?></small>
                                            <span class="pull-right">
                                                <?= CitasHelper::mostrarEstadoHistorial($cita['estado']) ?>
                                                <i class="fa fa-chevron-down pull-right" style="margin-left: 10px; color: #777;"></i>
                                            </span>
                                        </a>
                                    </h4>
                                </div>
                                <div id="collapse<?= $cita['id'] ?>" class="panel-collapse collapse" role="tabpanel" aria-labelledby="heading<?= $cita['id'] ?>">
                                    <div class="panel-body">
                                        <dl class="dl-horizontal">
                                            <dt>Atendido por:</dt><dd><?= htmlspecialchars($cita['doctor_atendio']) ?></dd>
                                            <dt>Consultorio:</dt><dd><?= htmlspecialchars($cita['nombre_consultorio'] ?? 'N/A') ?></dd>
                                            <dt>Motivo:</dt><dd><?= htmlspecialchars($cita['motivo'] ?? 'N/A') ?></dd>
                                            <dt>Diagnóstico/Obs:</dt><dd><?= !empty($cita['observaciones']) ? nl2br(htmlspecialchars($cita['observaciones'])) : 'Sin observaciones' ?></dd>
                                        </dl>

                                        <?php if (!empty($cita['receta_uuid']) || !empty($cita['certificado_uuid'])): ?>
                                            <div class="text-right" style="margin-bottom: 15px;">
                                                <div class="btn-group">
                                                    <?php if (!empty($cita['receta_uuid'])): ?>
                                                        <a href="<?= BASE_URL ?>generar_documento.php?tipo=receta&uuid=<?= $cita['receta_uuid'] ?>" target="_blank" class="btn btn-sm btn-danger btn-flat">
                                                            <i class="fa fa-file-pdf-o"></i> Ver Receta
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if (!empty($cita['certificado_uuid'])): ?>
                                                        <a href="<?= BASE_URL ?>generar_documento.php?tipo=certificado&uuid=<?= $cita['certificado_uuid'] ?>" target="_blank" class="btn btn-sm btn-warning btn-flat">
                                                            <i class="fa fa-file-pdf-o"></i> Ver Certificado
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <hr>

                                        <?php if (!empty($cita['tratamientos_aplicados'])): ?>
                                            <h4><i class="fa fa-medkit"></i> Tratamientos Aplicados</h4>
                                            <p>
                                                <?php 
                                                $tratamientos_array = explode(',', $cita['tratamientos_aplicados']);
                                                foreach($tratamientos_array as $trat) {
                                                    echo '<span class="label label-primary" style="margin-right: 5px; font-size: 13px;">' . htmlspecialchars(trim($trat)) . '</span>';
                                                }
                                                ?>
                                            </p>
                                            <hr>
                                        <?php endif; ?>

                                        <?php if (!empty($cita['medicamentos_recetados']) && is_array($cita['medicamentos_recetados'])): ?>
                                            <h4><i class="fa fa-flask"></i> Medicamentos Recetados (Fármacos)</h4>
                                            <div class="table-responsive">
                                                <table class="table table-condensed table-bordered">
                                                    <thead class="bg-gray">
                                                        <tr><th>Medicamento</th><th>Dosis</th><th>Frecuencia</th><th>Instrucciones</th></tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($cita['medicamentos_recetados'] as $med): ?>
                                                            <tr>
                                                                <td><strong><?= htmlspecialchars($med['nombre_medicamento'] ?? 'N/A') ?></strong></td>
                                                                <td><?= htmlspecialchars($med['dosis'] ?? '-') ?></td>
                                                                <td><?= htmlspecialchars($med['frecuencia'] ?? '-') ?></td>
                                                                <td><?= htmlspecialchars($med['instrucciones'] ?? '-') ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif($_SESSION['rol'] !== 'Doctor'): ?>
        <div class="alert alert-info text-center shadow-sm" style="margin-top: 20px;">
            <h4><i class="fa fa-arrow-up"></i> Utilice los filtros para iniciar una búsqueda en el historial clínico.</h4>
        </div>
    <?php endif; ?>
</section>

<?php ob_start(); ?>
<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });
});
</script>
<?php 
global $scriptDinamico; 
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>