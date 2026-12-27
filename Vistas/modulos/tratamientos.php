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

<header class="encabezado">
    <div><h1>Tratamientos</h1><p>Prácticas y tratamientos que ofrece la clínica.</p></div>
    <button class="boton" type="button" data-bs-toggle="modal" data-bs-target="#modal-nuevo-tratamiento"><?= icono('plus') ?> Nuevo tratamiento</button>
</header>

<section class="content">

    <?php if (isset($_SESSION['mensaje_tratamientos'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_tratamientos'] ?? 'info') ?> alert-dismissible shadow-sm">
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            <h4><i class="icon fa fa-info"></i> Notificación</h4>
            <?= htmlspecialchars($_SESSION['mensaje_tratamientos']) ?>
        </div>
        <?php unset($_SESSION['mensaje_tratamientos'], $_SESSION['tipo_mensaje_tratamientos']); ?>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tabla-tratamientos" class="table table-bordered table-hover table-striped dt-responsive" width="100%">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th style="width: 10px;">#</th>
                            <th>Nombre del Tratamiento</th><th>Duración (min)</th><th>Estado</th>
                            <th style="width: 15%;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tratamientos as $key => $value): ?>
                        <tr>
                            <td><?= ($key + 1) ?></td>
                            <td><?= htmlspecialchars($value["nombre"]) ?></td><td><?= (int)$value["duracion_minutos"] ?></td><td><?= (int)$value["activo"]===1 ? "Activo" : "Inactivo" ?></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-warning btn-sm btn-editar-tratamiento" data-id="<?= (int) $value["id"] ?>" data-bs-toggle="modal" data-bs-target="#modal-editar-tratamiento" title="Editar">
                                        <?= icono('pencil') ?>
                                    </button>
                                    <button class="btn btn-danger btn-sm btn-eliminar-tratamiento" data-id="<?= (int) $value["id"] ?>" data-nombre="<?= htmlspecialchars($value['nombre']) ?>" title="Desactivar">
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
    </div>

</section>

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modal-nuevo-tratamiento">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action=""><?= csrf() ?>
                
                <div class="modal-header bg-primary text-white">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    <h4 class="modal-title">Crear Nuevo Tratamiento</h4>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nombre_tratamiento_crear">Nombre del Tratamiento:</label>
                        <input id="nombre_tratamiento_crear" maxlength="100" type="text" name="nombre" class="form-control input-lg" placeholder="Ej: Limpieza Dental" required>
                        <label for="duracion_crear">Duración (minutos)</label><input id="duracion_crear" class="form-control" type="number" name="duracion_minutos" min="5" max="480" value="30" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary float-start" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary" name="crear_tratamiento">Guardar Tratamiento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modal-editar-tratamiento">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action=""><?= csrf() ?>
                <input type="hidden" name="id_tratamiento_editar" id="id_tratamiento_editar">
                
                <div class="modal-header bg-yellow text-white">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    <h4 class="modal-title">Editar Tratamiento</h4>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nombre_tratamiento_editar">Nombre del Tratamiento:</label>
                        <input maxlength="100" type="text" name="nombre_editar" id="nombre_tratamiento_editar" class="form-control input-lg" required>
                        <label for="duracion_editar">Duración (minutos)</label><input id="duracion_editar" class="form-control" type="number" name="duracion_minutos_editar" min="5" max="480" required>
                        <label for="activo_editar">Estado</label><select id="activo_editar" name="activo_editar" class="form-control"><option value="1">Activo</option><option value="0">Inactivo</option></select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary float-start" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-warning" name="editar_tratamiento" disabled>Guardar Cambios</button>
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
        "language": {  }
    });

    // Cargar datos en Modal Editar
    $('#tabla-tratamientos tbody').on('click', '.btn-editar-tratamiento', function() {
        var id = $(this).data('id');
        const guardar = $('#modal-editar-tratamiento [name=editar_tratamiento]');
        guardar.prop('disabled',true);
        $('#id_tratamiento_editar').val('');
        $.post(BASE_URL + 'Ajax/tratamientosA.php?action=obtener', { id_tratamiento: id })
        .done(function(r) { 
            if(r.success) { 
                $('#id_tratamiento_editar').val(r.datos.id); 
                $('#nombre_tratamiento_editar').val(r.datos.nombre);
                $('#duracion_editar').val(r.datos.duracion_minutos);
                $('#activo_editar').val(String(r.datos.activo));
                guardar.prop('disabled',false); 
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
            title: '¿Desactivar tratamiento?', 
            text: "El tratamiento '" + nombre + "' quedará inactivo; se conservarán sus relaciones históricas.", 
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, desactivar',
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