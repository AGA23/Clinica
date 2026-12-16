<?php

// 1. Seguridad
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Administrador") {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. Instanciación del controlador
$adminController = new AdminC();

// 3. Procesar formularios POST
if (isset($_POST["crear_admin"])) {
    $adminController->CrearAdminC();
}
if (isset($_POST["editar_admin"])) {
    $adminController->ActualizarAdminC();
}

// 4. Cargar datos
$admins = $adminController->ListarAdminsC();
?>

<header class="encabezado">
    <div><h1>Administradores</h1><p>Cuentas con acceso a la administración de la clínica.</p></div>
    <button class="boton" type="button" data-bs-toggle="modal" data-bs-target="#modal-nuevo-admin"><?= icono('user-round-plus') ?> Nuevo administrador</button>
</header>

<section class="content">

    <?php if (isset($_SESSION['mensaje_admins'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_admins'] ?? 'info') ?> alert-dismissible shadow-sm">
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            <h4><i class="icon fa fa-info"></i> Notificación</h4>
            <?= htmlspecialchars($_SESSION['mensaje_admins']) ?>
        </div>
        <?php unset($_SESSION['mensaje_admins'], $_SESSION['tipo_mensaje_admins']); ?>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tabla-admins" class="table table-bordered table-hover table-striped dt-responsive" width="100%">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th style="width: 10px;">#</th>
                            <th>Apellido</th>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $key => $value): ?>
                        <tr>
                            <td><?= ($key + 1) ?></td>
                            <td><?= htmlspecialchars($value["apellido"]) ?></td>
                            <td><?= htmlspecialchars($value["nombre"]) ?></td>
                            <td><?= htmlspecialchars($value["usuario"]) ?></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-info btn-sm btn-editar-admin"
                                            data-id="<?= (int) $value["id_usuario"] ?>"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modal-editar-admin"
                                            title="Editar">
                                        <?= icono('pencil') ?>
                                    </button>
                                    <button class="btn btn-danger btn-sm btn-eliminar-admin"
                                            data-id="<?= (int) $value["id_usuario"] ?>"
                                            data-nombre="<?= htmlspecialchars($value['nombre'] . ' ' . $value['apellido']) ?>"
                                            title="Eliminar">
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

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modal-nuevo-admin">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post"><?= csrf() ?>
                <div class="modal-header bg-primary text-white">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    <h4 class="modal-title">Registrar Nuevo Administrador</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Nombre:</label>
                                <input type="text" name="nombre" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Apellido:</label>
                                <input type="text" name="apellido" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Usuario (Para iniciar sesión):</label>
                        <input type="text" name="usuario" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Contraseña:</label>
                        <input type="password" minlength="12" maxlength="72" autocomplete="new-password" name="clave" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary float-start" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" name="crear_admin">Guardar Administrador</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modal-editar-admin">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post"><?= csrf() ?>
                <div class="modal-header bg-info text-white">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    <h4 class="modal-title">Editar Administrador</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_admin_editar" id="id_admin_editar">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Nombre:</label>
                                <input type="text" name="nombre_editar" id="nombre_editar" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Apellido:</label>
                                <input type="text" name="apellido_editar" id="apellido_editar" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Usuario:</label>
                        <input type="text" name="usuario_editar" id="usuario_editar" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Nueva Contraseña:</label>
                        <input type="password" minlength="12" maxlength="72" autocomplete="new-password" name="clave_editar" class="form-control" placeholder="(Dejar en blanco para no cambiarla)">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary float-start" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info" name="editar_admin">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
$(document).ready(function() {

    $('#tabla-admins').DataTable({
        "language": {  }
    });

    $('#tabla-admins tbody').on('click', '.btn-editar-admin', function() {
        var idAdmin = $(this).data('id');

        $.post(BASE_URL + 'Ajax/adminA.php?action=obtener', { id_admin: idAdmin })
        .done(function(r) {
            if (r.success) {
                // FIX: el endpoint ahora devuelve el perfil por id_usuario.
                // Usamos id_usuario para el hidden (que el backend espera).
                $('#id_admin_editar').val(r.datos.id_usuario);
                $('#nombre_editar').val(r.datos.nombre);
                $('#apellido_editar').val(r.datos.apellido);
                $('#usuario_editar').val(r.datos.usuario);
            } else {
                Swal.fire('Error', r.error || 'No se pudieron cargar los datos.', 'error');
            }
        }).fail(function() {
            Swal.fire('Error', 'Error de comunicación con el servidor.', 'error');
        });
    });

    $('#tabla-admins tbody').on('click', '.btn-eliminar-admin', function() {
        var idAdmin = $(this).data('id');
        var nombre = $(this).data('nombre');

        Swal.fire({
            title: '¿Eliminar Administrador?',
            text: "El administrador '" + nombre + "' será eliminado permanentemente del sistema.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(BASE_URL + 'Ajax/adminA.php?action=eliminar', { id_admin: idAdmin })
                .done(function(r){
                    if(r.success){
                        location.reload();
                    } else {
                        Swal.fire('Error', r.error || 'No se pudo eliminar.', 'error');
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