<?php
// 1. SEGURIDAD
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Doctor", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

$pacientesControlador = new PacientesC();

// 2. PROCESAR FORMULARIOS
if (isset($_POST["crear_paciente"])) { 
    $pacientesControlador->CrearPacienteC(); 
}
if (isset($_POST["editar_paciente"])) { 
    $pacientesControlador->ActualizarPacienteC(); 
}

$pacientes = $pacientesControlador->ListarPacientesC();

$obrasSociales = [];
if (class_exists('ObrasSocialesC')) {
    $obrasSociales = (new ObrasSocialesC())->ObtenerTodasC();
}
?>

<section class="content-header">
    <h1>Gestor de Pacientes</h1>
</section>

<section class="content">
    <?php if (isset($_SESSION['mensaje_pacientes'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_pacientes'] ?? 'info') ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert">×</button>
            <?= htmlspecialchars($_SESSION['mensaje_pacientes']) ?>
        </div>
        <?php unset($_SESSION['mensaje_pacientes'], $_SESSION['tipo_mensaje_pacientes']); ?>
    <?php endif; ?>
    
    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modal-nuevo-paciente">
                <i class="fa fa-plus"></i> Nuevo Paciente
            </button>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table id="tabla-pacientes" class="table table-bordered table-hover table-striped dt-responsive" width="100%">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th style="width: 10px;">#</th>
                            <th>Apellido</th>
                            <th>Nombre</th>
                            <th>Documento</th>
                            <th>Obra Social</th> 
                            <th>Usuario</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pacientes as $key => $value): ?>
                        <tr>
                            <td><?= ($key + 1) ?></td>
                            <td><?= htmlspecialchars($value["apellido"]) ?></td>
                            <td><?= htmlspecialchars($value["nombre"]) ?></td>
                            <td><?= htmlspecialchars(($value["tipo_documento"] ?? '') . ' ' . ($value["numero_documento"] ?? 'N/A')) ?></td>
                            <td>
                                <?= !empty($value["nombre_obra_social"]) ? '<span class="label label-success">'.htmlspecialchars($value["nombre_obra_social"]).'</span>' : '<span class="text-muted">N/A</span>' ?>
                            </td> 
                            <td><?= htmlspecialchars($value["usuario"]) ?></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-info btn-sm btn-editar-paciente" data-id="<?= (int) $value["id"] ?>" data-toggle="modal" data-target="#modal-editar-paciente"><i class="fa fa-pencil"></i></button>
                                    <button class="btn btn-danger btn-sm btn-eliminar-paciente" data-id="<?= (int) $value["id"] ?>" data-nombre="<?= htmlspecialchars($value['nombre'].' '.$value['apellido']) ?>"><i class="fa fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="modal-nuevo-paciente">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <!-- CSRF TOKEN -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title">Registrar Nuevo Paciente</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Nombre:</label><input type="text" name="nombre" class="form-control" required></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Apellido:</label><input type="text" name="apellido" class="form-control" required></div></div>
                    </div>
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Tipo Documento:</label>
                                <select name="tipo_documento" class="form-control" required>
                                    <option value="DNI">DNI</option><option value="Pasaporte">Pasaporte</option><option value="Cédula">Cédula</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-7"><div class="form-group"><label>Número Documento:</label><input type="text" name="numero_documento" class="form-control" required></div></div>
                    </div>
                    <hr>
                    <div class="form-group">
                        <label>Obra Social:</label>
                        <select name="id_obra_social" class="form-control select-obra-social" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($obrasSociales as $os): ?>
                                <option value="<?= (int) $os['id'] ?>"><?= htmlspecialchars($os['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Plan:</label><select name="plan" class="form-control select-plan" disabled><option value="">Seleccione OS</option></select></div>
                        </div>
                        <div class="col-md-6"><div class="form-group"><label>Nro. Afiliado:</label><input type="text" name="numero_afiliado" class="form-control"></div></div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Usuario:</label><input type="text" name="usuario" id="usuario_crear" class="form-control" required></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Contraseña:</label><input type="password" name="clave" class="form-control" required></div></div>
                    </div>
                    <div class="form-group"><label>Correo Electrónico:</label><input type="email" name="correo" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" name="crear_paciente">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-editar-paciente">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <!-- CSRF TOKEN -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                
                <div class="modal-header bg-warning text-white">
                    <h4 class="modal-title">Editar Paciente</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="id_editar">
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Nombre:</label><input type="text" name="nombre" id="nombre_editar" class="form-control" required></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Apellido:</label><input type="text" name="apellido" id="apellido_editar" class="form-control" required></div></div>
                    </div>
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group"><label>Tipo Documento:</label><select name="tipo_documento" id="tipo_doc_editar" class="form-control" required><option value="DNI">DNI</option><option value="Pasaporte">Pasaporte</option></select></div>
                        </div>
                        <div class="col-md-7"><div class="form-group"><label>Número Documento:</label><input type="text" name="numero_documento" id="num_doc_editar" class="form-control" required></div></div>
                    </div>
                    <hr>
                    <div class="form-group">
                        <label>Obra Social:</label>
                        <select name="id_obra_social" id="os_editar" class="form-control select-obra-social" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($obrasSociales as $os): ?>
                                <option value="<?= (int) $os['id'] ?>"><?= htmlspecialchars($os['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Plan:</label><select name="plan" id="plan_editar" class="form-control select-plan"><option value="">Seleccionar Plan</option></select></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Nro. Afiliado:</label><input type="text" name="numero_afiliado" id="afiliado_editar" class="form-control"></div></div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Usuario:</label><input type="text" name="usuario" id="usuario_editar" class="form-control" required></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Contraseña (Opcional):</label><input type="password" name="clave" class="form-control"></div></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning" name="editar_paciente">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
$(document).ready(function() {
    $('#tabla-pacientes').DataTable({ "language": { "url": BASE_URL + "Vistas/plugins/datatables/Spanish.json" }});

    function cargarPlanes(idOS, $selectDestino, planPreseleccionado = null) {
        $selectDestino.html('<option value="">Cargando...</option>').prop('disabled', true);
        if(idOS > 0) {
            $.post(BASE_URL + 'Ajax/pacientesA.php', { action: 'obtenerPlanes', id_obra_social: idOS }, function(r) {
                if(typeof r === 'string') r = JSON.parse(r);
                $selectDestino.empty().prop('disabled', false);
                if(r.success && r.planes.length > 0) {
                    $selectDestino.append('<option value="">Seleccionar Plan</option>');
                    r.planes.forEach(p => $selectDestino.append(`<option value="${p.nombre_plan}">${p.nombre_plan}</option>`));
                    if(planPreseleccionado) $selectDestino.val(planPreseleccionado);
                } else {
                    $selectDestino.append('<option value="General">General</option>');
                }
            });
        }
    }

    $('.select-obra-social').on('change', function(){
        cargarPlanes($(this).val(), $(this).closest('.modal-body').find('.select-plan'));
    });

    $('#tabla-pacientes').on('click', '.btn-editar-paciente', function() {
        var id = $(this).data('id');
        $.post(BASE_URL + 'Ajax/pacientesA.php', { action: 'obtener', id_paciente: id }, function(res) {
            var d = (typeof res === 'string') ? JSON.parse(res).datos : res.datos;
            $('#id_editar').val(d.id);
            $('#nombre_editar').val(d.nombre);
            $('#apellido_editar').val(d.apellido);
            $('#tipo_doc_editar').val(d.tipo_documento);
            $('#num_doc_editar').val(d.numero_documento);
            $('#usuario_editar').val(d.usuario);
            $('#os_editar').val(d.id_obra_social);
            $('#afiliado_editar').val(d.numero_afiliado);
            cargarPlanes(d.id_obra_social, $('#plan_editar'), d.plan);
        });
    });

    $('#tabla-pacientes').on('click', '.btn-eliminar-paciente', function() {
        var id = $(this).data('id');
        Swal.fire({ title: '¿Eliminar?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí' }).then((r) => {
            if (r.isConfirmed) {
                $.post(BASE_URL + 'Ajax/pacientesA.php', { action: 'eliminar', id_paciente: id }, function(res) {
                    if(res.success) {
                        location.reload();
                    } else {
                        Swal.fire('Error', res.error || 'No se pudo eliminar.', 'error');
                    }
                });
            }
        });
    });
});
</script>
<?php 
global $scriptDinamico; 
$scriptDinamico .= ob_get_clean(); 
?>