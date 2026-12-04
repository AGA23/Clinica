<?php
// ── 1. INSTANCIAS Y PROCESAMIENTO POST ───────────────────────────────
$citasControlador    = new CitasC();
$bloqueosControlador = new BloqueosC();

if (isset($_POST['crear_cita_secretario']))  $citasControlador->CrearCitaSecretarioC($_POST);
if (isset($_POST['editar_cita_secretario'])) $citasControlador->ActualizarCitaC($_POST);
if (isset($_POST['guardar_bloqueo_doctor'])) $bloqueosControlador->CrearBloqueoMaestroC(); 

// ── 2. CARGA DEL VIEWMODEL (ARQUITECTURA LIMPIA) ─────────────────────
$datosVista = $citasControlador->PrepararVistaCalendarioC();

$rol_sesion                  = $datosVista['rol_sesion'];
$id_consultorio_sesion       = $datosVista['id_consultorio_sesion'];
$id_usuario_sesion           = $datosVista['id_usuario_sesion'];
$lista_completa_consultorios = $datosVista['lista_completa_consultorios'];
$pacientes_agenda            = $datosVista['pacientes_agenda'];
$tratamientos_disponibles    = $datosVista['tratamientos_disponibles'];
$presentaciones_agrupadas    = $datosVista['presentaciones_agrupadas'];
$plantillas_certificados     = $datosVista['plantillas_certificados'];
$plantillas_recetas          = $datosVista['plantillas_recetas'];
$plantillas_ordenes          = $datosVista['plantillas_ordenes'];
?>

<style>
.fc .fc-timegrid-axis-cushion, .fc .fc-timegrid-slot-label-cushion {
    font-size: 13px !important;
    font-weight: bold !important;
    padding: 5px !important;
}

.fc-event { 
    border: none !important; 
    border-left: 4px solid rgba(0,0,0,0.3) !important; 
    border-radius: 4px !important; 
    box-shadow: 0 2px 4px rgba(0,0,0,0.15); 
    cursor: pointer; 
}

.fc-timegrid-event .fc-event-main {
    white-space: normal !important; 
    overflow: hidden !important; 
    padding: 0 !important; 
}

.fc-daygrid-event { 
    white-space: nowrap !important; 
    margin: 2px 4px !important; 
    padding: 4px 6px !important; 
}
.fc-daygrid-event .fc-event-main {
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    color: #fff !important;
    font-size: 12px !important;
}
.fc-daygrid-day-frame {
    min-height: 110px !important; 
}

