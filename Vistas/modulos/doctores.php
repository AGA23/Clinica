<?php
$doctoresControlador = new DoctoresC();
$consultoriosControlador = new ConsultoriosC();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST["crear_doctor"])) {
        $doctoresControlador->CrearDoctorC(); 
    } elseif (isset($_POST["editar_doctor"])) {
        $doctoresControlador->ActualizarDoctorC();
    }
}

$doctores = $doctoresControlador->ListarDoctoresC(); 
$lista_consultorios = $consultoriosControlador->ObtenerListaConsultoriosC();
?>

<header class="encabezado">
    <div><h1>Profesionales</h1><p>Perfiles, horarios y tratamientos por consultorio.</p></div>
    <button class="boton" type="button" data-bs-toggle="modal" data-bs-target="#modal-nuevo-doctor"><?= icono('user-round-plus') ?> Nuevo profesional</button>
</header>

<section class="content">
    <div id="alertas-doctores">
        <?php if (isset($_SESSION['mensaje_doctores'])): ?>
            <div class="alert alert-<?= $_SESSION['tipo_mensaje_doctores'] ?> alert-dismissible">
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                <?= h($_SESSION['mensaje_doctores']) ?>
            </div>
            <?php unset($_SESSION['mensaje_doctores'], $_SESSION['tipo_mensaje_doctores']); ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-body">
            <table id="tabla-doctores" class="table table-bordered table-striped dt-responsive" width="100%">
                <thead>
                    <tr>
                        <th style="width: 10px">#</th>
                        <th>Apellido</th>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Consultorios</th>
                        <th>Estado</th> <!-- NUEVA COLUMNA -->
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctores as $key => $value): ?>
                    <tr>
                        <td><?= ($key + 1) ?></td>
                        <td><?= htmlspecialchars($value["apellido"]) ?></td>
                        <td><?= htmlspecialchars($value["nombre"]) ?></td>
                        <td><?= htmlspecialchars($value["usuario"]) ?></td>
                        <td>
                            <!-- Muestra múltiples sedes separadas por '-' -->
                            <span class="badge label-primary" style="font-size: 12px; padding: 5px 10px; display: inline-block; white-space: normal;">
                                <?= htmlspecialchars($value["nombre_consultorio"] ?? 'Sin asignar') ?>
                            </span>
                        </td>
                        <td>
                            <!-- LÓGICA VISUAL PARA EL ESTADO DEL USUARIO -->
                            <?php 
                                $badge = 'success';
                                if($value['estado'] == 'Inactivo') $badge = 'warning';
                                if($value['estado'] == 'Bloqueado') $badge = 'danger';
                            ?>
                            <span class="badge label-<?= $badge ?>" style="font-size: 12px;">
                                <?= htmlspecialchars($value["estado"]) ?>
                            </span>
                        </td>
                        <td>
                             <div class="btn-group">
                                <button class="btn btn-info btn-sm btn-editar-doctor" data-id="<?= $value["id"] ?>" title="Editar Perfil">
                                    <?= icono('pencil') ?>
                                </button>

                                <button class="btn btn-warning btn-sm btn-gestionar-horarios"
                                        data-id="<?= $value["id"] ?>" 
                                        data-nombre="<?= htmlspecialchars($value['nombre'].' '.$value['apellido']) ?>" title="Gestionar Horarios">
                                    <?= icono('clock-3') ?>
                                </button>

                                <button class="btn btn-success btn-sm btn-asignar-tratamientos"
                                        data-id="<?= $value["id"] ?>" 
                                        data-nombre="<?= htmlspecialchars($value['nombre'].' '.$value['apellido']) ?>" title="Asignar Tratamientos">
                                    <?= icono('briefcase-medical') ?>
                                </button>

                                <?php if (in_array($value['estado'],['Activo','Bloqueado'],true)): ?>
                                <button class="btn btn-outline-secondary btn-sm btn-acceso-doctor"
                                        data-id="<?= $value['id'] ?>" data-abiertas="<?= (int)$value['abiertas'] ?>"
                                        data-nombre="<?= h($value['nombre'].' '.$value['apellido']) ?>"
                                        data-accion="<?= $value['estado']==='Activo'?'suspenderAcceso':'reactivarAcceso' ?>">
                                    <?= $value['estado']==='Activo'?'Suspender acceso':'Reactivar acceso' ?>
                                </button>
                                <?php endif ?>
                                <button class="btn btn-danger btn-sm btn-eliminar-doctor" data-abiertas="<?= (int)$value['abiertas'] ?>"
                                        data-id="<?= $value["id"] ?>" 
                                        data-nombre="<?= htmlspecialchars($value['nombre'].' '.$value['apellido']) ?>" title="Dar de baja">
                                    <?= icono('trash') ?>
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

