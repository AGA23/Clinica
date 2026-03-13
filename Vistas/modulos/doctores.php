<?php

// 1. VERIFICACIÓN DE SEGURIDAD
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. INSTANCIACIÓN DE CONTROLADORES
$doctoresControlador = new DoctoresC();
$consultoriosControlador = new ConsultoriosC();

// 3. PROCESAMIENTO DE FORMULARIOS
if (isset($_POST["crear_doctor"])) { 
    $doctoresControlador->CrearDoctorC(); 
}
if (isset($_POST["editar_doctor"])) { 
    $doctoresControlador->ActualizarDoctorC(); 
}

// 4. OBTENCIÓN DE DATOS PARA LA VISTA
$doctores = $doctoresControlador->ListarDoctoresC(); 
$lista_completa_consultorios = $consultoriosControlador->ObtenerListaConsultoriosC();

$consultorios_para_crear = [];
if ($_SESSION['rol'] === 'Administrador') {
    $consultorios_para_crear = $lista_completa_consultorios;
} else {
    // Si es secretario, solo ve su consultorio
    $consultorios_para_crear = [$consultoriosControlador->ObtenerConsultorioPorIdC($_SESSION['id_consultorio'])];
}
?>

<section class="content-header">
    <h1>Gestor de Doctores</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Doctores</li>
    </ol>
</section>

