<?php
// ==============================================================================
// 1. VERIFICACIÓN DE SEGURIDAD Y CONFIGURACIÓN
// ==============================================================================
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Doctor') {
    echo '<script>window.location.href = "' . BASE_URL . 'inicio";</script>';
    exit();
}

$id_doctor = $_SESSION['id'] ?? null;
if (!$id_doctor) {
    echo "<section class='content'><div class='alert alert-danger'>Error crítico: ID del doctor no definido.</div></section>";
    return;
}
$redirect_url = BASE_URL . "index.php?url=citas_doctor";

// ==============================================================================
// 2. INSTANCIACIÓN DE CONTROLADORES Y PROCESAMIENTO POST
// ==============================================================================
$citasController = new CitasC();
$pacientesController = new PacientesC();
$doctoresController = class_exists('DoctoresC') ? new DoctoresC() : null;
$consultoriosController = new ConsultoriosC();
$tratamientosController = class_exists('TratamientosC') ? new TratamientosC() : null;
$medicamentosController = class_exists('MedicamentosC') ? new MedicamentosC() : null;
$plantillasController = new PlantillasC();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['guardar_finalizacion'])) {
        $_POST['idCita'] = $_POST['id_cita_finalizar'];
        $resultado = $citasController->FinalizarCitaC();
        $_SESSION['mensaje_citas_doctor'] = $resultado['success'] ?? $resultado['error'];
        $_SESSION['tipo_mensaje_citas_doctor'] = isset($resultado['success']) ? "success" : "danger";
        
    } elseif (isset($_POST['cancelar_cita'])) {
        $id_cita = filter_input(INPUT_POST, 'id_cita', FILTER_VALIDATE_INT);
        $motivo = trim($_POST['motivo_cancelacion'] ?? '');
        $resultado = $citasController->CancelarCitaC($id_cita, $motivo);
        $_SESSION['mensaje_citas_doctor'] = $resultado['success'] ?? $resultado['error'];
        $_SESSION['tipo_mensaje_citas_doctor'] = isset($resultado['success']) ? "success" : "danger";
        
    } elseif (isset($_POST['crear_cita_doctor'])) {
        $resultado = $citasController->CrearCitaC();
        $_SESSION['mensaje_citas_doctor'] = ($resultado === true) ? "¡Cita agendada correctamente!" : "Error al crear la cita: " . $resultado;
        $_SESSION['tipo_mensaje_citas_doctor'] = ($resultado === true) ? "success" : "danger";
    }

    echo '<script>window.location.href = "' . $redirect_url . '";</script>';
    exit();
}

// ==============================================================================
// 3. CARGA DE DATOS PARA LA VISTA
// ==============================================================================
$citas = $citasController->VerCitasDoctorC($id_doctor);
$pacientes_agenda = $pacientesController->ListarPacientesC();

$presentaciones_aprobadas = $medicamentosController ? $medicamentosController->ObtenerAprobadosC() : []; 
$presentaciones_agrupadas = [];
foreach ($presentaciones_aprobadas as $pres) {
    $presentaciones_agrupadas[$pres['nombre_generico']][] = $pres;
}

$consultorio_id = $doctoresController ? $doctoresController->ObtenerConsultorioDeDoctorC($id_doctor) : null;
$tratamientos_disponibles = ($tratamientosController && $consultorio_id) ? $tratamientosController->ObtenerPorConsultorioC($consultorio_id) : [];

$lista_obras_sociales = class_exists('ObrasSocialesC') ? (new ObrasSocialesC())->ObtenerTodasC() : [];

$plantillasCertificados = $plantillasController->MostrarPlantillasC('certificado');
$plantillasRecetas = $plantillasController->MostrarPlantillasC('receta');

// ==============================================================================
// 4. CLASIFICACIÓN DE CITAS
// ==============================================================================
$citas_proximas = [];
$citas_pasadas_pendientes = [];
$citas_historial = [];
$ahora = new DateTime();

if (is_array($citas)) {
    foreach ($citas as $cita) {
        $fecha_cita = new DateTime($cita['inicio']);
        if ($fecha_cita >= $ahora && $cita['estado'] === 'Pendiente') {
            $citas_proximas[] = $cita;
        } elseif ($fecha_cita < $ahora && $cita['estado'] === 'Pendiente') {
            $citas_pasadas_pendientes[] = $cita;
        } else {
            $citas_historial[] = $cita;
        }
    }
}

