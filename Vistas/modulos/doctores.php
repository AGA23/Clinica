<?php
$doctoresControlador = new DoctoresC();
$consultoriosControlador = new ConsultoriosC();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctoresControlador->CrearDoctorC(); 
    $doctoresControlador->ActualizarDoctorC();
}

$doctores = $doctoresControlador->ListarDoctoresC(); 
$lista_consultorios = $consultoriosControlador->ObtenerListaConsultoriosC();
?>

<section class="content-header">
    <h1>Gestor de Doctores <small>Panel de Administración</small></h1>
</section>

<section class="content">
    <div id="alertas-doctores">
        <?php if (isset($_SESSION['mensaje_doctores'])): ?>
            <div class="alert alert-<?= $_SESSION['tipo_mensaje_doctores'] ?> alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">×</button>
                <?= $_SESSION['mensaje_doctores'] ?>
            </div>
            <?php unset($_SESSION['mensaje_doctores'], $_SESSION['tipo_mensaje_doctores']); ?>
        <?php endif; ?>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border">
            <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modal-nuevo-doctor">
                <i class="fa fa-plus"></i> Registrar Nuevo Doctor
            </button>
        </div>
        <div class="box-body">
            <table id="tabla-doctores" class="table table-bordered table-striped dt-responsive" width="100%">
                <thead>
                    <tr>
                        <th style="width: 10px">#</th>
                        <th>Apellido</th>
                        <th>Nombre</th>
                        <th>Sede</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctores as $key => $value): ?>
                    <tr>
                        <td><?= ($key + 1) ?></td>
                        <td><?= htmlspecialchars($value["apellido"]) ?></td>
                        <td><?= htmlspecialchars($value["nombre"]) ?></td>
                        <td>
                            <span class="label label-success" style="font-size: 12px; padding: 5px 10px;">
                                <?= htmlspecialchars($value["nombre_consultorio"] ?? 'Sin asignar') ?>
                            </span>
                        </td>
                        <td>
                             <div class="btn-group">
                                <button class="btn btn-info btn-sm btn-flat btn-editar-doctor" data-id="<?= $value["id"] ?>">
                                    <i class="fa fa-pencil"></i>
                                </button>

                                <button class="btn btn-warning btn-sm btn-flat btn-gestionar-horarios" 
                                        data-id="<?= $value["id"] ?>" 
                                        data-consultorio="<?= $value["id_consultorio"] ?>"
                                        data-nombre="<?= htmlspecialchars($value['nombre'].' '.$value['apellido']) ?>">
                                    <i class="fa fa-clock-o"></i>
                                </button>

                                <button class="btn btn-success btn-sm btn-flat btn-asignar-tratamientos" 
                                        data-id="<?= $value["id"] ?>" 
                                        data-nombre="<?= htmlspecialchars($value['nombre'].' '.$value['apellido']) ?>">
                                    <i class="fa fa-tags"></i>
                                </button>

                                <button class="btn btn-danger btn-sm btn-flat btn-eliminar-doctor" 
                                        data-id="<?= $value["id"] ?>" 
                                        data-nombre="<?= htmlspecialchars($value['nombre'].' '.$value['apellido']) ?>">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<div class="modal fade" id="modal-nuevo-doctor"><div class="modal-dialog"><div class="modal-content"><form method="post"><div class="modal-header bg-primary"><h4>Nuevo Doctor</h4></div><div class="modal-body"><div class="form-group"><label>Nombre</label><input type="text" name="nombre" class="form-control" required></div><div class="form-group"><label>Apellido</label><input type="text" name="apellido" class="form-control" required></div><div class="form-group"><label>Usuario</label><input type="text" name="usuario" class="form-control" required></div><div class="form-group"><label>Clave</label><input type="password" name="clave" class="form-control" required></div><div class="form-group"><label>Sede</label><select name="id_consultorio" class="form-control" required><option value="">Seleccionar...</option><?php foreach ($lista_consultorios as $c): ?><option value="<?= $c['id'] ?>"><?= $c['nombre'] ?></option><?php endforeach; ?></select></div></div><div class="modal-footer"><button type="submit" class="btn btn-primary" name="crear_doctor">Guardar</button></div></form></div></div></div>

<div class="modal fade" id="modal-editar-doctor"><div class="modal-dialog"><div class="modal-content"><form method="post"><div class="modal-header bg-info"><h4>Editar Doctor</h4></div><div class="modal-body"><input type="hidden" name="id_doctor_editar" id="id_doctor_editar"><div class="form-group"><label>Nombre</label><input type="text" name="nombre_editar" id="nombre_editar" class="form-control"></div><div class="form-group"><label>Apellido</label><input type="text" name="apellido_editar" id="apellido_editar" class="form-control"></div><div class="form-group"><label>Sede</label><select name="id_consultorio_editar" id="id_consultorio_editar" class="form-control"><?php foreach ($lista_consultorios as $c): ?><option value="<?= $c['id'] ?>"><?= $c['nombre'] ?></option><?php endforeach; ?></select></div></div><div class="modal-footer"><button type="submit" class="btn btn-info" name="editar_doctor">Guardar</button></div></form></div></div></div>

<div class="modal fade" id="modal-gestionar-horarios"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header bg-warning"><h4>Horarios: <span id="nombre-doctor-horarios"></span></h4></div><div class="modal-body"><div id="info-limites-consultorio" class="alert alert-info" style="display:none">Límites: <span id="limit-apertura"></span> - <span id="limit-cierre"></span></div><input type="hidden" id="id-doctor-horarios"><input type="hidden" id="id-consultorio-limite"><table class="table table-bordered"><thead><tr><th>Día</th><th>Trabaja</th><th>Inicio</th><th>Fin</th></tr></thead><tbody id="tabla-horarios-doctor"></tbody></table></div><div class="modal-footer"><button type="button" class="btn btn-warning" id="btn-guardar-horarios-doctor">Guardar</button></div></div></div></div>

<div class="modal fade" id="modal-asignar-tratamientos"><div class="modal-dialog"><div class="modal-content"><div class="modal-header bg-success"><h4>Tratamientos: <span id="nombre-doctor-tratamientos"></span></h4></div><div class="modal-body"><input type="hidden" id="id-doctor-tratamientos"><div id="contenedor-checkboxes-tratamientos" style="max-height:400px; overflow-y:auto;"></div></div><div class="modal-footer"><button type="button" class="btn btn-success" id="btn-guardar-asignacion-doctor">Guardar</button></div></div></div></div>