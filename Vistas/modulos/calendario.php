<?php
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Administrador", "Secretario", "Doctor"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

$rol_sesion            = $_SESSION["rol"];
$id_consultorio_sesion = $_SESSION["id_consultorio"] ?? null;
$id_usuario_sesion     = $_SESSION["id"];

$citasControlador        = new CitasC();
$consultoriosControlador = new ConsultoriosC();
$pacientesControlador    = new PacientesC();
$bloqueosControlador     = new BloqueosC();

if (isset($_POST['crear_cita_secretario']))  $citasControlador->CrearCitaSecretarioC();
if (isset($_POST['editar_cita_secretario'])) $citasControlador->ActualizarCitaC();
if (isset($_POST['guardar_bloqueo_doctor'])) $bloqueosControlador->CrearBloqueoMaestroC();

$lista_completa_consultorios = ($rol_sesion === 'Administrador')
    ? $consultoriosControlador->ObtenerListaConsultoriosC()
    : [];
$pacientes_agenda = $pacientesControlador->ListarPacientesC() ?: [];
?>

<style>
.fc-nonbusiness  { background-color: rgba(44, 62, 80, 0.08) !important; }
.fc-now-indicator{ border-top: 2px solid #e74c3c !important; }
.fc-axis         { font-weight: bold; color: #333; }
#tabla-resumen-dia th { background-color: #f4f6f9; }
.fc-event        { border: none !important; border-left: 5px solid rgba(0,0,0,0.3) !important; border-radius: 4px !important; padding: 6px !important; box-shadow: 0 3px 6px rgba(0,0,0,0.16); min-height: 65px !important; margin-bottom: 4px !important; }
.fc-time         { font-weight: bold !important; font-size: 13px !important; display: block; margin-bottom: 2px; }
.fc-title        { font-weight: bold !important; font-size: 14px !important; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.fc-day-grid-event { margin: 2px 5px !important; }
.legend-label    { display: inline-block; margin-right: 8px; margin-bottom: 4px; padding: 4px 8px; border-radius: 3px; font-size: 12px; font-weight: bold; color: #fff; box-shadow: 0 1px 2px rgba(0,0,0,0.2); }
</style>

<link rel="stylesheet" href="<?= BASE_URL ?>Vistas/bower_components/fullcalendar/dist/fullcalendar.print.min.css" media="print">

<section class="content-header">
    <h1>Agenda Médica <small><?= htmlspecialchars($rol_sesion) ?></small></h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Agenda Global</li>
    </ol>
</section>

<section class="content">

    <?php if (isset($_SESSION['mensaje_calendario'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_calendario']) ?> alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h4><i class="icon fa fa-info"></i> Notificación</h4>
            <?= htmlspecialchars($_SESSION['mensaje_calendario']) ?>
        </div>
        <?php unset($_SESSION['mensaje_calendario'], $_SESSION['tipo_mensaje_calendario']); ?>
    <?php endif; ?>

    <!-- FILTROS -->
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-filter text-blue"></i> Filtros de Agenda</h3>
        </div>
        <div class="box-body bg-gray-light">
            <div class="row">

                <?php if ($rol_sesion === 'Administrador'): ?>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Sede:</label>
                        <select id="filtro-consultorio" class="form-control select2">
                            <option value="">-- Todas --</option>
                            <?php foreach ($lista_completa_consultorios as $con): ?>
                                <option value="<?= $con['id'] ?>"><?= htmlspecialchars($con['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php else: ?>
                    <input type="hidden" id="filtro-consultorio" value="<?= htmlspecialchars($id_consultorio_sesion) ?>">
                <?php endif; ?>

                <?php if ($rol_sesion !== 'Doctor'): ?>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Doctor:</label>
                        <select id="filtro-doctor" class="form-control select2"
                            <?= ($rol_sesion === 'Administrador') ? 'disabled' : '' ?>>
                            <?php if ($rol_sesion === 'Administrador'): ?>
                                <option value="">-- Sede primero --</option>
                            <?php else: ?>
                                <option value="">-- Todos --</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <?php else: ?>
                    <input type="hidden" id="filtro-doctor" value="<?= htmlspecialchars($id_usuario_sesion) ?>">
                <?php endif; ?>

                <div class="col-md-3">
                    <div class="form-group">
                        <label>Paciente:</label>
                        <div class="input-group">
                            <input type="text" id="filtro-paciente" class="form-control" placeholder="DNI o Nombre...">
                            <span class="input-group-btn">
                                <button type="button" id="btn-buscar-filtro" class="btn btn-primary btn-flat">
                                    <i class="fa fa-search"></i>
                                </button>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="form-group">
                        <label>Estado:</label>
                        <select id="filtro-estado" class="form-control">
                            <option value="">Todos</option>
                            <option value="Pendiente">Pendiente</option>
                            <option value="En Espera">En Espera (Sala)</option>
                            <option value="En Curso">En Curso (Atendiendo)</option>
                            <option value="Finalizada">Finalizada / Completada</option>
                            <option value="Cancelada">Cancelada</option>
                            <option value="Ausente">Ausente</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="form-group">
                        <label>Saltar a Fecha:</label>
                        <input type="date" id="filtro-fecha" class="form-control">
                    </div>
                </div>

                <div class="col-md-1">
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button id="limpiar-filtros" class="btn btn-default btn-block btn-flat">
                            <i class="fa fa-refresh"></i>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- CALENDARIO -->
    <div class="box box-solid">
        <div class="box-header with-border">
            <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modal-nueva-cita">
                <i class="fa fa-plus"></i> Agendar Nueva Cita
            </button>

            <?php if ($rol_sesion === 'Doctor' || $rol_sesion === 'Administrador'): ?>
                <button class="btn btn-default btn-flat" data-toggle="modal" data-target="#modal-bloqueo-doctor">
                    <i class="fa fa-lock"></i> Bloquear Horario
                </button>
            <?php endif; ?>

            <div class="pull-right" style="margin-top:5px;">
                <span class="legend-label" style="background-color:#647687;">Pendiente</span>
                <span class="legend-label" style="background-color:#d68910;">En Sala</span>
                <span class="legend-label" style="background-color:#c0392b;">Esperando (retraso)</span>
                <span class="legend-label" style="background-color:#2980b9;">Atendiendo</span>
                <span class="legend-label" style="background-color:#e67e22;">Atrasado (se extendió)</span>
                <span class="legend-label" style="background-color:#27ae60;">Finalizada</span>
                <span class="legend-label" style="background-color:#8c6b9e;">Ausente</span>
                <span class="legend-label" style="background-color:#2c3e50;"><i class="fa fa-lock"></i> Bloqueo</span>
            </div>
        </div>
        <div class="box-body no-padding">
            <div id="calendario-maestro"></div>
        </div>
    </div>

</section>

<!-- MODAL DETALLE CITA -->
<div class="modal fade" id="modal-detalle-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Gestión de Cita</h4>
            </div>
            <div class="modal-body">
                <dl class="dl-horizontal" style="font-size:16px;">
                    <dt>Paciente:</dt>  <dd id="det-paciente"></dd>
                    <dt>Doctor:</dt>    <dd id="det-doctor"></dd>
                    <dt>Sede:</dt>      <dd id="det-consultorio"></dd>
                    <dt>Fecha/Hora:</dt><dd id="det-fecha"></dd>
                    <dt>Motivo:</dt>    <dd id="det-motivo"></dd>
                    <dt>Cobertura:</dt> <dd id="det-cobertura"></dd>
                    <dt>Estado:</dt>    <dd id="det-estado"></dd>
                    <dt>Alerta:</dt>
                    <dd id="det-retraso" class="text-danger" style="display:none;">
                        <i class="fa fa-warning"></i> Retraso Detectado
                    </dd>
                </dl>
            </div>
            <div class="modal-footer" style="background:#f4f4f4;">
                <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-warning btn-flat btn-accion-estado"
                    id="btn-estado-espera" data-estado="En Espera" style="display:none;">
                    <i class="fa fa-clock-o"></i> En Sala
                </button>
                <button type="button" class="btn btn-success btn-flat btn-accion-estado"
                    id="btn-estado-curso" data-estado="En Curso" style="display:none;">
                    <i class="fa fa-stethoscope"></i> Iniciar Atención
                </button>
                <button type="button" class="btn btn-primary btn-flat"
                    id="btn-estado-finalizar" style="display:none;">
                    <i class="fa fa-check-square-o"></i> Finalizar
                </button>
                <?php if ($rol_sesion !== 'Doctor'): ?>
                <button type="button" class="btn btn-default btn-flat btn-editar-cita" style="display:none;">
                    Reprogramar
                </button>
                <button type="button" class="btn btn-danger btn-flat btn-cancelar-cita" style="display:none;">
                    Cancelar
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- MODAL NUEVA CITA -->
<div class="modal fade" id="modal-nueva-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="redirect_url" value="calendario">
                <div class="modal-header bg-primary text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Agendar Nueva Cita</h4>
                </div>
                <div class="modal-body">

                    <?php if ($rol_sesion === 'Administrador'): ?>
                    <div class="form-group">
                        <label>Sede:</label>
                        <select name="id_consultorio" class="form-control select-consultorio" required>
                            <option value="">Seleccione sede...</option>
                            <?php foreach ($lista_completa_consultorios as $con): ?>
                                <option value="<?= $con['id'] ?>"><?= htmlspecialchars($con['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="id_consultorio"
                            value="<?= htmlspecialchars($id_consultorio_sesion) ?>"
                            class="select-consultorio">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Doctor:</label>
                        <?php if ($rol_sesion !== 'Doctor'): ?>
                            <select name="id_doctor" class="form-control select-doctor" required
                                <?= ($rol_sesion === 'Administrador') ? 'disabled' : '' ?>>
                                <option value="">
                                    <?= ($rol_sesion === 'Administrador') ? 'Seleccione sede primero...' : 'Seleccione Doctor...' ?>
                                </option>
                            </select>
                        <?php else: ?>
                            <input type="hidden" name="id_doctor" value="<?= htmlspecialchars($id_usuario_sesion) ?>" class="select-doctor">
                            <input type="text" class="form-control"
                                value="Dr/a. <?= htmlspecialchars($_SESSION['nombre'] . ' ' . $_SESSION['apellido']) ?>"
                                disabled>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Tratamiento:</label>
                        <select name="id_tratamiento" class="form-control select-tratamiento" required disabled>
                            <option>Seleccione Doctor primero</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Paciente:</label>
                        <select name="id_paciente" class="form-control select2 select-paciente"
                            style="width:100%;" required>
                            <option value="">-- Buscar Paciente --</option>
                            <?php foreach ($pacientes_agenda as $pac): ?>
                                <option value="<?= $pac['id'] ?>">
                                    <?= htmlspecialchars($pac['apellido'] . ' ' . $pac['nombre']) ?>
                                    - DNI: <?= htmlspecialchars($pac['numero_documento'] ?? 'N/A') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Cobertura:</label>
                        <select name="id_tipo_pago" class="form-control select-tipo-pago" required disabled></select>
                        <input type="hidden" name="id_cobertura_aplicada" class="input-cobertura-aplicada">
                    </div>

                    <div class="row">
                        <div class="col-md-5">
                            <label>Fecha:</label>
                            <input type="date" name="fecha" class="form-control input-fecha"
                                required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4">
                            <label>Hora Inicio:</label>
                            <select name="hora_inicio" class="form-control select-hora-inicio" required disabled></select>
                        </div>
                        <div class="col-md-3">
                            <label>Fin Aprox:</label>
                            <input type="time" name="hora_fin" class="form-control input-hora-fin" readonly>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary btn-flat" name="crear_cita_secretario">Guardar Cita</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDITAR CITA -->
<?php if ($rol_sesion !== 'Doctor'): ?>
<div class="modal fade" id="modal-editar-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="redirect_url" value="calendario">
                <input type="hidden" name="id_cita_editar" id="id_cita_editar">
                <div class="modal-header bg-warning text-white">
                    <h4 class="modal-title">Reprogramar Cita</h4>
                </div>
                <div class="modal-body">
                    <?php if ($rol_sesion === 'Administrador'): ?>
                    <div class="form-group">
                        <label>Sede:</label>
                        <select name="id_consultorio" id="consultorio_display_editar"
                            class="form-control select-consultorio" required>
                            <?php foreach ($lista_completa_consultorios as $con): ?>
                                <option value="<?= $con['id'] ?>"><?= htmlspecialchars($con['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="id_consultorio" id="consultorio_display_editar"
                            value="<?= htmlspecialchars($id_consultorio_sesion) ?>"
                            class="select-consultorio">
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Doctor:</label>
                        <select name="id_doctor_editar" id="id_doctor_editar"
                            class="form-control select-doctor" required></select>
                    </div>
                    <div class="form-group">
                        <label>Tratamiento:</label>
                        <select name="id_tratamiento_editar" id="id_tratamiento_editar"
                            class="form-control select-tratamiento" required></select>
                    </div>
                    <div class="form-group">
                        <label>Paciente:</label>
                        <select name="id_paciente_editar" id="id_paciente_editar"
                            class="form-control select2 select-paciente" style="width:100%;" required>
                            <?php foreach ($pacientes_agenda as $pac): ?>
                                <option value="<?= $pac['id'] ?>">
                                    <?= htmlspecialchars($pac['apellido'] . ' ' . $pac['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cobertura:</label>
                        <select name="id_tipo_pago_editar" id="id_tipo_pago_editar"
                            class="form-control select-tipo-pago" required></select>
                        <input type="hidden" name="id_cobertura_aplicada_editar"
                            id="id_cobertura_aplicada_editar" class="input-cobertura-aplicada">
                    </div>
                    <div class="row">
                        <div class="col-md-5">
                            <label>Fecha:</label>
                            <input type="date" name="fecha_editar" id="fecha_editar"
                                class="form-control input-fecha" required>
                        </div>
                        <div class="col-md-4">
                            <label>Hora Inicio:</label>
                            <select name="hora_inicio_editar" id="hora_inicio_editar"
                                class="form-control select-hora-inicio" required></select>
                        </div>
                        <div class="col-md-3">
                            <label>Fin Aprox:</label>
                            <input type="time" name="hora_fin_editar" id="hora_fin_editar"
                                class="form-control input-hora-fin" readonly>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                    <button type="submit" name="editar_cita_secretario" class="btn btn-warning btn-flat">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- MODAL BLOQUEO -->
<div class="modal fade" id="modal-bloqueo-doctor">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header" style="background:#2c3e50; color:white;">
                    <h4 class="modal-title"><i class="fa fa-lock"></i> Bloquear Agenda</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_doctor"
                        value="<?= ($rol_sesion === 'Doctor') ? $id_usuario_sesion : '' ?>"
                        id="id_doctor_bloqueo">
                    <input type="hidden" name="id_consultorio" value="<?= $id_consultorio_sesion ?>">
                    <div class="row">
                        <div class="col-md-6">
                            <label>Inicio:</label>
                            <input type="datetime-local" name="inicio_bloqueo"
                                id="inicio_bloqueo_input" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label>Fin:</label>
                            <input type="datetime-local" name="fin_bloqueo"
                                id="fin_bloqueo_input" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top:10px;">
                        <label>Motivo:</label>
                        <input type="text" name="motivo_bloqueo" class="form-control"
                            placeholder="Ej: Congreso, Emergencia..." required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                    <button type="submit" name="guardar_bloqueo_doctor" class="btn btn-flat"
                        style="background:#2c3e50; color:white;">Confirmar Bloqueo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL RESUMEN DÍA -->
<div class="modal fade" id="modal-resumen-dia">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius:8px;">
            <div class="modal-header bg-primary text-white">
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">
                    <i class="fa fa-list"></i> Resumen del Día:
                    <span id="resumen-fecha-titulo"></span>
                </h4>
            </div>
            <div class="modal-body">
                <table class="table table-hover table-striped" id="tabla-resumen-dia">
                    <thead>
                        <tr class="bg-gray">
                            <th>Hora</th>
                            <th>Paciente / DNI</th>
                            <th>Cobertura</th>
                            <th>Tratamiento</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btn-nueva-cita-resumen" class="btn btn-primary">
                    <i class="fa fa-plus"></i> Agendar en este día
                </button>
            </div>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
    var ROL_USUARIO           = "<?= $rol_sesion ?>";
    var ID_CONSULTORIO_SESION = "<?= $id_consultorio_sesion ?>";
</script>
<script src="<?= BASE_URL ?>Vistas/js/calendario.js"></script>
<?php global $scriptDinamico; $scriptDinamico .= ob_get_clean(); ?>