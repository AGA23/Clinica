<?php
// ==============================================================================
// 1. REPARACIÓN CRÍTICA DE SESIÓN
// ==============================================================================
if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Secretario' && empty($_SESSION['id_consultorio'])) {
    if (class_exists('SecretariosC')) {
        $secretariosControlador = new SecretariosC();
        $todos = $secretariosControlador->VerSecretariosC(); 
        if (is_array($todos)) {
            foreach ($todos as $s) {
                if (isset($s['id']) && $s['id'] == $_SESSION['id']) {
                    $_SESSION['id_consultorio'] = $s['id_consultorio'];
                    break;
                }
            }
        }
    }
}

$id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;

// ==============================================================================
// 2. INSTANCIACIÓN DE CONTROLADORES Y PROCESAMIENTO
// ==============================================================================
$citasControlador = new CitasC();
$pacientesControlador = new PacientesC();

if (isset($_POST['crear_cita_secretario'])) { 
    $citasControlador->CrearCitaSecretarioC(); 
}
if (isset($_POST['editar_cita_secretario'])) { 
    $citasControlador->ActualizarCitaC(); 
}

$pacientes_agenda = $pacientesControlador->ListarPacientesC() ?: [];
?>

<style>
    .fc-event {
        border: none !important;
        border-left: 5px solid rgba(0,0,0,0.2) !important;
        border-radius: 4px !important;
        padding: 6px !important;
        box-shadow: 0 3px 6px rgba(0,0,0,0.16);
        min-height: 65px !important; 
        margin-bottom: 4px !important;
    }
    .fc-time { font-weight: bold !important; font-size: 13px !important; display: block; margin-bottom: 2px; }
    .fc-title { font-weight: bold !important; font-size: 14px !important; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    
    .event-details-box {
        margin-top: 5px;
        font-size: 11.5px;
        line-height: 1.3;
        border-top: 1px solid rgba(255,255,255,0.4);
        padding-top: 4px;
        color: #fff;
    }
    .event-details-box i { width: 15px; text-align: center; margin-right: 3px; }
    .fc-day-grid-event { margin: 2px 5px !important; }
</style>

<section class="content-header">
    <h1>Calendario de Citas <small>Panel Secretario</small></h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Calendario de Citas</li>
    </ol>
</section>

<section class="content">
    <?php if (isset($_SESSION['mensaje_calendario'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_calendario']) ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert">×</button>
            <h4><i class="icon fa fa-info"></i> Notificación</h4>
            <?= htmlspecialchars($_SESSION['mensaje_calendario']) ?>
        </div>
        <?php unset($_SESSION['mensaje_calendario'], $_SESSION['tipo_mensaje_calendario']); endif; ?>

    <?php if(empty($id_consultorio_sesion)): ?>
        <div class="alert alert-danger shadow-sm">
            <h4><i class="icon fa fa-ban"></i> Error de Sesión</h4>
            No se detectó su sede o consultorio asignado. Intente cerrar sesión y volver a entrar.
        </div>
    <?php endif; ?>

    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modal-nueva-cita">
                <i class="fa fa-plus"></i> Agendar Nueva Cita
            </button>
        </div>
        <div class="box-body no-padding">
            <div id="calendario-citas-secretario"></div>
        </div>
    </div>
</section>

<div class="modal fade" id="modal-detalle-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Detalles de la Cita</h4>
            </div>
            <div class="modal-body">
                <dl class="dl-horizontal" style="font-size: 16px;">
                    <dt>Paciente:</dt><dd id="detalle-paciente"></dd>
                    <dt>Doctor:</dt><dd id="detalle-doctor"></dd>
                    <dt>Consultorio:</dt><dd id="detalle-consultorio"></dd>
                    <dt>Fecha:</dt><dd id="detalle-fecha"></dd>
                    <dt>Motivo:</dt><dd id="detalle-motivo"></dd>
                    <dt>Estado:</dt><dd id="detalle-estado"></dd>
                    <dt>Cobertura:</dt><dd id="detalle-cobertura">Cargando...</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-warning btn-flat btn-editar-cita">Editar / Reprogramar</button>
                <button type="button" class="btn btn-danger btn-flat btn-cancelar-cita">Cancelar Cita</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-nueva-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="redirect_url" value="calendario-citas">
                <input type="hidden" name="id_consultorio" value="<?= htmlspecialchars($id_consultorio_sesion) ?>">
                
                <div class="modal-header bg-primary text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Agendar Nueva Cita</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Doctor:</label>
                        <select name="id_doctor" class="form-control select-doctor" required disabled><option>Cargando...</option></select>
                    </div>
                    <div class="form-group">
                        <label>Tratamiento:</label>
                        <select name="id_tratamiento" class="form-control select-tratamiento" required disabled><option>Cargando...</option></select>
                    </div>
                    <div class="form-group">
                        <label>Paciente:</label>
                        <select name="id_paciente" class="form-control select-paciente-nueva-cita select2" style="width: 100%;" required>
                            <option value="">Buscar Paciente...</option>
                            <?php foreach($pacientes_agenda as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['apellido'].' '.$p['nombre'].' - '.($p['numero_documento'] ?? 'S/D')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cobertura:</label>
                        <select name="id_tipo_pago" class="form-control select-tipo-pago" required disabled><option>Seleccione paciente...</option></select>
                        <input type="hidden" name="id_cobertura_aplicada" class="input-cobertura-aplicada">
                    </div>
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Fecha:</label>
                                <input type="date" name="fecha" class="form-control input-fecha" required min="<?= date('Y-m-d') ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Hora Inicio:</label>
                                <select name="hora_inicio" class="form-control select-hora-inicio" required disabled></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Hora Fin:</label>
                                <input type="time" name="hora_fin" class="form-control input-hora-fin" readonly>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-flat" name="crear_cita_secretario">Guardar Cita</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-editar-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="id_cita_editar" id="id_cita_editar">
                <input type="hidden" name="id_consultorio" value="<?= htmlspecialchars($id_consultorio_sesion) ?>">
                
                <div class="modal-header bg-warning text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Editar / Reprogramar Cita</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Doctor:</label>
                        <select name="id_doctor_editar" id="id_doctor_editar" class="form-control select-doctor" required></select>
                    </div>
                    <div class="form-group">
                        <label>Tratamiento:</label>
                        <select name="id_tratamiento_editar" id="id_tratamiento_editar" class="form-control select-tratamiento" required></select>
                    </div>
                    <div class="form-group">
                        <label>Paciente:</label>
                        <input type="text" id="paciente_editar_nombre" class="form-control" readonly>
                        <input type="hidden" name="id_paciente_editar" id="id_paciente_editar">
                    </div>
                    <div class="form-group">
                        <label>Cobertura:</label>
                        <select name="id_tipo_pago_editar" id="id_tipo_pago_editar" class="form-control select-tipo-pago" required></select>
                        <input type="hidden" name="id_cobertura_aplicada_editar" id="id_cobertura_aplicada_editar" class="input-cobertura-aplicada">
                    </div>
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Fecha:</label>
                                <input type="date" name="fecha_editar" id="fecha_editar" class="form-control input-fecha" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Hora:</label>
                                <select name="hora_inicio_editar" id="hora_inicio_editar" class="form-control select-hora-inicio" required></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Fin:</label>
                                <input type="time" name="hora_fin_editar" id="hora_fin_editar" class="form-control input-hora-fin" readonly>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-flat" name="editar_cita_secretario">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
// Pasamos el ID del consultorio a JS antes de cargar el script externo
ob_start(); 
?>
<script>
    var ID_CONSULTORIO_SEC_GLOBAL = '<?= $id_consultorio_sesion ?>';
</script>
<script src="<?= BASE_URL ?>Vistas/js/calendario-secretario.js"></script>
<?php 
global $scriptDinamico; 
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>