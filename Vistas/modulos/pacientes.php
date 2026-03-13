<?php

// 1. SEGURIDAD
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Doctor", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. INSTANCIAR CONTROLADORES
$pacientesControlador = new PacientesC();

// 3. PROCESAR FORMULARIOS POST
if (isset($_POST["crear_paciente"])) { 
    $pacientesControlador->CrearPacienteC(); 
}
if (isset($_POST["editar_paciente"])) { 
    $pacientesControlador->ActualizarPacienteC(); 
}

// 4. OBTENER DATOS PARA LA VISTA
$pacientes = $pacientesControlador->ListarPacientesC();

$obrasSociales = [];
if (class_exists('ObrasSocialesC')) {
    $obrasSocialesControlador = new ObrasSocialesC();
    $obrasSociales = $obrasSocialesControlador->ObtenerTodasC();
}
?>

<section class="content-header">
    <h1>Gestor de Pacientes</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Pacientes</li>
    </ol>
</section>

<section class="content">
    <?php if (isset($_SESSION['mensaje_pacientes'])): ?>
        <div class="alert alert-<?= $_SESSION['tipo_mensaje_pacientes'] ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-info"></i> Notificación</h4>
            <?= $_SESSION['mensaje_pacientes'] ?>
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
                                <?php if (!empty($value["nombre_obra_social"])): ?>
                                    <span class="label label-success" style="font-size: 13px;"><?= htmlspecialchars($value["nombre_obra_social"]) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td> 
                            <td><?= htmlspecialchars($value["usuario"]) ?></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-info btn-sm btn-editar-paciente" 
                                            data-id="<?= $value["id"] ?>" 
                                            data-toggle="modal" 
                                            data-target="#modal-editar-paciente"
                                            title="Editar Paciente">
                                        <i class="fa fa-pencil"></i> Editar
                                    </button>
                                    <button class="btn btn-danger btn-sm btn-eliminar-paciente" 
                                            data-id="<?= $value["id"] ?>" 
                                            data-nombre="<?= htmlspecialchars($value['nombre'] . ' ' . $value['apellido']) ?>"
                                            title="Eliminar Paciente">
                                        <i class="fa fa-trash"></i> Eliminar
                                    </button>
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
            <form method="post" action="">
                <div class="modal-header bg-primary text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Registrar Nuevo Paciente</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Nombre:</label><input type="text" name="nombre" class="form-control" required></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Apellido:</label><input type="text" name="apellido" class="form-control" required></div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Tipo Documento:</label>
                                <select name="tipo_documento" class="form-control" required>
                                    <option value="DNI">DNI</option>
                                    <option value="Pasaporte">Pasaporte</option>
                                    <option value="Cédula">Cédula</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-group">
                                <label>Número Documento:</label>
                                <input type="text" name="numero_documento" class="form-control" required>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4 class="text-primary" style="font-size:16px; border-bottom:1px solid #ddd; padding-bottom:5px;">Cobertura Médica</h4>
                    
                    <div class="form-group">
                        <label>Obra Social / Prepaga:</label>
                        <select name="nuevoIdObraSocial" id="nuevo_os" class="form-control select-obra-social" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($obrasSociales as $os): ?>
                                <option value="<?= $os['id'] ?>"><?= htmlspecialchars($os['nombre']) ?> (<?= strtoupper($os['tipo']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Plan:</label>
                                <select name="nuevoPlan" id="nuevo_plan" class="form-control select-plan" disabled>
                                    <option value="">Seleccione OS primero</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nro. Afiliado:</label>
                                <input type="text" name="nuevoNumeroAfiliado" class="form-control" placeholder="Opcional">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4 class="text-primary" style="font-size:16px; border-bottom:1px solid #ddd; padding-bottom:5px;">Datos de Acceso</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Usuario (Login):</label><input type="text" name="usuario" id="usuario_crear" class="form-control" required></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Contraseña:</label><input type="password" name="clave" class="form-control" placeholder="Mínimo 6 caracteres" required></div>
                        </div>
                    </div>
                    <div class="form-group"><label>Correo Electrónico:</label><input type="email" name="correo" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-flat" name="crear_paciente">Guardar Paciente</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-editar-paciente">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="">
                <div class="modal-header bg-warning text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Editar Paciente</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_paciente_editar" id="id_paciente_editar">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Nombre:</label><input type="text" name="nombre_editar" id="nombre_editar" class="form-control" required></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Apellido:</label><input type="text" name="apellido_editar" id="apellido_editar" class="form-control" required></div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Tipo Documento:</label>
                                <select name="tipo_documento_editar" id="tipo_documento_editar" class="form-control" required>
                                    <option value="DNI">DNI</option>
                                    <option value="Pasaporte">Pasaporte</option>
                                    <option value="Cédula">Cédula</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-group">
                                <label>Número Documento:</label>
                                <input type="text" name="numero_documento_editar" id="numero_documento_editar" class="form-control" required>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4 class="text-primary" style="font-size:16px; border-bottom:1px solid #ddd; padding-bottom:5px;">Cobertura Médica</h4>
                    
                    <div class="form-group">
                        <label>Obra Social / Prepaga:</label>
                        <select name="editarIdObraSocial" id="id_obra_social_editar" class="form-control select-obra-social" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($obrasSociales as $os): ?>
                                <option value="<?= $os['id'] ?>"><?= htmlspecialchars($os['nombre']) ?> (<?= strtoupper($os['tipo']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Plan:</label>
                                <select name="editarPlan" id="plan_editar" class="form-control select-plan" disabled>
                                    <option value="">Seleccione OS primero</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nro. Afiliado:</label>
                                <input type="text" name="editarNumeroAfiliado" id="numero_afiliado_editar" class="form-control">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4 class="text-primary" style="font-size:16px; border-bottom:1px solid #ddd; padding-bottom:5px;">Datos de Acceso</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Usuario:</label><input type="text" name="usuario_editar" id="usuario_editar" class="form-control" required></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Nueva Contraseña:</label><input type="password" name="clave_editar" class="form-control" placeholder="(Dejar en blanco para no cambiar)"></div>
                        </div>
                    </div>
                    <div class="form-group"><label>Correo Electrónico:</label><input type="email" name="correo_editar" id="correo_editar" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-flat" name="editar_paciente">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
$(document).ready(function() {
    // Inicializar Tabla
    var tablaPacientes = $('#tabla-pacientes').DataTable({ 
        "language": { "url": BASE_URL + "Vistas/plugins/datatables/Spanish.json" }
    });

    // =========================================================================
    // FUNCIÓN PARA CARGAR PLANES
    // =========================================================================
    function cargarPlanes(idOS, $selectDestino, planPreseleccionado = null) {
        $selectDestino.html('<option value="">Cargando...</option>').prop('disabled', true);

        if(idOS > 0) {
            $.post(BASE_URL + 'Ajax/pacientesA.php', { action: 'obtenerPlanes', id_obra_social: idOS })
            .done(function(r) {
                if(typeof r === 'string') r = JSON.parse(r); // Parseo seguro
                $selectDestino.empty(); 

                if(r.success && r.planes && r.planes.length > 0) {
                    $selectDestino.append('<option value="">Seleccionar Plan</option>');
                    r.planes.forEach(function(plan){
                        $selectDestino.append(`<option value="${plan.nombre_plan}">${plan.nombre_plan}</option>`);
                    });
                    if(planPreseleccionado) {
                        $selectDestino.val(planPreseleccionado);
                    }
                } else {
                    $selectDestino.append('<option value="General" selected>General / Único</option>');
                }
                $selectDestino.prop('disabled', false);
            })
            .fail(function() {
                $selectDestino.empty().append('<option value="General">General (Manual)</option>').prop('disabled', false); 
            });
        } else {
            $selectDestino.html('<option value="">Seleccione OS primero</option>').prop('disabled', true);
        }
    }

    // =========================================================================
    // EVENTOS DE SELECCIÓN (NUEVO Y EDITAR)
    // =========================================================================
    $('#nuevo_os').on('change', function(){
        cargarPlanes($(this).val(), $('#nuevo_plan'));
    });

    $('#id_obra_social_editar').on('change', function(){
        cargarPlanes($(this).val(), $('#plan_editar'));
    });

    // =========================================================================
    // LÓGICA PARA CARGAR DATOS AL EDITAR
    // =========================================================================
    $('#tabla-pacientes tbody').on('click', '.btn-editar-paciente', function() {
        var pacienteId = $(this).data('id');
        
        $.post(BASE_URL + 'Ajax/pacientesA.php', { action: 'obtener', id_paciente: pacienteId })
        .done(function(response) {
            if(typeof response === 'string') response = JSON.parse(response);

            if (response.success) {
                var datos = response.datos;
                
                $('#id_paciente_editar').val(datos.id);
                $('#nombre_editar').val(datos.nombre);
                $('#apellido_editar').val(datos.apellido);
                $('#tipo_documento_editar').val(datos.tipo_documento);
                $('#numero_documento_editar').val(datos.numero_documento);
                $('#usuario_editar').val(datos.usuario);
                $('#correo_editar').val(datos.correo);

                if (datos.id_obra_social) {
                    $('#id_obra_social_editar').val(datos.id_obra_social);
                    $('#numero_afiliado_editar').val(datos.numero_afiliado);
                    cargarPlanes(datos.id_obra_social, $('#plan_editar'), datos.plan);
                } else {
                    $('#id_obra_social_editar').val('');
                    $('#plan_editar').html('<option>Seleccione OS primero</option>').prop('disabled', true);
                    $('#numero_afiliado_editar').val('');
                }
            } else { 
                Swal.fire('Error', 'Error al cargar datos.', 'error'); 
            }
        }).fail(function(){
            Swal.fire('Error', 'Error de comunicación con el servidor.', 'error');
        });
    });

    // =========================================================================
    // ELIMINAR Y VERIFICAR 
    // =========================================================================
    $('#tabla-pacientes tbody').on('click', '.btn-eliminar-paciente', function() {
        var pacienteId = $(this).data('id');
        var nombre = $(this).data('nombre');
        
        Swal.fire({
            title: '¿Eliminar a ' + nombre + '?', 
            text: "Esta acción no se puede deshacer.", 
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonColor: '#d33', 
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, borrar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(BASE_URL + 'Ajax/pacientesA.php', { action: 'eliminar', id_paciente: pacienteId })
                .done(function(r) {
                    if(typeof r === 'string') r = JSON.parse(r);
                    if (r.success) { 
                        Swal.fire({icon: 'success', title: 'Eliminado', showConfirmButton: false, timer: 1500})
                        .then(() => { location.reload(); }); 
                    } else { 
                        Swal.fire('Error', r.error || 'No se pudo eliminar.', 'error'); 
                    }
                }).fail(function(){
                    Swal.fire('Error', 'Error de comunicación con el servidor.', 'error');
                });
            }
        });
    });

    $('#usuario_crear').on('change', function() {
        var usuario = $(this).val();
        if (usuario !== '') {
            $.post(BASE_URL + 'Ajax/pacientesA.php', { action: 'verificarUsuario', usuario: usuario })
            .done(function(r) {
                if(typeof r === 'string') r = JSON.parse(r);
                if (r.existe) {
                    Swal.fire({ title: 'Usuario en uso', text: 'El usuario ya existe, elija otro.', icon: 'warning' });
                    $('#usuario_crear').val('');
                }
            });
        }
    });
});
</script>
<?php 
global $scriptDinamico; 
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>