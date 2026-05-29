<?php

if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Paciente") {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

$filtros = [
    'fecha_desde'    => filter_input(INPUT_GET, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'fecha_hasta'    => filter_input(INPUT_GET, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'id_doctor'      => filter_input(INPUT_GET, 'doctor', FILTER_VALIDATE_INT) ?: null,
    'id_consultorio' => filter_input(INPUT_GET, 'consultorio', FILTER_VALIDATE_INT) ?: null,
    'id_tratamiento' => filter_input(INPUT_GET, 'tratamiento', FILTER_VALIDATE_INT) ?: null,
    'id_paciente'    => $_SESSION["id"]
];

$citasController = new CitasC();
$resultado_historial = $citasController->VerHistorialClinicoC($filtros);
$citas_pasadas = $resultado_historial['citas'] ?? [];

$doctores = (new DoctoresC())->ListarDoctoresC();
$consultorios = (new ConsultoriosC())->VerConsultoriosC(null, null);
$tratamientos = (new TratamientosC())->ListarTratamientosC();
?>

<section class="content-header">
    <h1>Mi Historial Clínico</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Mi Historial Clínico</li>
    </ol>
</section>

<section class="content container-fluid">
    <div class="box box-primary collapsed-box shadow-sm">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-filter"></i> Filtros de Búsqueda</h3>
            <div class="box-tools pull-right">
              <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-plus"></i></button>
            </div>
        </div>
        <div class="box-body">
            <form method="get" action="<?= BASE_URL ?>index.php" class="form-horizontal">
                <input type="hidden" name="url" value="historial">
                <div class="row">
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
                    <div class="col-md-3">
                        <div class="form-group" style="padding: 0 10px;">
                            <label>Doctor:</label>
                            <select name="doctor" class="form-control">
                                <option value="">Todos</option>
                                <?php foreach ($doctores as $doc): ?>
                                    <option value="<?= $doc['id'] ?>" <?= ($filtros['id_doctor'] == $doc['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($doc['nombre'] . ' ' . $doc['apellido']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group" style="padding: 0 10px;">
                            <label>Consultorio:</label>
                            <select name="consultorio" class="form-control">
                                <option value="">Todos</option>
                                <?php foreach ($consultorios as $con): ?>
                                    <option value="<?= $con['id'] ?>" <?= ($filtros['id_consultorio'] == $con['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($con['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group" style="padding: 0 10px;">
                            <label>Tratamiento:</label>
                            <select name="tratamiento" class="form-control">
                                <option value="">Todos</option>
                                <?php foreach ($tratamientos as $trat): ?>
                                    <option value="<?= $trat['id'] ?>" <?= ($filtros['id_tratamiento'] == $trat['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($trat['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="box-footer text-right">
                    <a href="<?= BASE_URL ?>index.php?url=historial" class="btn btn-default btn-flat">Limpiar Filtros</a>
                    <button type="submit" class="btn btn-primary btn-flat">Aplicar Filtros</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($citas_pasadas)): ?>
        <div class="alert alert-info text-center shadow-sm">
            <h4><i class="icon fa fa-info-circle"></i> No se encontraron citas en su historial.</h4>
            <p>Intente con un rango de fechas más amplio o limpie los filtros actuales.</p>
        </div>
    <?php else: ?>
        <div class="panel-group" id="historial-acordeon" role="tablist" aria-multiselectable="true">
            <?php foreach ($citas_pasadas as $cita): ?>
                <div class="panel panel-default shadow-sm">
                    <div class="panel-heading" role="tab" id="heading<?= $cita['id'] ?>">
                        <h4 class="panel-title">
                            <a role="button" data-toggle="collapse" data-parent="#historial-acordeon" href="#collapse<?= $cita['id'] ?>" aria-expanded="false" class="collapsed" style="display: block; text-decoration: none;">
                                <strong>Fecha: <?= date("d/m/Y H:i", strtotime($cita["inicio"])) ?></strong>
                                <small class="text-muted">- Dr(a). <?= htmlspecialchars($cita['doctor_atendio']) ?></small>
                                <span class="pull-right">
                                    <?= CitasHelper::mostrarEstadoHistorial($cita['estado']) ?>
                                    <i class="fa fa-chevron-down pull-right" style="margin-left: 10px; color: #777;"></i>
                                </span>
                            </a>
                        </h4>
                    </div>
                    <div id="collapse<?= $cita['id'] ?>" class="panel-collapse collapse" role="tabpanel" aria-labelledby="heading<?= $cita['id'] ?>">
                        <div class="panel-body">
                            <h4><i class="fa fa-stethoscope"></i> Resumen de la Consulta</h4>
                            <dl class="dl-horizontal">
                                <dt>Consultorio:</dt><dd><?= htmlspecialchars($cita['nombre_consultorio'] ?? 'N/A') ?></dd>
                                <dt>Motivo:</dt><dd><?= htmlspecialchars($cita['motivo'] ?? 'N/A') ?></dd>
                                <dt>Diagnóstico:</dt><dd><?= !empty($cita['observaciones']) ? nl2br(htmlspecialchars($cita['observaciones'])) : 'Sin observaciones.' ?></dd>
                            </dl>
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
                                <h4><i class="fa fa-flask"></i> Medicamentos Recetados</h4>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-condensed">
                                        <thead class="bg-gray">
                                            <tr><th>Medicamento</th><th>Indicación</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($cita['medicamentos_recetados'] as $medicamento): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($medicamento['nombre_medicamento'] ?? 'N/A') ?></strong></td>
                                                    <td>
                                                        <?php
                                                            $indicacion_parts = [];
                                                            if (!empty($medicamento['dosis'])) $indicacion_parts[] = 'Dosis: ' . htmlspecialchars($medicamento['dosis']);
                                                            if (!empty($medicamento['frecuencia'])) $indicacion_parts[] = 'Frecuencia: ' . htmlspecialchars($medicamento['frecuencia']);
                                                            echo implode(', ', $indicacion_parts) ?: 'No especificada';
                                                        ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <hr>
                            <?php endif; ?>
                            
                           <?php if (!empty($cita['certificado_uuid']) || !empty($cita['receta_uuid']) || !empty($cita['orden_uuid'])): ?>
                                <h4><i class="fa fa-files-o"></i> Documentos Adjuntos</h4>
                                <div class="btn-group">
                                    <?php if (!empty($cita['receta_uuid'])): ?>
                                        <a href="<?= BASE_URL ?>generar_documento.php?tipo=receta&uuid=<?= $cita['receta_uuid'] ?>" class="btn btn-danger btn-flat" target="_blank"><i class="fa fa-file-pdf-o"></i> Ver Receta</a>
                                    <?php endif; ?>
                                    <?php if (!empty($cita['certificado_uuid'])): ?>
                                        <a href="<?= BASE_URL ?>generar_documento.php?tipo=certificado&uuid=<?= $cita['certificado_uuid'] ?>" class="btn btn-warning btn-flat" target="_blank"><i class="fa fa-file-pdf-o"></i> Ver Certificado</a>
                                    <?php endif; ?>
                                    <!-- NUEVO BOTÓN PARA ORDEN MÉDICA -->
                                    <?php if (!empty($cita['orden_uuid'])): ?>
                                        <a href="<?= BASE_URL ?>generar_documento.php?tipo=orden&uuid=<?= $cita['orden_uuid'] ?>" class="btn btn-info btn-flat" target="_blank"><i class="fa fa-file-pdf-o"></i> Ver Orden Médica</a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>