.fc-non-business { background-color: rgba(44, 62, 80, 0.08) !important; }
.fc-now-indicator-line { border-top: 2px solid #e74c3c !important; }
#tabla-resumen-dia th { background-color: #f4f6f9; }
.legend-label { display: inline-block; margin-right: 8px; margin-bottom: 4px; padding: 4px 8px; border-radius: 3px; font-size: 12px; font-weight: bold; color: #fff; box-shadow: 0 1px 2px rgba(0,0,0,0.2); }
</style>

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
                                <option value="<?= htmlspecialchars($con['id']) ?>"><?= htmlspecialchars($con['nombre']) ?></option>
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
                            <option value="">-- Todos Activos --</option>
                            <option value="Pendiente">Pendiente</option>
                            <option value="En Espera">En Espera (Sala)</option>
                            <option value="En Curso">En Curso (Atendiendo)</option>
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

    <div class="box box-solid">
        <div class="box-header with-border" style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px;">
            
            <div>
                <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modal-nueva-cita">
                    <i class="fa fa-plus"></i> Agendar Nueva Cita
                </button>
                <?php if ($rol_sesion === 'Doctor' || $rol_sesion === 'Administrador'): ?>
                    <button class="btn btn-default btn-flat" data-toggle="modal" data-target="#modal-bloqueo-doctor">
                        <i class="fa fa-lock"></i> Bloquear Horario
                    </button>
                <?php endif; ?>
            </div>

            <div class="btn-group" style="margin-left: auto;">
                <button type="button" class="btn btn-default btn-flat" id="btn-cal-prev" title="Anterior"><i class="fa fa-chevron-left"></i></button>
                <button type="button" class="btn btn-default btn-flat" id="btn-cal-hoy">Hoy</button>
                <button type="button" class="btn btn-default btn-flat" id="btn-cal-next" title="Siguiente"><i class="fa fa-chevron-right"></i></button>
            </div>

            <h3 id="titulo-calendario" style="margin: 0 15px; font-weight: bold; color: #333; text-transform: capitalize;"></h3>

            <div class="btn-group" id="botones-vista-calendario">
                <button type="button" class="btn btn-default btn-flat active" data-vista="dayGridMonth">Mes</button>
                <button type="button" class="btn btn-default btn-flat" data-vista="timeGridWeek">Semana</button>
                <button type="button" class="btn btn-default btn-flat" data-vista="timeGridDay">Día</button>
            </div>
            
        </div>
        
        <div class="box-body border-bottom" style="padding: 10px; background-color: #f9fafc;">
            <span class="legend-label" style="background-color:#647687;">Pendiente</span>
            <span class="legend-label" style="background-color:#d68910;">En Sala</span>
            <span class="legend-label" style="background-color:#c0392b;">Esperando</span>
            <span class="legend-label" style="background-color:#2980b9;">Atendiendo</span>
            <span class="legend-label" style="background-color:#2c3e50;"><i class="fa fa-lock"></i> Bloqueo</span>
        </div>

        <div class="box-body no-padding">
            <div id="calendario-maestro"></div>
        </div>
    </div>

</section>

<div class="modal fade" id="modal-detalle-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Gestión de Cita</h4>
            </div>
            <div class="modal-body">
                <div id="semaforo-cita" style="display:none;"></div>
                
                <dl class="dl-horizontal" style="font-size:16px;">
                    <dt>Paciente:</dt>  <dd id="detalle-paciente"></dd>
                    <dt>Doctor:</dt>    <dd id="detalle-doctor"></dd>
                    <dt>Sede:</dt>      <dd id="detalle-consultorio"></dd>
                    <dt>Inicio:</dt>    <dd id="detalle-inicio"></dd>
                    <dt>Motivo:</dt>    <dd id="detalle-motivo"></dd>
                    <dt>Estado:</dt>    <dd id="detalle-estado"></dd>
                    <dt>Alerta:</dt>
                    <dd id="detalle-retraso" class="text-danger" style="display:none;">
                        <i class="fa fa-warning"></i> Retraso Detectado
                    </dd>
                </dl>
            </div>
           <div class="modal-footer" style="background:#f4f4f4;">
                <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                
                <!-- SOLO SECRETARIOS Y ADMINS -->
                <?php if ($rol_sesion === 'Secretario' || $rol_sesion === 'Administrador'): ?>
                    <!-- ADAPTACIÓN: Botón para Imprimir la Hoja (Sin subidas aquí) -->
                    <a href="#" target="_blank" class="btn bg-purple btn-flat" id="btn-imprimir-hoja" style="display:none;">
                        <i class="fa fa-print"></i> Imprimir Hoja
                    </a>

                    <button type="button" class="btn btn-warning btn-flat btn-semaforo"
                        id="btn-estado-espera" data-estado="En Espera" style="display:none;">
                        <i class="fa fa-clock-o"></i> En Sala
                    </button>
                    
                    <button type="button" class="btn btn-default btn-flat btn-editar-cita" style="display:none;">
                        Reprogramar
                    </button>
                <?php endif; ?>

                <!-- SOLO DOCTORES Y ADMINS -->
                <?php if ($rol_sesion === 'Doctor' || $rol_sesion === 'Administrador'): ?>
                    <button type="button" class="btn btn-success btn-flat btn-semaforo"
                        id="btn-estado-curso" data-estado="En Curso" style="display:none;">
                        <i class="fa fa-stethoscope"></i> Iniciar Atención
                    </button>
                    
                    <button type="button" class="btn btn-primary btn-flat" id="btn-abrir-modal-finalizar" style="display:none;">
                        <i class="fa fa-user-md"></i> Atender / Formulario Médico
                    </button>
                <?php endif; ?>

                <button type="button" class="btn btn-danger btn-flat btn-cancelar-cita" id="btn-abrir-modal-cancelar" style="display:none;">
                    Cancelar Cita
                </button>
            </div>
        </div>
    </div>
</div>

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

                    <!-- ─── SEDE ─── -->
                    <div class="form-group">
                        <label>Sede:</label>
                        <?php if ($rol_sesion === 'Administrador'): ?>
                            <select name="id_consultorio" class="form-control select-consultorio" required>
                                <option value="">Seleccione sede...</option>
                                <?php foreach ($lista_completa_consultorios as $con): ?>
                                    <option value="<?= htmlspecialchars($con['id']) ?>"><?= htmlspecialchars($con['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>

                        <?php elseif ($rol_sesion === 'Doctor'): ?>
                            <select name="id_consultorio" class="form-control select-consultorio" required>
                                <option value="">Cargando sedes...</option>
                            </select>

                        <?php else: ?>
                            <input type="hidden" name="id_consultorio" 
                                   value="<?= htmlspecialchars($id_consultorio_sesion) ?>" 
                                   class="select-consultorio">
                            <input type="text" class="form-control" value="Sede Asignada" disabled>
                        <?php endif; ?>
                    </div>

                    <!-- ─── DOCTOR ─── -->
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
                            <input type="hidden" name="id_doctor" 
                                   value="<?= (int)($datosVista['id_doctor_perfil'] ?? 0) ?>" 
                                   class="doctor-oculto">
                            <input type="text" class="form-control" 
                                   value="Dr/a. <?= htmlspecialchars(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? '')) ?>" 
                                   disabled>
                        <?php endif; ?>
                    </div>

                    <!-- ─── TRATAMIENTO ─── -->
                    <div class="form-group">
                        <label>Tratamiento:</label>
                        <?php if ($rol_sesion === 'Doctor'): ?>
                            <select name="id_tratamiento" class="form-control select2" required style="width: 100%;">
                                <option value="">Seleccione tratamiento...</option>
                                <?php foreach ($tratamientos_disponibles as $trat): ?>
                                    <option value="<?= htmlspecialchars($trat['id']) ?>"><?= htmlspecialchars($trat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <select name="id_tratamiento" class="form-control select-tratamiento" required disabled>
                                <option>Seleccione Doctor primero</option>
                            </select>
                        <?php endif; ?>
                    </div>

                    <!-- ─── PACIENTE ─── -->
                    <div class="form-group">
                        <label>Paciente:</label>
                        <select name="id_paciente" class="form-control select2 select-paciente" style="width:100%;" required>
                            <option value="">-- Buscar Paciente --</option>
                            <?php foreach ($pacientes_agenda as $pac): ?>
                                <option value="<?= htmlspecialchars($pac['id']) ?>">
                                    <?= htmlspecialchars($pac['apellido'] . ' ' . $pac['nombre']) ?>
                                    - DNI: <?= htmlspecialchars($pac['numero_documento'] ?? 'N/A') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- ─── COBERTURA ─── -->
                    <div class="form-group">
                        <label>Cobertura:</label>
                        <select class="form-control select-tipo-pago select-cobertura" required disabled></select>
                        <input type="hidden" name="id_cobertura_aplicada" class="input-cobertura-aplicada">
                    </div>

                    <!-- ─── FECHA + HORA ─── -->
                    <div class="row">
                        <div class="col-md-6">
                            <label>Fecha:</label>
                            <input type="date" name="fecha" class="form-control input-fecha" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label>Hora Inicio: <small id="info-horario-doctor-editar" class="text-primary pull-right"></small></label>
                            <input type="time" name="hora_inicio" class="form-control select-hora-inicio" required>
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
                        <select name="id_consultorio" id="consultorio_display_editar" class="form-control select-consultorio" required>
                            <?php foreach ($lista_completa_consultorios as $con): ?>
                                <option value="<?= htmlspecialchars($con['id']) ?>"><?= htmlspecialchars($con['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="id_consultorio" id="consultorio_display_editar" value="<?= htmlspecialchars($id_consultorio_sesion) ?>" class="select-consultorio">
                    <?php endif; ?>
                    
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
                        <select name="id_paciente_editar" id="id_paciente_editar" class="form-control select2 select-paciente" style="width:100%;" required>
                            <?php foreach ($pacientes_agenda as $pac): ?>
                                <option value="<?= htmlspecialchars($pac['id']) ?>"><?= htmlspecialchars($pac['apellido'] . ' ' . $pac['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cobertura:</label>
                        <select class="form-control select-tipo-pago select-cobertura" required></select>
                        <!-- ADAPTACIÓN: Nombre correcto para el controlador -->
                        <input type="hidden" name="id_cobertura_aplicada_editar" id="id_cobertura_aplicada_editar" class="input-cobertura-aplicada">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <label>Fecha:</label>
                            <input type="date" name="fecha_editar" id="fecha_editar" class="form-control input-fecha" required>
                        </div>
                        <div class="col-md-6">
                            <label>Hora Inicio:</label>
                           <input type="time" name="hora_inicio_editar" id="hora_inicio_editar" class="form-control select-hora-inicio" required>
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

<div class="modal fade" id="modal-bloqueo-doctor">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header" style="background:#2c3e50; color:white;">
                    <h4 class="modal-title"><i class="fa fa-lock"></i> Bloquear Agenda</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_doctor" value="<?= ($rol_sesion === 'Doctor') ? htmlspecialchars($id_usuario_sesion) : '' ?>" id="id_doctor_bloqueo">
                    <input type="hidden" name="id_consultorio" value="<?= htmlspecialchars($id_consultorio_sesion) ?>">
                    <div class="row">
                        <div class="col-md-6">
                            <label>Inicio:</label>
                            <input type="datetime-local" name="inicio_bloqueo" id="inicio_bloqueo_input" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label>Fin:</label>
                            <input type="datetime-local" name="fin_bloqueo" id="fin_bloqueo_input" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top:10px;">
                        <label>Motivo:</label>
                        <input type="text" name="motivo_bloqueo" class="form-control" placeholder="Ej: Congreso, Emergencia..." required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                    <button type="submit" name="guardar_bloqueo_doctor" class="btn btn-flat" style="background:#2c3e50; color:white;">Confirmar Bloqueo</button>
                </div>
            </form>
        </div>
    </div>
</div>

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

<div class="modal fade" id="modal-cancelar-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-cancelar-cita">
                <div class="modal-header bg-danger text-white">
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-ban"></i> Cancelar Cita</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_cita" id="id_cita_cancelar">
                    <p>¿Está seguro que desea cancelar esta cita? Esta acción no se puede deshacer.</p>
                    <div class="form-group">
                        <label>Motivo de cancelación (Obligatorio):</label>
                        <textarea name="motivo" id="motivo_cancelacion" class="form-control" rows="3" required placeholder="Ej: El paciente llamó para cancelar..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i> Confirmar Cancelación</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($rol_sesion === 'Doctor'): ?>
<div class="modal fade" id="modal-finalizar-cita" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="form-finalizar-cita">
            <div class="modal-content">
                <div class="modal-header bg-green text-white">
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-user-md"></i> Finalizar Atención Médica</h4>
                </div>

                <div class="modal-body" style="max-height: 75vh; overflow-y: auto; background-color: #f9fafc;">
                    
                    <input type="hidden" name="id_cita_finalizar" id="id_cita_finalizar">

                    <div class="box box-solid box-default">
                        <div class="box-header with-border">
                            <h4 class="box-title text-green"><i class="fa fa-credit-card"></i> 1. Facturación / Cobertura</h4>
                        </div>
                        <div class="box-body">
                            <label>Cobertura Aplicada a esta Cita:</label>
                            <!-- ADAPTACIÓN: Mismo nombre que espera el controlador -->
                            <select name="id_cobertura_aplicada_finalizar" class="form-control select-cobertura select2" style="width:100%" required>
                            </select>
                        </div>
                    </div>

                    <div class="box box-solid box-default">
                        <div class="box-header with-border">
                            <h4 class="box-title text-green"><i class="fa fa-heartbeat"></i> 2. Historia Clínica</h4>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>Peso (kg):</label>
                                    <input type="number" step="0.1" name="peso" class="form-control" placeholder="Ej: 75.5">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Presión Arterial:</label>
                                    <input type="text" name="presion_arterial" class="form-control" placeholder="Ej: 120/80">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Tratamientos Realizados:</label>
                                <select class="form-control select2" name="tratamientos[]" multiple style="width: 100%;">
                                    <?php foreach ($tratamientos_disponibles as $trat): ?>
                                        <option value="<?= htmlspecialchars($trat['id']) ?>"><?= htmlspecialchars($trat['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Diagnóstico / Observaciones Clínicas:</label>
                                <textarea class="form-control" name="observaciones" rows="3" required placeholder="Evolución..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="box box-solid box-default">
                        <div class="box-header with-border">
                            <h4 class="box-title text-green"><i class="fa fa-medkit"></i> 3. Receta Médica</h4>
                        </div>
                        <div class="box-body">
                            
                            <div class="row" style="margin-bottom: 15px;">
                                <div class="col-md-6">
                                    <label>Medicamento en Inventario:</label>
                                    <div class="input-group">
                                        <select class="form-control select2" id="select-medicamento-inventario" style="width: 100%;">
                                            <option value="">Buscar en inventario...</option>
                                            <?php foreach ($presentaciones_agrupadas as $farmaco => $presentaciones): ?>
                                                <optgroup label="<?= htmlspecialchars($farmaco) ?>">
                                                    <?php foreach ($presentaciones as $pres): ?>
                                                        <option value="<?= htmlspecialchars($pres['id']) ?>" data-nombre="<?= htmlspecialchars($farmaco . ' - ' . $pres['presentacion']) ?>">
                                                            <?= htmlspecialchars($pres['presentacion']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="input-group-btn">
                                            <button type="button" class="btn btn-success btn-flat" id="btn-anadir-de-inventario"><i class="fa fa-plus"></i></button>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label>Medicamento Manual / Libre:</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="input-medicamento-manual" placeholder="Ej: Paracetamol 500mg">
                                        <span class="input-group-btn">
                                            <button type="button" class="btn btn-primary btn-flat" id="btn-anadir-manual"><i class="fa fa-pencil"></i> Añadir</button>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="bg-gray">
                                        <tr>
                                            <th>Medicamento</th>
                                            <th width="15%">Dosis</th>
                                            <th width="20%">Frecuencia</th>
                                            <th width="25%">Instrucciones</th>
                                            <th width="5%"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-receta-actual"></tbody>
                                </table>
                            </div>
                            <input type="hidden" name="receta_json" id="receta_json_hidden">
                            <div class="form-group">
                                <label>Indicaciones Generales:</label>
                                <textarea class="form-control" name="indicaciones_receta" rows="2" placeholder="Reposo, dieta, etc..."></textarea>
                            </div>
                        </div>
                    </div>

                   <div class="box box-solid box-default">
                        <div class="box-header with-border">
                            <h4 class="box-title text-green"><i class="fa fa-file-pdf-o"></i> 4. Generación de Documentos</h4>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-md-4"><label><input type="checkbox" id="generar_certificado_check"> Emitir Certificado Médico</label></div>
                                <div class="col-md-4"><label><input type="checkbox" id="generar_receta_check"> Emitir Receta Médica</label></div>
                                <div class="col-md-4"><label><input type="checkbox" id="generar_orden_check"> Emitir Orden Médica</label></div>
                            </div>

                            <div id="contenedor_certificado" style="display:none; margin-top:15px; border-top:1px solid #eee; padding-top:10px;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Plantilla Certificado:</label>
                                            <select class="form-control select2" id="select_plantilla_certificado" style="width:100%">
                                                <option value="">-- Manual --</option>
                                                <?php foreach($plantillas_certificados as $p): ?>
                                                    <option value="<?= htmlspecialchars($p['id']) ?>"><?= htmlspecialchars($p['titulo']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Desde:</label>
                                            <input type="date" class="form-control" id="input_inicio_reposo" value="<?= date('Y-m-d') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Hasta:</label>
                                            <input type="date" class="form-control" id="input_fin_reposo" value="<?= date('Y-m-d') ?>">
                                        </div>
                                    </div>
                                </div>
                                <textarea class="form-control" name="certificado_texto_final" id="certificado_texto_final" rows="4"></textarea>
                            </div>

                            <div id="contenedor_receta_pdf" style="display:none; margin-top:15px; border-top:1px solid #eee; padding-top:10px;">
                                <div class="form-group">
                                    <label>Plantilla Receta:</label>
                                    <select class="form-control select2" id="select_plantilla_receta" style="width:100%">
                                        <option value="">-- Manual --</option>
                                        <?php foreach($plantillas_recetas as $p): ?>
                                            <option value="<?= htmlspecialchars($p['id']) ?>"><?= htmlspecialchars($p['titulo']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <textarea class="form-control" name="receta_texto_final" id="receta_texto_final" rows="4"></textarea>
                            </div>

                           
                            <div id="contenedor_orden" style="display:none; margin-top:15px; border-top:1px solid #eee; padding-top:10px;">
                                <div class="form-group">
                                    <label>Plantilla Orden Médica:</label>
                                    <select class="form-control select2" id="select_plantilla_orden" style="width:100%">
                                        <option value="">-- Manual --</option>
                                        <?php foreach($plantillas_ordenes as $p): ?>
                                            <option value="<?= htmlspecialchars($p['id']) ?>"><?= htmlspecialchars($p['titulo']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Detalle de la Orden Médica (Laboratorios, Imágenes, Estudios, etc.):</label>
                                    <textarea class="form-control" name="orden_texto_final" id="orden_texto_final" rows="4" placeholder="Ej: Solicito Hemograma completo, Radiografía de Tórax..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="modal-footer" style="background:#f4f4f4;">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-flat"><i class="fa fa-save"></i> Finalizar y Guardar</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php ob_start(); ?>

<script>
    // Variables escapadas para seguridad de XSS. Se mantiene la estructura actual
    // para no romper calendario.js hasta que pasemos a refactorizarlo con atributos data.
    var ROL_USUARIO           = "<?= htmlspecialchars($rol_sesion) ?>";
    var ID_CONSULTORIO_SESION = "<?= htmlspecialchars($id_consultorio_sesion) ?>";
    var ID_DOCTOR_PERFIL      = "<?= (int)($datosVista['id_doctor_perfil'] ?? 0) ?>";
</script>
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js'></script>
<script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.11/locales/es.global.min.js'></script>

<script src="<?= BASE_URL ?>Vistas/js/calendario.js"></script>
<?php global $scriptDinamico; $scriptDinamico .= ob_get_clean(); ?>