<!-- ======================================================================= -->
<!-- MODAL: NUEVO DOCTOR -->
<!-- ======================================================================= -->
<div class="modal fade" tabindex="-1" aria-hidden="true" id="modal-nuevo-doctor">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post"><?= csrf() ?>
                <div class="modal-header bg-primary"><h4>Nuevo profesional</h4></div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Columna Izquierda: Datos Personales -->
                        <div class="col-md-6">
                            <div class="mb-3"><label>Nombre</label><input type="text" name="nombre" class="form-control" required></div>
                            <div class="mb-3"><label>Apellido</label><input type="text" name="apellido" class="form-control" required></div>
                            <div class="mb-3"><label>Sexo</label>
                                <select name="sexo" class="form-control" required>
                                    <option value="M">Masculino</option>
                                    <option value="F">Femenino</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            <div class="mb-3"><label>Matrícula Nacional</label><input type="text" name="matricula_nacional" class="form-control"></div>
                            <div class="mb-3"><label>Matrícula Provincial</label><input type="text" name="matricula_provincial" class="form-control"></div>
                        </div>
                        
                        <!-- Columna Derecha: Sistema y Consultorios -->
                        <div class="col-md-6">
                            <div class="mb-3"><label>Usuario de Acceso</label><input type="text" name="usuario" class="form-control" required></div>
                            <div class="mb-3"><label>Contraseña</label><input type="password" minlength="12" maxlength="72" autocomplete="new-password" name="clave" class="form-control" required></div>
                            <div class="mb-3"><label>Correo Electrónico</label><input type="email" name="email" class="form-control"></div>
                            
                            <div class="mb-3">
                                <label>Sedes Asignadas (Puede seleccionar varias)</label>
                                <select name="consultorios[]" class="form-control select2" data-placeholder="Elegí una o varias sedes" multiple style="width: 100%;" required>
                                    <?php foreach ($lista_consultorios as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary float-start" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" name="crear_doctor">Guardar Doctor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- MODAL: EDITAR DOCTOR -->
<!-- ======================================================================= -->
<div class="modal fade" tabindex="-1" aria-hidden="true" id="modal-editar-doctor">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post"><?= csrf() ?>
                <div class="modal-header bg-info"><h4>Editar Doctor</h4></div>
                <div class="modal-body">
                    <input type="hidden" name="id_doctor_editar" id="id_doctor_editar">
                    
                    <div class="row">
                        <!-- Columna Izquierda: Datos Personales -->
                        <div class="col-md-6">
                            <div class="mb-3"><label>Nombre</label><input type="text" name="nombre_editar" id="nombre_editar" class="form-control" required></div>
                            <div class="mb-3"><label>Apellido</label><input type="text" name="apellido_editar" id="apellido_editar" class="form-control" required></div>
                            <div class="mb-3"><label>Sexo</label>
                                <select name="sexo_editar" id="sexo_editar" class="form-control" required>
                                    <option value="M">Masculino</option>
                                    <option value="F">Femenino</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            <div class="mb-3"><label>Matrícula Nacional</label><input type="text" name="matricula_nacional_editar" id="matricula_nacional_editar" class="form-control"></div>
                            <div class="mb-3"><label>Matrícula Provincial</label><input type="text" name="matricula_provincial_editar" id="matricula_provincial_editar" class="form-control"></div>
                        </div>
                        
                        <!-- Columna Derecha: Sistema y Consultorios -->
                        <div class="col-md-6">
                            <div class="mb-3"><label>Usuario de Acceso</label><input type="text" name="usuario_editar" id="usuario_editar" class="form-control" required></div>
                            <div class="mb-3"><label>Nueva Contraseña <small>(Dejar vacío para no cambiar)</small></label><input type="password" minlength="12" maxlength="72" autocomplete="new-password" name="clave_editar" id="clave_editar" class="form-control"></div>
                            <div class="mb-3"><label>Correo Electrónico</label><input type="email" name="email_editar" id="email_editar" class="form-control"></div>
                            
                            <div class="mb-3">
                                <label>Sedes Asignadas</label>
                                <select name="consultorios_editar[]" id="consultorios_editar" class="form-control select2" data-placeholder="Elegí una o varias sedes" multiple style="width: 100%;" required>
                                    <?php foreach ($lista_consultorios as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary float-start" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info" name="editar_doctor">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- OTROS MODALES (Horarios y Tratamientos) -->
<!-- ======================================================================= -->
<div class="modal fade" tabindex="-1" aria-hidden="true" id="modal-gestionar-horarios"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header bg-warning"><h4>Horarios: <span id="nombre-doctor-horarios"></span></h4></div><div class="modal-body"><div id="info-limites-consultorio" class="alert alert-info" style="display:none">Límites: <span id="limit-apertura"></span> - <span id="limit-cierre"></span></div><input type="hidden" id="id-doctor-horarios"><input type="hidden" id="id-consultorio-limite"><table class="table table-bordered"><thead><tr><th>Día</th><th>Trabaja</th><th>Inicio</th><th>Fin</th></tr></thead><tbody id="tabla-horarios-doctor"></tbody></table></div><div class="modal-footer"><button type="button" class="btn btn-warning" id="btn-guardar-horarios-doctor">Guardar</button></div></div></div></div>

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modal-asignar-tratamientos"><div class="modal-dialog"><div class="modal-content"><div class="modal-header bg-success"><h4>Tratamientos: <span id="nombre-doctor-tratamientos"></span></h4><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><input type="hidden" id="id-doctor-tratamientos"><div id="contenedor-checkboxes-tratamientos" style="max-height:400px; overflow-y:auto;"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button><button type="button" class="btn btn-success" id="btn-guardar-asignacion-doctor" disabled>Guardar</button></div></div></div></div>