<section class="content">
    
    <?php if (isset($_SESSION['mensaje_doctores'])): ?>
        <div class="alert alert-<?= $_SESSION['tipo_mensaje_doctores'] ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-info"></i> Notificación</h4>
            <?= $_SESSION['mensaje_doctores'] ?>
        </div>
        <?php unset($_SESSION['mensaje_doctores'], $_SESSION['tipo_mensaje_doctores']); ?>
    <?php endif; ?>

    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modal-nuevo-doctor">
                <i class="fa fa-plus"></i> Nuevo Doctor
            </button>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table id="tabla-doctores" class="table table-bordered table-hover table-striped dt-responsive" width="100%">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>#</th>
                            <th>Apellido</th>
                            <th>Nombre</th>
                            <th>Sede Asignada</th>
                            <th>Matrícula Nac.</th>
                            <th>Matrícula Prov.</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($doctores as $key => $value): ?>
                        <tr>
                            <td><?= ($key + 1) ?></td>
                            <td><?= htmlspecialchars($value["apellido"]) ?></td>
                            <td><?= htmlspecialchars($value["nombre"]) ?></td>
                            <td><span class="label label-default" style="font-size: 13px;"><?= htmlspecialchars($value["nombre_consultorio"] ?? 'Sin asignar') ?></span></td>
                            <td><?= htmlspecialchars($value["matricula_nacional"] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($value["matricula_provincial"] ?? 'N/A') ?></td>
                            <td>
                                 <div class="btn-group">
                                    <button class="btn btn-info btn-sm btn-editar-doctor" data-id="<?= $value["id"] ?>" data-toggle="modal" data-target="#modal-editar-doctor" title="Editar Información">
                                        <i class="fa fa-pencil"></i>
                                    </button>
                                    <button class="btn btn-warning btn-sm btn-gestionar-horarios" data-id="<?= $value["id"] ?>" data-nombre="<?= htmlspecialchars($value['nombre'] . ' ' . $value['apellido']) ?>" title="Gestionar Horarios">
                                        <i class="fa fa-clock-o"></i>
                                    </button>
                                    <button class="btn btn-success btn-sm btn-asignar-tratamientos" data-id="<?= $value["id"] ?>" data-nombre="<?= htmlspecialchars($value['nombre'] . ' ' . $value['apellido']) ?>" title="Asignar Tratamientos">
                                        <i class="fa fa-tags"></i>
                                    </button>
                                    <button class="btn btn-danger btn-sm btn-eliminar-doctor" data-id="<?= $value["id"] ?>" data-nombre="<?= htmlspecialchars($value['nombre'] . ' ' . $value['apellido']) ?>" title="Eliminar Doctor">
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
    </div>
</section>

<div class="modal fade" id="modal-nuevo-doctor">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="">
                <div class="modal-header bg-primary text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Registrar Nuevo Doctor</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Nombre:</label><input type="text" name="nombre" class="form-control" required></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Apellido:</label><input type="text" name="apellido" class="form-control" required></div></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Usuario:</label><input type="text" name="usuario" class="form-control" required></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Contraseña:</label><input type="password" name="clave" class="form-control" required></div></div>
                    </div>
                    <div class="form-group"><label>Correo Electrónico:</label><input type="email" name="email" class="form-control"></div>
                    <div class="form-group">
                        <label>Sede Asignada:</label>
                        <select name="id_consultorio" class="form-control" required>
                            <option value="">Seleccione una sede...</option>
                            <?php foreach ($consultorios_para_crear as $c): if($c) { ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php } endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Sexo:</label>
                        <select name="sexo" class="form-control">
                            <option value="Masculino">Masculino</option>
                            <option value="Femenino">Femenino</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Matrícula Nacional:</label><input type="text" name="matricula_nacional" class="form-control"></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Matrícula Provincial:</label><input type="text" name="matricula_provincial" class="form-control"></div></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-flat" name="crear_doctor">Guardar Doctor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-editar-doctor">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="">
                <div class="modal-header bg-info text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Editar Información del Doctor</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_doctor_editar" id="id_doctor_editar">
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Nombre:</label><input type="text" name="nombre_editar" id="nombre_editar" class="form-control" required></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Apellido:</label><input type="text" name="apellido_editar" id="apellido_editar" class="form-control" required></div></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Usuario:</label><input type="text" name="usuario_editar" id="usuario_editar" class="form-control" required></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Nueva Contraseña:</label><input type="password" name="clave_editar" class="form-control" placeholder="(Dejar en blanco para no cambiar)"></div></div>
                    </div>
                    <div class="form-group"><label>Correo Electrónico:</label><input type="email" name="email_editar" id="email_editar" class="form-control"></div>
                    <div class="form-group">
                        <label>Sede Asignada:</label>
                        <select name="id_consultorio_editar" id="id_consultorio_editar" class="form-control" required>
                            <option value="">Seleccione una Sede...</option>
                            <?php foreach ($lista_completa_consultorios as $c): if($c) { ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php } endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Sexo:</label>
                        <select name="sexo_editar" id="sexo_editar" class="form-control">
                            <option value="Masculino">Masculino</option>
                            <option value="Femenino">Femenino</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6"><div class="form-group"><label>Matrícula Nacional:</label><input type="text" name="matricula_nacional_editar" id="matricula_nacional_editar" class="form-control"></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Matrícula Provincial:</label><input type="text" name="matricula_provincial_editar" id="matricula_provincial_editar" class="form-control"></div></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info btn-flat" name="editar_doctor">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-gestionar-horarios">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Gestionar Horarios de: <strong id="nombre-doctor-horarios"></strong></h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="id-doctor-horarios">
                <table class="table table-bordered table-striped">
                    <thead class="bg-gray">
                        <tr><th>Día de la Semana</th><th style="width: 80px; text-align: center;">Trabaja</th><th>Hora Inicio</th><th>Hora Fin</th></tr>
                    </thead>
                    <tbody id="tabla-horarios-doctor">
                        </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-warning btn-flat" id="btn-guardar-horarios-doctor"><i class="fa fa-save"></i> Guardar Horarios</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-asignar-tratamientos">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Asignar Tratamientos a: <strong id="nombre-doctor-tratamientos"></strong></h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="id-doctor-tratamientos">
                <p class="text-muted">Seleccione los tratamientos de especialidad que realiza este profesional.</p>
                <div id="contenedor-checkboxes-tratamientos" style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; padding: 15px;">
                    </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success btn-flat" id="btn-guardar-asignacion-doctor"><i class="fa fa-save"></i> Guardar Asignación</button>
            </div>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
$(document).ready(function() {
    
    var tablaDoctores = $('#tabla-doctores').DataTable({ 
        "language": { "url": BASE_URL + "Vistas/plugins/datatables/Spanish.json" }
    });

    // --- LÓGICA PARA EDITAR DOCTOR ---
    $('#tabla-doctores tbody').on('click', '.btn-editar-doctor', function() {
        var idDoctor = $(this).data('id');
        
        $.post(BASE_URL + 'Ajax/doctoresA.php?action=obtener', { id_doctor: idDoctor })
        .done(function(response) {
            if (response.success) {
                var d = response.datos;
                $('#id_doctor_editar').val(d.id);
                $('#nombre_editar').val(d.nombre);
                $('#apellido_editar').val(d.apellido);
                $('#email_editar').val(d.email);
                $('#usuario_editar').val(d.usuario);
                $('#sexo_editar').val(d.sexo);
                $('#id_consultorio_editar').val(d.id_consultorio);
                $('#matricula_nacional_editar').val(d.matricula_nacional);
                $('#matricula_provincial_editar').val(d.matricula_provincial);
            } else { 
                Swal.fire('Error', 'No se pudieron cargar los datos del doctor.', 'error'); 
            }
        }).fail(function() { 
            Swal.fire('Error', 'Error de comunicación con el servidor.', 'error'); 
        });
    });

    // --- LÓGICA PARA GESTIONAR HORARIOS ---
    $('#tabla-doctores tbody').on('click', '.btn-gestionar-horarios', function() {
        var idDoctor = $(this).data('id');
        $('#id-doctor-horarios').val(idDoctor);
        $('#nombre-doctor-horarios').text($(this).data('nombre'));
        
        var tablaBody = $('#tabla-horarios-doctor');
        tablaBody.html('<tr><td colspan="4" class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i><br>Cargando...</td></tr>');
        
        $.post(BASE_URL + 'Ajax/doctoresA.php?action=obtenerHorarios', { id_doctor: idDoctor })
        .done(function(r) {
            tablaBody.empty();
            var dias = {1:'Lunes', 2:'Martes', 3:'Miércoles', 4:'Jueves', 5:'Viernes', 6:'Sábado', 7:'Domingo'};
            var horariosDoctor = r.horarios.reduce((acc, h) => { acc[h.dia_semana] = {inicio: h.hora_inicio, fin: h.hora_fin}; return acc; }, {});

            for (let i = 1; i <= 7; i++) {
                var activo = horariosDoctor[i] ? 'checked' : '';
                var disabled = horariosDoctor[i] ? '' : 'disabled';
                
                // ¡AQUÍ ESTABA EL BUG! Recortamos los segundos para que el input type="time" no falle.
                var inicio = horariosDoctor[i] && horariosDoctor[i].inicio ? horariosDoctor[i].inicio.substring(0, 5) : '';
                var fin = horariosDoctor[i] && horariosDoctor[i].fin ? horariosDoctor[i].fin.substring(0, 5) : '';
                
                tablaBody.append(`
                    <tr>
                        <td style="vertical-align: middle;"><strong>${dias[i]}</strong></td>
                        <td style="text-align: center; vertical-align: middle;"><input type="checkbox" name="activo" data-dia="${i}" ${activo} style="transform: scale(1.5);"></td>
                        <td><input type="time" name="inicio" class="form-control" data-dia="${i}" value="${inicio}" ${disabled}></td>
                        <td><input type="time" name="fin" class="form-control" data-dia="${i}" value="${fin}" ${disabled}></td>
                    </tr>
                `);
            }
            $('#modal-gestionar-horarios').modal('show');
        }).fail(function() {
            tablaBody.html('<tr><td colspan="4" class="text-center text-danger">Error de conexión.</td></tr>');
        });
    });

    $('#tabla-horarios-doctor').on('change', 'input[type="checkbox"]', function() {
        var fila = $(this).closest('tr');
        var inputsTiempo = fila.find('input[type="time"]');
        if (this.checked) {
            inputsTiempo.prop('disabled', false);
            if(inputsTiempo.eq(0).val() === '') inputsTiempo.eq(0).val('08:00');
            if(inputsTiempo.eq(1).val() === '') inputsTiempo.eq(1).val('18:00');
        } else {
            inputsTiempo.prop('disabled', true).val('');
        }
    });

    $('#btn-guardar-horarios-doctor').on('click', function() {
        var btn = $(this);
        var idDoctor = $('#id-doctor-horarios').val();
        var horarios = [];
        
        $('#tabla-horarios-doctor tr').each(function() {
            var fila = $(this);
            if (fila.find('input[type="checkbox"]').is(':checked')) {
                horarios.push({ 
                    dia_semana: fila.find('input[name="activo"]').data('dia'), 
                    hora_inicio: fila.find('input[name="inicio"]').val(), 
                    hora_fin: fila.find('input[name="fin"]').val() 
                });
            }
        });

        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

        $.post(BASE_URL + 'Ajax/doctoresA.php?action=guardarHorarios', { id_doctor: idDoctor, horarios: JSON.stringify(horarios) })
        .done(function(r) { 
            if(r.success) { 
                $('#modal-gestionar-horarios').modal('hide'); 
                Swal.fire({icon: 'success', title: 'Guardado', text: 'Los horarios han sido actualizados.', showConfirmButton: false, timer: 1500}); 
            } else { 
                Swal.fire('Error', r.error || 'No se pudo guardar.', 'error'); 
            }
        }).fail(function() {
            Swal.fire('Error', 'Error de comunicación con el servidor.', 'error');
        }).always(function() {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Guardar Horarios');
        });
    });

    // --- LÓGICA PARA ASIGNAR TRATAMIENTOS ---
    $('#tabla-doctores tbody').on('click', '.btn-asignar-tratamientos', function() {
        var idDoctor = $(this).data('id');
        
        $('#id-doctor-tratamientos').val(idDoctor);
        $('#nombre-doctor-tratamientos').text($(this).data('nombre'));
        
        var container = $('#contenedor-checkboxes-tratamientos');
        container.html('<p class="text-center text-muted" style="margin-top: 20px;"><i class="fa fa-spinner fa-spin fa-2x"></i><br>Cargando tratamientos...</p>');
        $('#modal-asignar-tratamientos').modal('show');
        
        $.post(BASE_URL + 'Ajax/doctoresA.php?action=obtenerTratamientosParaAsignar', { id_doctor: idDoctor })
        .done(function(r){
            container.empty();
            if(r.error_message) { 
                container.append(`<div class="alert alert-warning">${r.error_message}</div>`); 
            }
            if(r.success && r.todos.length > 0) {
                var html = '<div class="row">';
                r.todos.forEach(t => {
                    var isChecked = r.asignados.includes(t.id.toString()) || r.asignados.includes(parseInt(t.id)) ? 'checked' : '';
                    html += `
                    <div class="col-md-6">
                        <div class="checkbox" style="border-bottom: 1px solid #f4f4f4; padding-bottom: 5px;">
                            <label style="font-size: 1.1em;">
                                <input type="checkbox" value="${t.id}" ${isChecked} style="transform: scale(1.2); margin-right: 8px;"> 
                                ${t.nombre}
                            </label>
                        </div>
                    </div>`;
                });
                html += '</div>';
                container.append(html);
            } else if (r.success) {
                 container.append('<p class="text-muted text-center" style="margin-top: 20px;">No hay tratamientos configurados en el sistema.</p>'); 
            }
        }).fail(function() {
            container.html('<p class="text-danger text-center" style="margin-top: 20px;">Error al cargar la lista de tratamientos.</p>'); 
        });
    });

    $('#btn-guardar-asignacion-doctor').on('click', function() {
        var btn = $(this);
        var idDoctor = $('#id-doctor-tratamientos').val();
        var ids = [];
        
        $('#contenedor-checkboxes-tratamientos input:checked').each(function() { 
            ids.push($(this).val()); 
        });

        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

        $.post(BASE_URL + 'Ajax/doctoresA.php?action=guardarTratamientosAsignados', { id_doctor: idDoctor, ids_tratamientos: JSON.stringify(ids) })
        .done(function(r) { 
            if(r.success) { 
                $('#modal-asignar-tratamientos').modal('hide'); 
                Swal.fire({icon: 'success', title: 'Guardado', text: 'Los tratamientos han sido actualizados.', showConfirmButton: false, timer: 1500}); 
            } else { 
                Swal.fire('Error', r.error || 'No se pudo guardar la asignación.', 'error'); 
            }
        }).fail(function() {
            Swal.fire('Error', 'Error de comunicación con el servidor.', 'error');
        }).always(function() {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Guardar Asignación');
        });
    });

    // --- LÓGICA PARA ELIMINAR DOCTOR ---
    $('#tabla-doctores tbody').on('click', '.btn-eliminar-doctor', function() {
        var idDoctor = $(this).data('id');
        var nombreDoctor = $(this).data('nombre');
        
        Swal.fire({ 
            title: '¿Eliminar Doctor?', 
            text: "El doctor '" + nombreDoctor + "' será eliminado permanentemente del sistema.", 
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(BASE_URL + 'Ajax/doctoresA.php?action=eliminar', { id_doctor: idDoctor })
                .done(function(response) {
                    if (response.success) {
                        Swal.fire({icon: 'success', title: 'Eliminado', text: 'El doctor ha sido eliminado.', showConfirmButton: false, timer: 1500})
                        .then(() => { location.reload(); });
                    } else {
                        Swal.fire('Error', response.error || 'No se pudo eliminar el doctor.', 'error');
                    }
                }).fail(function() { 
                    Swal.fire('Error', 'Error de comunicación con el servidor.', 'error'); 
                });
            }
        });
    });
});
</script>
<?php 
global $scriptDinamico; 
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>