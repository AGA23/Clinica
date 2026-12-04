<?php

// 1. SEGURIDAD ESTRICTA
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. INSTANCIACIÓN DEL CONTROLADOR
$tratamientosControlador = new TratamientosC();

// 3. PROCESAMIENTO DE FORMULARIOS
if (isset($_POST["crear_tratamiento"])) { 
    $tratamientosControlador->CrearTratamientoC(); 
}
if (isset($_POST["editar_tratamiento"])) { 
    $tratamientosControlador->ActualizarTratamientoC(); 
}

// 4. OBTENER DATOS
$tratamientos = $tratamientosControlador->ListarTratamientosC();
?>

<section class="content-header">
    <h1>Gestor de Tratamientos</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Tratamientos</li>
    </ol>
</section>

<section class="content">

    <?php if (isset($_SESSION['mensaje_tratamientos'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_tratamientos'] ?? 'info') ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-info"></i> Notificación</h4>
            <?= htmlspecialchars($_SESSION['mensaje_tratamientos']) ?>
        </div>
        <?php unset($_SESSION['mensaje_tratamientos'], $_SESSION['tipo_mensaje_tratamientos']); ?>
    <?php endif; ?>

    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modal-nuevo-tratamiento">
                <i class="fa fa-plus"></i> Nuevo Tratamiento
            </button>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table id="tabla-tratamientos" class="table table-bordered table-hover table-striped dt-responsive" width="100%">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th style="width: 10px;">#</th>
                            <th>Nombre del Tratamiento</th>
                            <th style="width: 15%;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tratamientos as $key => $value): ?>
                        <tr>
                            <td><?= ($key + 1) ?></td>
                            <td><?= htmlspecialchars($value["nombre"]) ?></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-warning btn-sm btn-editar-tratamiento" data-id="<?= (int) $value["id"] ?>" data-toggle="modal" data-target="#modal-editar-tratamiento" title="Editar">
                                        <i class="fa fa-pencil"></i>
                                    </button>
                                    <button class="btn btn-danger btn-sm btn-eliminar-tratamiento" data-id="<?= (int) $value["id"] ?>" data-nombre="<?= htmlspecialchars($value['nombre']) ?>" title="Eliminar">
                                        <i class="fa fa-times"></i>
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

<div class="modal fade" id="modal-nuevo-tratamiento">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                
                <div class="modal-header bg-primary text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Crear Nuevo Tratamiento</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nombre del Tratamiento:</label>
                        <input type="text" name="nombre" class="form-control input-lg" placeholder="Ej: Limpieza Dental" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary btn-flat" name="crear_tratamiento">Guardar Tratamiento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-editar-tratamiento">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <input type="hidden" name="id_tratamiento_editar" id="id_tratamiento_editar">
                
                <div class="modal-header bg-yellow text-white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Editar Tratamiento</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nombre del Tratamiento:</label>
                        <input type="text" name="nombre_editar" id="nombre_tratamiento_editar" class="form-control input-lg" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-warning btn-flat" name="editar_tratamiento">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
$(document).ready(function() {
    
    // Inicializar DataTable
    var tabla = $('#tabla-tratamientos').DataTable({ 
        "language": { "url": BASE_URL + "Vistas/plugins/datatables/Spanish.json" }
    });

    // Cargar datos en Modal Editar
    $('#tabla-tratamientos tbody').on('click', '.btn-editar-tratamiento', function() {
        var id = $(this).data('id');
        
        $.post(BASE_URL + 'Ajax/tratamientosA.php?action=obtener', { id_tratamiento: id })
        .done(function(r) { 
            if(r.success) { 
                $('#id_tratamiento_editar').val(r.datos.id); 
                $('#nombre_tratamiento_editar').val(r.datos.nombre); 
            } else {
                Swal.fire('Error', r.error || 'No se pudo cargar la información del tratamiento.', 'error');
            }
        }).fail(function() {
            Swal.fire('Error', 'Problema de comunicación con el servidor.', 'error');
        });
    });

    // Eliminar Tratamiento
    $('#tabla-tratamientos tbody').on('click', '.btn-eliminar-tratamiento', function() {
        var id = $(this).data('id');
        var nombre = $(this).data('nombre');
        
        Swal.fire({ 
            title: '¿Eliminar Tratamiento?', 
            text: "El tratamiento '" + nombre + "' será eliminado permanentemente.", 
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(BASE_URL + 'Ajax/tratamientosA.php?action=eliminar', { id_tratamiento: id })
                .done(r => { 
                    if (r.success) { 
                        location.reload(); 
                    } else { 
                        Swal.fire('Error', r.error || 'No se pudo eliminar el tratamiento.', 'error'); 
                    } 
                }).fail(function() {
                    Swal.fire('Error', 'Problema de comunicación con el servidor.', 'error');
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