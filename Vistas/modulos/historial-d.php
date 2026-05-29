<?php
// =========================================================================
// 1. SEGURIDAD Y CONTROL DE ACCESO
// =========================================================================
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Doctor", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

$rol_sesion = $_SESSION['rol'];
$id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;

// =========================================================================
// 2. INSTANCIAS DE CONTROLADORES
// =========================================================================
$doctoresControlador = new DoctoresC();
$citasControlador    = new CitasC();

// =========================================================================
// 3. CAPTURA Y BLINDAJE DE FILTROS
// =========================================================================
$filtros = [
    'id_tratamiento' => !empty($_POST['id_tratamiento']) ? (int)$_POST['id_tratamiento'] : null,
    'fecha_desde'    => $_POST['fecha_desde'] ?? '',
    'palabra_clave'  => trim($_POST['palabra_clave'] ?? '')
];

// Restriccion de rol y sede
$filtros['id_doctor'] = ($rol_sesion === 'Doctor') ? $_SESSION['id'] : (!empty($_POST['id_doctor']) ? (int)$_POST['id_doctor'] : null);
$filtros['id_consultorio'] = ($rol_sesion === 'Secretario') ? $id_consultorio_sesion : (!empty($_POST['id_consultorio']) ? (int)$_POST['id_consultorio'] : null);

// =========================================================================
// 4. CARGA DE DATOS PARA SELECTORES
// =========================================================================
$tratamientos_disponibles = !empty($filtros['id_doctor']) 
    ? TratamientosM::ListarTratamientosPorDoctorM($filtros['id_doctor']) 
    : TratamientosM::ListarTratamientosM();

$consultorios_disponibles = ($rol_sesion === 'Administrador') ? ConsultoriosM::ListarTodosLosConsultoriosM() : [];

$doctores_disponibles = [];
if ($rol_sesion === 'Secretario') {
    $doctores_disponibles = DoctoresM::ListarDoctoresPorConsultorioM($id_consultorio_sesion);
} else if ($rol_sesion === 'Administrador') {
    $doctores_disponibles = $doctoresControlador->ListarDoctoresC();
}

// =========================================================================
// 5. PROCESAMIENTO DE BUSQUEDA
// =========================================================================
$buscar = isset($_POST['btnBuscarHistorial']) || isset($_GET['id_paciente']);
$paciente_seleccionado = null;
$historial_citas = [];

// Autocompletado si se ingresa desde otra vista con parametro GET
if (isset($_GET['id_paciente']) && empty($_POST['palabra_clave'])) {
    $datosPac = PacientesM::ObtenerPacienteM($_GET['id_paciente']);
    if ($datosPac) {
        $filtros['palabra_clave'] = $datosPac['numero_documento'];
    }
}

if ($buscar) {
    $resultado_busqueda = $citasControlador->VerHistorialClinicoC($filtros);
    if ($resultado_busqueda) {
        $paciente_seleccionado = $resultado_busqueda['paciente'] ?? null;
        $historial_citas       = $resultado_busqueda['citas'] ?? [];
    }
}
?>

