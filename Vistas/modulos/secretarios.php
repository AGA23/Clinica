<?php

// 1. SEGURIDAD
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Administrador") {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. INSTANCIACIÓN DE CONTROLADORES
$secretariosControlador = new SecretariosC();
$consultoriosControlador = new ConsultoriosC();

// 3. PROCESAMIENTO DE ACCIONES
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['crearSecretario'])) { 
        $secretariosControlador->CrearSecretarioC(); 
    }
    if (isset($_POST['editarSecretario'])) { 
        $secretariosControlador->ActualizarSecretarioC(); 
    }
}

if (isset($_POST["borrar_id"])) {
    $secretariosControlador->BorrarSecretarioC(); 
}

// 4. CARGA DE DATOS PARA LA VISTA
$secretarios = $secretariosControlador->VerSecretariosC();
$consultorios = $consultoriosControlador->ObtenerListaConsultoriosC();
?>

<section class="content-header">
    <h1>Gestor de Personal de Recepción</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Secretarios</li>
    </ol>
</section>

<section class="content">

    <?php if (isset($_SESSION['mensaje_secretarios'])): ?>
        <div class="alert alert-<?= $_SESSION['tipo_mensaje_secretarios'] ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-info"></i> Notificación</h4>
            <?= h($_SESSION['mensaje_secretarios']) ?>
        </div>
        <?php unset($_SESSION['mensaje_secretarios'], $_SESSION['tipo_mensaje_secretarios']); ?>
    <?php endif; ?>

    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modalCrearSecretario">
                <i class="fa fa-plus"></i> Crear Nuevo Perfil
            </button>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped dt-responsive" id="tablaSecretarios" width="100%">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th style="width: 10px;">#</th>
                            <th>Apellido</th>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Sede Asignada</th>
                            <th>Acciones</th> 
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($secretarios as $key => $value): ?>
                            <tr>
                                <td><?= ($key + 1) ?></td>
                                <td><?= htmlspecialchars($value["apellido"]) ?></td>
                                <td><?= htmlspecialchars($value["nombre"]) ?></td>
                                <td><?= htmlspecialchars($value["usuario"]) ?></td>
                                <td>
                                    <?= !empty($value["nombre_consultorio"]) 
                                        ? '<span class="label label-success" style="font-size: 13px;">' . htmlspecialchars($value["nombre_consultorio"]) . '</span>' 
                                        : '<span class="label label-default" style="font-size: 13px;">Sin Asignar</span>'; ?>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-info btn-sm btnEditarSecretario" 
                                                data-id="<?= $value["id"] ?>" 
                                                data-toggle="modal" 
                                                data-target="#modalEditarSecretario"
                                                title="Editar Perfil">
                                            <i class="fa fa-pencil"></i> Editar
                                        </button>
                                        
                                        <button class="btn btn-danger btn-sm btnEliminarSecretario" 
                                                data-id="<?= $value["id"] ?>"
                                                data-nombre="<?= htmlspecialchars($value['nombre'] . ' ' . $value['apellido']) ?>"
                                                title="Eliminar Perfil">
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

<div class="modal fade" id="modalCrearSecretario">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post"><?= csrf() ?>
                <div class="modal-header bg-primary text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Crear Perfil de Recepción</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="crearSecretario" value="ok">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Apellido:</label><input type="text" class="form-control" name="apellido" required></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Nombre:</label><input type="text" class="form-control" name="nombre" required></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Usuario:</label><input type="text" class="form-control" name="usuario" required></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Contraseña:</label><input type="password" minlength="12" maxlength="72" autocomplete="new-password" class="form-control" name="clave" required></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Asignar a Sede:</label>
                        <select class="form-control" name="consultorio" required>
                            <option value="">Seleccioná un consultorio</option>
                            <?php foreach ($consultorios as $consultorio): ?>
                                <option value="<?= $consultorio["id"] ?>"><?= htmlspecialchars($consultorio["nombre"]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-flat">Crear Perfil</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditarSecretario">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post"><?= csrf() ?>
                <div class="modal-header bg-warning text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Editar Perfil de Recepción</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="editarSecretario" value="ok">
                    <input type="hidden" name="idSecretario" id="idSecretarioE">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Apellido:</label><input type="text" class="form-control" name="apellidoE" id="apellidoE" required></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Nombre:</label><input type="text" class="form-control" name="nombreE" id="nombreE" required></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group"><label>Usuario:</label><input type="text" class="form-control" name="usuarioE" id="usuarioE" required></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group"><label>Nueva Contraseña:</label><input type="password" minlength="12" maxlength="72" autocomplete="new-password" class="form-control" name="claveE" placeholder="(Dejar en blanco para no cambiar)"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Asignar a Sede:</label>
                        <select class="form-control" name="consultorioE" id="consultorioE">
                            <option value="">Sin Asignar</option>
                            <?php foreach ($consultorios as $consultorio): ?>
                                <option value="<?= $consultorio["id"] ?>"><?= htmlspecialchars($consultorio["nombre"]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-flat">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
$(document).ready(function() {
    
    $('#tablaSecretarios').DataTable({
        "language": {  }
    });

    $('#tablaSecretarios tbody').on('click', '.btnEliminarSecretario', function() {
        var idSecretario = $(this).data('id');
        var nombreSecretario = $(this).data('nombre'); 

        Swal.fire({
            title: '¿Está seguro?',
            html: "¡El perfil de <strong>" + nombreSecretario + "</strong> será eliminado permanentemente!", 
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, ¡eliminar!',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = $('<form method="post"></form>').appendTo('body');
                $('<input type="hidden" name="borrar_id">').val(idSecretario).appendTo(form);
                $('<input type="hidden" name="csrf_token">').val($('meta[name=csrf-token]').attr('content')).appendTo(form);
                form.trigger('submit');
            }
        });
    });

    $('#tablaSecretarios tbody').on('click', '.btnEditarSecretario', function() {
        var idSecretario = $(this).data('id');
        
        $.ajax({
            url: BASE_URL + 'Ajax/secretariosA.php',
            method: 'POST',
            data: { 
                'accion': 'verSecretario', 
                'id': idSecretario 
            },
            dataType: 'json',
            success: function(respuesta) {
                if (respuesta.success) {
                    $('#idSecretarioE').val(respuesta.datos.id);
                    $('#apellidoE').val(respuesta.datos.apellido);
                    $('#nombreE').val(respuesta.datos.nombre);
                    $('#usuarioE').val(respuesta.datos.usuario);
                    $('#consultorioE').val(respuesta.datos.id_consultorio);
                } else {
                    Swal.fire('Error', respuesta.error || 'No se pudieron cargar los datos.', 'error');
                }
            },
            error: function() {
                Swal.fire('Error de Comunicación', 'No se pudo contactar con el servidor.', 'error');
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