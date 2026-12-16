<?php
// Seguridad por Rol
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

$consultoriosControlador = new ConsultoriosC();

if (isset($_POST["crear_consultorio"])) { 
    $consultoriosControlador->CrearConsultorioC(); 
}
if (isset($_POST["editar_consultorio"])) { 
    $consultoriosControlador->ActualizarConsultorioC(); 
}

$consultorios = $consultoriosControlador->VerParaAdminC();
?>

<section class="content-header">
    <h1>Gestor de Sedes y Consultorios</h1>
    <ol class="breadcrumb">
        <li><a href="<?= BASE_URL ?>inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Sedes</li>
    </ol>
</section>

<section class="content">

    <?php if (isset($_SESSION['mensaje_consultorios'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_consultorios']) ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-info"></i> Notificacion</h4>
            <?= htmlspecialchars($_SESSION['mensaje_consultorios']) ?>
        </div>
        <?php unset($_SESSION['mensaje_consultorios'], $_SESSION['tipo_mensaje_consultorios']); ?>
    <?php endif; ?>
    
    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <?php if ($_SESSION['rol'] === 'Administrador'): ?>
                <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modal-nuevo-consultorio">
                    <i class="fa fa-plus"></i> Nueva Sede
                </button>
            <?php endif; ?>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table id="tabla-consultorios" class="table table-bordered table-hover table-striped dt-responsive" width="100%">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th style="width: 10px;">#</th>
                            <th>Nombre Sede</th>
                            <th>Dirección</th>
                            <th>Teléfono</th>
                            <th>Estado Actual</th>
                            <?php if ($_SESSION['rol'] === 'Administrador'): ?>
                                <th>Acciones</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($consultorios as $i => $cons): ?>
                            <?php $estado = ConsultoriosHelper::obtenerEstadoVisual($cons); ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($cons['nombre_consultorio']) ?></td>
                                <td><?= htmlspecialchars($cons['direccion'] ?? 'No especificada') ?></td>
                                <td><?= htmlspecialchars($cons['telefono'] ?? 'No especificado') ?></td>
                                <td>
                                    <span class="label <?= $estado['clase'] ?> <?= $estado['es_manual'] ? 'estado-manual' : '' ?>" style="font-size: 13px;">
                                        <?= $estado['texto'] ?>
                                    </span>
                                </td>
                                
                                <?php if ($_SESSION['rol'] === 'Administrador'): ?>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-info btn-sm btn-editar" data-id="<?= $cons['id'] ?>" data-toggle="modal" data-target="#modal-editar-consultorio" title="Editar Sede">
                                                <i class="fa fa-pencil"></i> Editar
                                            </button>
                                            <button class="btn btn-success btn-sm btn-asignar-tratamientos" data-id="<?= $cons['id'] ?>" data-nombre="<?= htmlspecialchars($cons['nombre_consultorio']) ?>" title="Tratamientos">
                                                <i class="fa fa-tags"></i>
                                            </button>
                                            <button class="btn btn-warning btn-sm btn-cambiar-estado" 
        data-id="<?= $cons['id'] ?>" 
        data-nombre="<?= htmlspecialchars($cons['nombre_consultorio']) ?>"
        data-estado-actual="<?= htmlspecialchars($cons['estado_manual'] ?? '') ?>"
        data-motivo-actual="<?= htmlspecialchars($cons['motivo_manual'] ?? '') ?>"
        title="Forzar Estado">
    <i class="fa fa-exchange"></i>
</button>
                                            <button class="btn btn-danger btn-sm btn-eliminar" data-id="<?= $cons['id'] ?>" data-nombre="<?= htmlspecialchars($cons['nombre_consultorio']) ?>" title="Eliminar Sede">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                <?php endif; ?>
                                
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php if ($_SESSION['rol'] === 'Administrador'): ?>
    <div class="modal fade" id="modal-nuevo-consultorio">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action=""><?= csrf() ?>
                    <div class="modal-header bg-primary text-white">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Nueva Sede</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group"><label>Nombre de la Sede</label><input type="text" name="nombre" class="form-control input-lg" required placeholder="Ej: Sede Centro"></div>
                        <div class="form-group"><label>Dirección</label><input type="text" name="direccion" class="form-control" placeholder="Ej: Av. Principal 123"></div>
                        <div class="form-group"><label>Teléfono</label><input type="text" name="telefono" class="form-control" placeholder="Ej: 11-1234-5678"></div>
                        <div class="form-group"><label>Email de Contacto</label><input type="email" name="email" class="form-control" placeholder="Ej: centro@clinica.com"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-flat" name="crear_consultorio">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-estado-consultorio">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="form-cambiar-estado">
                    <div class="modal-header bg-warning text-white">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Cambiar Estado Manual</h4>
                    </div>
                    <div class="modal-body">
                        <p>Establecer un estado manual para la sede: <strong id="nombre-consultorio-modal"></strong>.</p>
                        <input type="hidden" name="id_consultorio" id="estado-id-consultorio">
                       <div class="form-group">
    <label>Nuevo Estado</label>
    <select name="estado" class="form-control input-lg" required>
        <option value="">Quitar Estado Manual (Volver a Horario Normal)</option>
        <option value="Disponible">Disponible (Forzar Apertura)</option>
        <option value="Ocupado">Ocupado / Lleno</option>
        <option value="Mantenimiento">Mantenimiento (Cerrado)</option>
        <option value="Inactivo">Inactivo (Sede deshabilitada)</option>
    </select>
</div>
                        <div class="form-group"><label>Motivo (opcional)</label><textarea name="motivo" class="form-control" rows="3" placeholder="Ej: Reparación eléctrica programada..."></textarea></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning btn-flat">Guardar Cambio</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-asignar-tratamientos-consultorio">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Asignar Tratamientos a: <strong id="nombre-consultorio-tratamientos"></strong></h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="id-consultorio-tratamientos">
                    <p class="text-muted">Seleccione todos los tratamientos que se ofrecen en esta sede para que los pacientes puedan agendar.</p>
                    <div class="form-group" id="contenedor-checkboxes-tratamientos" style="max-height: 400px; overflow-y: auto; border: 1px solid var(--borde); padding: 15px;">
                        <p class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando lista de tratamientos...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success btn-flat" id="btn-guardar-asignacion-consultorio"><i class="fa fa-save"></i> Guardar Asignación</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="modal fade" id="modal-editar-consultorio">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action=""><?= csrf() ?>
                <div class="modal-header bg-info text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Editar Sede y Horarios</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_consultorio_editar" id="id_consultorio_editar">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nombre de la Sede</label>
                                <input type="text" name="nombre_editar" id="nombre_consultorio_editar" class="form-control" required <?= ($_SESSION['rol'] !== 'Administrador') ? 'readonly' : '' ?>>
                            </div>
                            <div class="form-group"><label>Teléfono</label><input type="text" name="telefono_editar" id="telefono_consultorio_editar" class="form-control"></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Dirección</label><input type="text" name="direccion_editar" id="direccion_consultorio_editar" class="form-control"></div>
                            <div class="form-group"><label>Email de Contacto</label><input type="email" name="email_editar" id="email_consultorio_editar" class="form-control"></div>
                        </div>
                    </div>
                    
                    <hr>
                    <h4 class="box-title" style="margin-bottom: 15px;"><i class="fa fa-clock-o"></i> Gestionar Horarios de Apertura</h4>
                    <table class="table table-bordered table-striped">
                        <thead class="bg-gray">
                            <tr><th>Día de la Semana</th><th style="width: 80px; text-align: center;">Abierto</th><th>Hora Apertura</th><th>Hora Cierre</th></tr>
                        </thead>
                        <tbody id="tabla-horarios-editar">
                            <?php $dias = ['1'=>'Lunes','2'=>'Martes','3'=>'Miércoles','4'=>'Jueves','5'=>'Viernes','6'=>'Sábado','7'=>'Domingo']; ?>
                            <?php foreach($dias as $num => $nombre): ?>
                                <tr>
                                    <td style="vertical-align: middle;"><strong><?= $nombre ?></strong></td>
                                    <td style="text-align: center; vertical-align: middle;">
                                        <input type="checkbox" name="horario[<?= $num ?>][activo]" style="transform: scale(1.5);">
                                    </td>
                                    <td><input type="time" name="horario[<?= $num ?>][apertura]" class="form-control" disabled></td>
                                    <td><input type="time" name="horario[<?= $num ?>][cierre]" class="form-control" disabled></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info btn-flat" name="editar_consultorio">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.estado-Abierto, .estado-disponible { background-color: #00a65a !important; color: white !important;}
.estado-Cerrado, .estado-ocupado { background-color: #f39c12 !important; color: white !important;}
.estado-mantenimiento { background-color: #605ca8 !important; color: white !important;}
.estado-Disponible-Sin-Doctores { background-color: #00c0ef !important; color: white !important; } 
.estado-manual::after { content: " (Manual)"; font-weight: bold; font-size: 0.8em; }
.estado-inactivo { background-color: #7f8c8d !important; color: white !important;}
</style>