<style>
    .cita-item { border: 1px solid #e1e1e1; border-left: 6px solid #d2d6de; background: #fff; margin-bottom: 12px; border-radius: 4px; transition: all 0.2s ease; }
    .cita-item:hover { box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .border-finalizada, .border-completada { border-left-color: #00a65a !important; }
    .border-ausente { border-left-color: #0073b7 !important; }
    .border-pendiente { border-left-color: #f39c12 !important; }
    .border-cancelada { border-left-color: #f56954 !important; }
    .cita-header { display: block; padding: 12px 15px; color: #333; text-decoration: none !important; cursor: pointer; }
    .cita-body-content { border-top: 1px solid #f4f4f4; padding: 15px; background: #fafafa; }
    .status-badge { font-size: 10px; font-weight: bold; text-transform: uppercase; padding: 2px 8px; border-radius: 12px; border: 1px solid; }
    .badge-finalizada, .badge-completada { border-color: #00a65a; color: #00a65a; }
    .badge-ausente { border-color: #0073b7; color: #0073b7; }
    .badge-pendiente { border-color: #f39c12; color: #f39c12; }
    .badge-cancelada { border-color: #f56954; color: #f56954; }
    .table-receta-historial { font-size: 12px; margin-top: 10px; background: #fff; width: 100%; }
</style>

<section class="content-header">
    <h1>Historial Clínico <small><?= htmlspecialchars($rol_sesion) ?></small></h1>
</section>

<section class="content container-fluid">

    <?php if (isset($_SESSION['mensaje_pacientes'])): ?>
        <div class="alert alert-<?= $_SESSION['tipo_mensaje_pacientes'] ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert">×</button>
            <i class="icon fa fa-info"></i> <?= $_SESSION['mensaje_pacientes'] ?>
        </div>
        <?php unset($_SESSION['mensaje_pacientes'], $_SESSION['tipo_mensaje_pacientes']); ?>
    <?php endif; ?>

    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-filter text-blue"></i> Filtros de Búsqueda</h3>
        </div>
        <div class="box-body bg-gray-light">
            <form method="post">
                <div class="row">
                    <div class="col-md-12" style="margin-bottom: 15px;">
                        <div class="input-group input-group-lg">
                            <span class="input-group-addon bg-blue"><i class="fa fa-search"></i></span>
                            <input type="text" name="palabra_clave" class="form-control" placeholder="DNI o Nombre completo del paciente..." value="<?= htmlspecialchars($filtros['palabra_clave']) ?>">
                            <span class="input-group-btn">
                                <button type="submit" name="btnBuscarHistorial" class="btn btn-primary btn-flat">CONSULTAR</button>
                            </span>
                        </div>
                    </div>

                    <?php if ($rol_sesion !== 'Doctor'): ?>
                        <div class="col-md-3">
                            <label>Médico:</label>
                            <select name="id_doctor" class="form-control select2">
                                <option value="">Todos los profesionales</option>
                                <?php foreach ($doctores_disponibles as $d): ?>
                                    <option value="<?= $d['id'] ?>" <?= ($filtros['id_doctor'] == $d['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($d['apellido'] . ', ' . $d['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <?php if ($rol_sesion === 'Administrador'): ?>
                        <div class="col-md-3">
                            <label>Sede:</label>
                            <select name="id_consultorio" class="form-control select2">
                                <option value="">Todas las Sedes</option>
                                <?php foreach ($consultorios_disponibles as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= ($filtros['id_consultorio'] == $c['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="col-md-3">
                        <label>Tratamiento / Motivo:</label>
                        <select name="id_tratamiento" class="form-control select2">
                            <option value="">Cualquier tipo</option>
                            <?php foreach ($tratamientos_disponibles as $t): ?>
                                <option value="<?= $t['id'] ?>" <?= ($filtros['id_tratamiento'] == $t['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($t['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label>Desde Fecha:</label>
                        <input type="date" name="fecha_desde" class="form-control" value="<?= htmlspecialchars($filtros['fecha_desde']) ?>">
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$buscar): ?>
        <div class="alert alert-info text-center shadow-sm" style="margin-top: 20px; border: 2px dashed #3c8dbc; background: transparent !important; color: #3c8dbc !important; padding: 40px;">
            <h3><i class="fa fa-mouse-pointer"></i> Ingrese un paciente o seleccione un filtro para buscar.</h3>
        </div>
    <?php else: ?>

        <?php if ($paciente_seleccionado): ?>
            <div class="box box-widget widget-user-2 shadow-sm">
                <div class="widget-user-header bg-green-active">
                    <div class="widget-user-image">
                        <?php 
                            $fotoPath = (!empty($paciente_seleccionado['foto']) && file_exists($paciente_seleccionado['foto'])) 
                                        ? BASE_URL . $paciente_seleccionado['foto'] 
                                        : BASE_URL . 'Vistas/img/pacientes/default.png'; 
                        ?>
                        <img class="img-circle" src="<?= $fotoPath ?>" alt="Paciente" style="width:70px; height:70px; object-fit: cover; background: #fff; border: 2px solid #fff;">
                    </div>
                    <h3 class="widget-user-username"><?= htmlspecialchars($paciente_seleccionado['apellido'] . ', ' . $paciente_seleccionado['nombre']) ?></h3>
                    <h5 class="widget-user-desc">DNI: <?= htmlspecialchars($paciente_seleccionado['numero_documento']) ?></h5>
                </div>
                
                <div class="box-footer no-padding">
                    <div class="row" style="padding: 15px;">
                        <div class="col-md-8">
                            <?php 
                                $cobertura = !empty($paciente_seleccionado['nombre_obra_social']) ? $paciente_seleccionado['nombre_obra_social'] : (!empty($paciente_seleccionado['cobertura']) ? $paciente_seleccionado['cobertura'] : 'Particular');
                            ?>
                            <strong><i class="fa fa-shield text-green"></i> Cobertura Médica:</strong> 
                            <?= htmlspecialchars($cobertura) ?>
                            <?php if (!empty($paciente_seleccionado['plan'])): ?>
                                 | <strong>Plan:</strong> <?= htmlspecialchars($paciente_seleccionado['plan']) ?>
                            <?php endif; ?>
                            <br>

                            <strong><i class="fa fa-warning text-red"></i> Alergias:</strong> 
                            <?= empty($paciente_seleccionado['alergias']) ? 'Sin registros' : htmlspecialchars(implode(', ', array_column($paciente_seleccionado['alergias'], 'nombre'))) ?>
                            <br>
                            <strong><i class="fa fa-heartbeat text-blue"></i> Enfermedades:</strong>
                            <?= empty($paciente_seleccionado['enfermedades']) ? 'Sin registros' : htmlspecialchars(implode(', ', array_column($paciente_seleccionado['enfermedades'], 'nombre'))) ?>
                        </div>
                        <div class="col-md-4 text-right">
                            <?php if ($rol_sesion === 'Administrador' || $rol_sesion === 'Secretario'): ?>
                                <a href="<?= BASE_URL ?>index.php?url=editar-paciente&id=<?= $paciente_seleccionado['id'] ?>" class="btn btn-default btn-sm btn-flat">
                                    <i class="fa fa-edit text-blue"></i> Editar Perfil
                                </a>
                            <?php endif; ?>
                            
                            <?php $idFinal = $paciente_seleccionado['id'] ?? $paciente_seleccionado['id_paciente'] ?? null; ?>
                            <?php if($idFinal): ?>
                                <a href="<?= BASE_URL ?>index.php?url=paciente&id=<?= $idFinal ?>" class="btn btn-success btn-sm btn-flat">
                                    <i class="fa fa-file-text-o"></i> FICHA COMPLETA
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="box box-solid">
            <div class="box-header with-border"><h3 class="box-title">Historial de Consultas</h3></div>
            <div class="box-body">
                <?php if (empty($historial_citas)): ?>
                    <div class="alert alert-warning text-center">No se encontraron registros clínicos para los filtros seleccionados.</div>
                <?php else: ?>
                    <div class="panel-group" id="hist-acc">
                        <?php foreach ($historial_citas as $cita): 
                            $st = strtolower($cita['estado']);
                            $banderaClass = "border-" . $st;
                            $badgeClass = "badge-" . $st;
                            $receta = !empty($cita['receta_json']) ? json_decode($cita['receta_json'], true) : [];
                        ?>
                        <div class="cita-item <?= $banderaClass ?>">
                            <a class="cita-header" data-toggle="collapse" data-parent="#hist-acc" href="#c-<?= $cita['id'] ?>">
                                <div class="row">
                                    <div class="col-xs-3 col-sm-2"><strong><i class="fa fa-calendar"></i> <?= date("d/m/Y H:i", strtotime($cita['inicio'])) ?></strong></div>
                                    <div class="col-xs-6 col-sm-7">
                                        <span class="text-primary" style="font-weight:600; font-size: 15px;"><?= htmlspecialchars($cita['motivo']) ?></span><br>
                                        <small class="text-muted"><i class="fa fa-user"></i> Paciente: <strong><?= htmlspecialchars($cita['nyaP'] ?? 'Desconocido') ?></strong></small>
                                    </div>
                                    <div class="col-xs-3 col-sm-3 text-right">
                                        <span class="status-badge <?= $badgeClass ?>"><?= $cita['estado'] ?></span>
                                        <i class="fa fa-chevron-down text-muted" style="margin-left: 10px;"></i>
                                    </div>
                                </div>
                            </a>
                            <div id="c-<?= $cita['id'] ?>" class="panel-collapse collapse">
                                <div class="cita-body-content">
                                    <div class="row">
                                        <div class="col-md-7">
                                            <strong>Diagnóstico / Evolución:</strong>
                                            <p class="well well-sm bg-white" style="margin-top:5px;"><?= !empty($cita['observaciones']) ? nl2br(htmlspecialchars($cita['observaciones'])) : '<em>Sin notas registradas.</em>' ?></p>
                                            
                                            <?php if(!empty($cita['tratamientos_aplicados'])): ?>
                                                <strong>Procedimientos:</strong><br>
                                                <?php foreach(explode(',', $cita['tratamientos_aplicados']) as $t) echo "<span class='label label-primary' style='margin-right:3px;'>".trim($t)."</span>"; ?>
                                                <br><br>
                                            <?php endif; ?>

                                            <?php if(!empty($receta)): ?>
                                                <strong><i class="fa fa-medkit text-red"></i> Medicamentos Recetados:</strong>
                                                <table class="table table-bordered table-condensed table-receta-historial">
                                                    <thead>
                                                        <tr class="bg-gray">
                                                            <th>Fármaco / Presentación</th>
                                                            <th>Dosis</th>
                                                            <th>Frecuencia</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach($receta as $med): ?>
                                                            <tr>
                                                                <td><?= htmlspecialchars($med['nombre_completo']) ?></td>
                                                                <td><?= htmlspecialchars($med['dosis']) ?></td>
                                                                <td><?= htmlspecialchars($med['frecuencia']) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            <?php endif; ?>
                                        </div>
                                       <div class="col-md-4 col-md-offset-1" style="border-left: 1px solid #eee;">
    <strong>Atendido por:</strong> <?= htmlspecialchars($cita['doctor_atendio']) ?><br>
    <strong>Sede:</strong> <?= htmlspecialchars($cita['nombre_consultorio'] ?? 'N/A') ?>
    
    <?php 
    // Validación estricta: Que no esté vacío y que tenga al menos 10 caracteres (un UUID real tiene 36)
    $tieneReceta = !empty($cita['receta_uuid']) && strlen(trim($cita['receta_uuid'])) > 10;
    $tieneCertificado = !empty($cita['certificado_uuid']) && strlen(trim($cita['certificado_uuid'])) > 10;
    $tieneOrden = !empty($cita['orden_uuid']) && strlen(trim($cita['orden_uuid'])) > 10;
    
    if($tieneReceta || $tieneCertificado || $tieneOrden): 
    ?>
    <div class="btn-group-vertical btn-block" style="margin-top:15px;">
        <?php if($tieneReceta): ?>
            <a href="<?= BASE_URL ?>generar_documento.php?tipo=receta&uuid=<?= trim($cita['receta_uuid']) ?>" target="_blank" class="btn btn-default btn-xs btn-flat"><i class="fa fa-file-pdf-o text-red"></i> Ver Receta PDF</a>
        <?php endif; ?>
        
        <?php if($tieneCertificado): ?>
            <a href="<?= BASE_URL ?>generar_documento.php?tipo=certificado&uuid=<?= trim($cita['certificado_uuid']) ?>" target="_blank" class="btn btn-default btn-xs btn-flat"><i class="fa fa-file-pdf-o text-orange"></i> Ver Certificado PDF</a>
        <?php endif; ?>
        
        <?php if($tieneOrden): ?>
            <a href="<?= BASE_URL ?>generar_documento.php?tipo=orden&uuid=<?= trim($cita['orden_uuid']) ?>" target="_blank" class="btn btn-default btn-xs btn-flat"><i class="fa fa-file-pdf-o text-blue"></i> Ver Orden Médica PDF</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

</section>

<?php 
// Inclusion limpia del archivo JS propio
ob_start(); 
?>
<script src="<?= BASE_URL ?>Vistas/js/historial-d.js?v=<?= time() ?>"></script>
<?php 
global $scriptDinamico; 
$scriptDinamico .= ob_get_clean(); 
?>