function etiquetaEstado($estado) {
    $clases = ["Pendiente" => "label-warning", "Completada" => "label-success", "Cancelada" => "label-danger"];
    $returnEstado = isset($clases[$estado]) ? $clases[$estado] : "label-default";
    return "<span class='label $returnEstado'>$estado</span>";
}
?>

<section class="content-header">
    <h1>Mi Agenda de Citas</h1>
    <ol class="breadcrumb"><li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li><li class="active">Mi Agenda</li></ol>
</section>

<section class="content">
    
    <?php if (isset($_SESSION['mensaje_citas_doctor'])): ?>
    <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_citas_doctor']) ?> alert-dismissible shadow-sm">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>    
        <h4><i class="icon fa fa-info"></i> Notificación</h4>
        <?= htmlspecialchars($_SESSION['mensaje_citas_doctor']) ?>
    </div>
    <?php unset($_SESSION['mensaje_citas_doctor'], $_SESSION['tipo_mensaje_citas_doctor']); endif; ?>

    <div class="box shadow-sm">
        <div class="box-body">
            <button type="button" class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modalNuevaCita">
                <i class="fa fa-plus"></i> Agendar Nueva Cita
            </button>
        </div>
    </div>
    
    <div class="box box-primary shadow-sm">
        <div class="box-header with-border"><h3 class="box-title">Citas Próximas</h3></div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped dt-responsive" width="100%">
                <thead class="bg-primary text-white">
                    <tr><th>Fecha</th><th>Paciente</th><th>Motivo</th><th>Estado</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($citas_proximas as $cita): ?>
                    <tr>
                        <td style="font-weight: bold;"><?= date("d/m/Y H:i", strtotime($cita["inicio"])) ?></td>
                        <td><?= htmlspecialchars($cita["nyaP"] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($cita["motivo"]) ?></td>
                        <td><?= etiquetaEstado($cita["estado"]) ?></td>
                        <td>
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-success btn-flat btnFinalizarCita" data-toggle="modal" data-target="#modalFinalizarCita" data-id-cita="<?= $cita["id"] ?>"><i class="fa fa-check"></i> Atender</button>
                                <button type="button" class="btn btn-sm btn-danger btn-flat btnCancelarCita" data-toggle="modal" data-target="#modalCancelarCita" data-id-cita="<?= $cita["id"] ?>"><i class="fa fa-times"></i> Cancelar</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="box box-warning shadow-sm">
        <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-warning"></i> Citas Pendientes Vencidas</h3></div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped dt-responsive" width="100%">
                 <thead class="bg-warning"><tr><th>Fecha</th><th>Paciente</th><th>Motivo</th><th>Estado</th><th>Acciones</th></tr></thead>
                 <tbody>
                    <?php foreach ($citas_pasadas_pendientes as $cita): ?>
                    <tr>
                        <td class="text-danger"><strong><?= date("d/m/Y H:i", strtotime($cita["inicio"])) ?></strong></td>
                        <td><?= htmlspecialchars($cita["nyaP"] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($cita["motivo"]) ?></td>
                        <td><?= etiquetaEstado($cita["estado"]) ?></td>
                        <td><button type="button" class="btn btn-sm btn-danger btn-flat btnCancelarCita" data-toggle="modal" data-target="#modalCancelarCita" data-id-cita="<?= $cita["id"] ?>">Cancelar / Ausente</button></td>
                    </tr>
                    <?php endforeach; ?>
                 </tbody>
            </table>
        </div>
    </div>

    <div class="box box-default shadow-sm">
        <div class="box-header with-border"><h3 class="box-title">Historial de Citas (Pasadas)</h3></div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped dt-responsive" width="100%">
                <thead class="bg-gray"><tr><th>Fecha</th><th>Paciente</th><th>Motivo / Cancelación</th><th>Diagnóstico</th><th>Estado</th></tr></thead>
                <tbody>
                    <?php foreach ($citas_historial as $cita): ?>
                    <tr>
                        <td><?= date("d/m/Y H:i", strtotime($cita["inicio"])) ?></td>
                        <td><?= htmlspecialchars($cita["nyaP"] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($cita["motivo"] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($cita["observaciones"] ?? 'N/A') ?></td>
                        <td><?= etiquetaEstado($cita["estado"]) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modalCancelarCita">
        <div class="modal-dialog" role="document">
            <form method="post" action="<?= $redirect_url ?>">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white"><h5 class="modal-title">Cancelar Cita</h5></div>
                    <div class="modal-body">
                        <input type="hidden" name="id_cita" id="modalCancelarCitaId">
                        <div class="form-group">
                            <label>Motivo de cancelación (obligatorio):</label>
                            <textarea name="motivo_cancelacion" class="form-control" rows="3" required placeholder="Ej: Paciente no asistió, paciente pospuso..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                        <button type="submit" name="cancelar_cita" class="btn btn-danger btn-flat">Confirmar Cancelación</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalNuevaCita">
        <div class="modal-dialog" role="document">
            <form method="post" action="<?= $redirect_url ?>">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white"><h5 class="modal-title">Agendar Nueva Cita</h5></div>
                    <div class="modal-body">
                        <input type="hidden" name="id_doctor" value="<?= htmlspecialchars($id_doctor) ?>">
                        <input type="hidden" name="id_consultorio" value="<?= htmlspecialchars($consultorio_id) ?>">
                        
                        <div class="form-group">
                            <label for="id_paciente_crear">Paciente:</label>
                            <select id="id_paciente_crear" name="id_paciente" class="form-control select2" style="width: 100%;" required>
                                <option value="">-- Buscar por Nombre o DNI --</option>
                                <?php foreach ($pacientes_agenda as $paciente): ?>
                                    <option value="<?= htmlspecialchars($paciente['id']) ?>">
                                        <?= htmlspecialchars($paciente['apellido'] . ' ' . $paciente['nombre']) ?> - DNI: <?= htmlspecialchars($paciente['numero_documento'] ?? 'S/D') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="id_tratamiento_crear">Tratamiento (Motivo):</label>
                            <select id="id_tratamiento_crear" name="id_tratamiento" class="form-control select-tratamiento" required>
                                <option value="">-- Seleccione un tratamiento --</option>
                                <?php foreach ($tratamientos_disponibles as $trat): ?>
                                    <option value="<?= $trat['id'] ?>"><?= htmlspecialchars($trat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Cobertura / Medio de Pago:</label>
                            <select name="id_tipo_pago" id="id_tipo_pago_crear" class="form-control select-tipo-pago" required disabled>
                                <option value="">Seleccione un paciente primero...</option>
                            </select>
                            <input type="hidden" name="id_cobertura_aplicada" class="input-cobertura-aplicada">
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group"><label for="fecha_crear">Fecha:</label>
                                <input type="date" id="fecha_crear" name="fecha" class="form-control input-fecha" required min="<?= date('Y-m-d') ?>"></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group"><label for="hora_inicio_crear">Horarios Disponibles:</label>
                                <select id="hora_inicio_crear" name="hora_inicio" class="form-control select-hora-inicio" required disabled><option value="">-- Seleccione una fecha --</option></select></div>
                            </div>
                        </div>
                        <input type="hidden" name="hora_fin" id="hora_fin_crear">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                        <button type="submit" name="crear_cita_doctor" class="btn btn-primary btn-flat">Guardar Cita</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalFinalizarCita">
        <div class="modal-dialog modal-lg" role="document">
            <form method="post" action="<?= $redirect_url ?>">
                <div class="modal-content">
                    <div class="modal-header bg-green text-white"><h4 class="modal-title">Finalizar Atención Médica</h4></div>
                    <div class="modal-body" style="max-height: 75vh; overflow-y: auto; background-color: #f9fafc;">
                        <input type="hidden" name="id_cita_finalizar" id="id_cita_finalizar">
                        
                        <div class="box box-solid shadow-sm">
                            <div class="box-header with-border"><h4 class="box-title text-primary"><i class="fa fa-credit-card"></i> 1. Facturación de Cita</h4></div>
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <label>Confirmar Medio de Pago:</label>
                                        <select name="id_tipo_pago_finalizar" id="id_tipo_pago_finalizar" class="form-control select-tipo-pago" required>
                                            <option value="">Seleccione...</option>
                                            <?php foreach($lista_obras_sociales as $os): ?>
                                                <option value="<?= $os['id'] ?>"><?= htmlspecialchars($os['nombre']) ?> (<?= strtoupper($os['tipo']) ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="hidden" name="id_cobertura_aplicada_finalizar" id="id_cobertura_aplicada_finalizar">
                                        <input type="hidden" id="id_paciente_finalizar" class="select-paciente-finalizar"> 
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="box box-solid shadow-sm">
                            <div class="box-header with-border"><h4 class="box-title text-primary"><i class="fa fa-stethoscope"></i> 2. Historia Clínica</h4></div>
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-6"><div class="form-group"><label>Peso (kg):</label><input type="number" step="0.1" class="form-control" name="peso" id="peso_finalizar"></div></div>
                                    <div class="col-md-6"><div class="form-group"><label>Presión Arterial:</label><input type="text" class="form-control" name="presion_arterial" id="presion_arterial_finalizar" placeholder="Ej. 120/80"></div></div>
                                </div>
                                <div class="form-group">
                                    <label>Tratamientos Aplicados en Consulta:</label>
                                    <select class="form-control select2" name="tratamientos[]" multiple style="width: 100%;">
                                        <?php foreach ($tratamientos_disponibles as $trat): ?>
                                            <option value="<?= $trat['id'] ?>"><?= htmlspecialchars($trat['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group"><label>Diagnóstico / Observaciones Clínicas (Obligatorio):</label><textarea class="form-control" name="observaciones" id="observaciones_finalizar" rows="3" required></textarea></div>
                            </div>
                        </div>

                        <div class="box box-solid shadow-sm">
                            <div class="box-header with-border"><h4 class="box-title text-primary"><i class="fa fa-medkit"></i> 3. Generador de Recetas Electrónicas</h4></div>
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-9">
                                        <label>Buscar en Vademécum:</label>
                                        <select class="form-control select2" id="select-medicamento-inventario" style="width: 100%;">
                                            <option value="">Buscar fármaco por nombre genérico...</option>
                                            <?php foreach ($presentaciones_agrupadas as $farmaco_generico => $presentaciones): ?>
                                                <optgroup label="<?= htmlspecialchars($farmaco_generico) ?>">
                                                <?php foreach ($presentaciones as $pres): ?>
                                                    <option value="<?= $pres['id'] ?>" data-nombre="<?= htmlspecialchars($farmaco_generico . ' - ' . $pres['presentacion']) ?>"><?= htmlspecialchars($pres['presentacion']) ?></option>
                                                <?php endforeach; ?>
                                                </optgroup>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label>&nbsp;</label>
                                        <button type="button" class="btn btn-success btn-block btn-flat" id="btn-anadir-de-inventario">Añadir a Receta</button>
                                    </div>
                                </div>
                                
                                <a style="cursor: pointer; color: #3c8dbc; display: block; margin-top: 10px; margin-bottom: 10px; font-weight: bold;" data-toggle="collapse" data-target="#collapseManual">
                                    <i class="fa fa-pencil-square"></i> O indicar medicamento libre (Fuera de stock)
                                </a>
                                
                                <div id="collapseManual" class="collapse">
                                    <div class="well well-sm" style="background-color: #fff;">
                                        <div class="row">
                                            <div class="col-sm-6"><div class="form-group"><label>Fármaco Genérico</label><input type="text" id="manual-farmaco" class="form-control" placeholder="Ej: Ibuprofeno"></div></div>
                                            <div class="col-sm-6"><div class="form-group"><label>Presentación</label><input type="text" id="manual-presentacion" class="form-control" placeholder="Ej: 800mg Comprimidos"></div></div>
                                        </div>
                                        <div class="row">
                                            <div class="col-sm-6"><div class="form-group"><label>Dosis recomendada</label><input type="text" id="manual-dosis" class="form-control" placeholder="Ej: 1 comprimido"></div></div>
                                            <div class="col-sm-6"><div class="form-group"><label>Frecuencia / Duración</label><input type="text" id="manual-frecuencia" class="form-control" placeholder="Ej: cada 8 horas por 7 días"></div></div>
                                        </div>
                                        <button type="button" class="btn btn-primary btn-sm pull-right btn-flat" id="btn-anadir-manual">Agregar a Vademécum Temporal</button>
                                        <div class="clearfix"></div>
                                    </div>
                                </div>
                                
                                <h5 style="margin-top: 20px; font-weight: bold;">Contenido de la Receta Actual:</h5>
                                <table class="table table-bordered bg-white">
                                    <thead class="bg-gray"><tr><th>Medicamento</th><th>Dosis</th><th>Frecuencia</th><th>Instrucciones</th><th style="width: 40px;"></th></tr></thead>
                                    <tbody id="tbody-receta-actual"></tbody>
                                </table>
                                <input type="hidden" name="receta_json" id="receta_json_hidden">
                                
                                <div class="form-group"><label>Instrucciones generales para la receta:</label><textarea class="form-control" name="indicaciones_receta" id="indicaciones_receta_finalizar" rows="2" placeholder="Ej: Acompañar con abundante líquido..."></textarea></div>
                            </div>
                        </div>

                        <div class="box box-solid shadow-sm">
                            <div class="box-header with-border"><h4 class="box-title text-primary"><i class="fa fa-file-pdf-o"></i> 4. Generación de Documentos PDF</h4></div>
                            <div class="box-body">
                                <div class="form-group">
                                    <label class="checkbox-inline" style="font-weight: bold;"><input type="checkbox" id="generar_certificado_check" value="1"> Emitir Certificado Médico</label>
                                    <label class="checkbox-inline" style="font-weight: bold; margin-left: 20px;"><input type="checkbox" id="generar_receta_check" value="1"> Emitir Receta Digital (Formato Libre)</label>
                                </div>
                                
                                <div id="contenedor_certificado" style="display:none; padding: 15px; border: 1px dashed #3c8dbc; margin-top: 15px; background-color: #fff;">
                                    <div class="form-group"><label>Seleccionar Plantilla:</label><select class="form-control" id="select_plantilla_certificado"><option value="">Elija una plantilla base...</option><?php foreach ($plantillasCertificados as $plantilla): ?><option value="<?= $plantilla['id'] ?>"><?= htmlspecialchars($plantilla['titulo']) ?></option><?php endforeach; ?></select></div>
                                    <div class="form-group"><label>Cuerpo del Certificado:</label><textarea class="form-control" name="certificado_texto_final" id="certificado_texto_final" rows="6"></textarea></div>
                                    <button type="button" class="btn btn-info btn-sm btn-flat" data-toggle="modal" data-target="#modalDiasReposo"><i class="fa fa-calendar-plus-o"></i> Calcular Días de Reposo</button>
                                </div>
                                
                                <div id="contenedor_receta_pdf" style="display:none; padding: 15px; border: 1px dashed #00a65a; margin-top: 15px; background-color: #fff;">
                                    <div class="form-group"><label>Seleccionar Plantilla:</label><select class="form-control" id="select_plantilla_receta"><option value="">Elija una plantilla base...</option><?php foreach ($plantillasRecetas as $plantilla): ?><option value="<?= $plantilla['id'] ?>"><?= htmlspecialchars($plantilla['titulo']) ?></option><?php endforeach; ?></select></div>
                                    <div class="form-group"><label>Cuerpo de la Receta:</label><textarea class="form-control" name="receta_texto_final" id="receta_texto_final" rows="6"></textarea></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                        <button type="submit" name="guardar_finalizacion" class="btn btn-success btn-flat btn-lg">Finalizar y Guardar Historial</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalDiasReposo" style="z-index: 1060;">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-info text-white"><h4 class="modal-title">Asistente de Reposo</h4></div>
                <div class="modal-body">
                    <div class="form-group"><label>Cantidad de días de reposo:</label><input type="number" id="dias_reposo_input" class="form-control" min="1" value="1"></div>
                    <p class="text-muted"><small>Las variables {DIAS_REPOSO}, {FECHA_INICIO_REPOSO} y {FECHA_FIN_REPOSO} en su plantilla serán reemplazadas automáticamente.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary btn-block btn-flat" id="btn-aplicar-reposo">Aplicar al Texto</button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php 
// Pasamos Variables a JS
ob_start(); 
?>
<script>
    var BASE_URL_GLOBAL = '<?= BASE_URL ?>';
</script>
<script src="<?= BASE_URL ?>Vistas/js/citas-doctor.js"></script>
<?php 
global $scriptDinamico; 
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>