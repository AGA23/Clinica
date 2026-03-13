<?php
// Verificación de seguridad
if ($_SESSION["rol"] !== "Administrador" && $_SESSION["rol"] !== "Secretario") {
    echo '<script> window.location.href = "' . BASE_URL . 'inicio"; </script>';
    exit();
}

// Instanciación limpia del controlador
$logCitasController = new LogCitasC();
$logs = $logCitasController->VerLogsCitasC();

// Prevenir errores si la tabla está vacía
if (!is_array($logs)) {
    $logs = [];
}
?>

<div class="content-wrapper">
    <section class="content-header">
        <h1>
            Historial de Cambios en Citas
            <small>Registro de auditoría completo</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="<?= BASE_URL ?>inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
            <li class="active">Historial de Citas</li>
        </ol>
    </section>

    <section class="content">
        <div class="box box-primary shadow-sm">
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped table-hover dt-responsive" id="tablaLogsCitas" width="100%">
                    <thead class="bg-gray">
                        <tr>
                            <th style="width: 10px;">ID</th>
                            <th>ID Cita</th>
                            <th>Usuario Modificó</th>
                            <th>Rol</th>
                            <th>Fecha</th>
                            <th>Campo Modificado</th>
                            <th>Valor Anterior</th>
                            <th>Valor Nuevo</th>
                            <th>Dirección IP</th>
                            <th>Dispositivo / Navegador</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= htmlspecialchars($log["id"]) ?></td>
                                <td><strong><?= htmlspecialchars($log["id_cita"]) ?></strong></td>
                                <td><?= htmlspecialchars($log["usuario_modifico"]) ?></td>
                                <td><span class="label label-primary"><?= htmlspecialchars($log["rol_usuario"]) ?></span></td>
                                
                                <td data-sort="<?= htmlspecialchars($log["fecha_cambio"]) ?>">
                                    <?= date('d/m/Y H:i', strtotime($log["fecha_cambio"])) ?>
                                </td>
                                
                                <td><strong><?= htmlspecialchars($log["campo_modificado"]) ?></strong></td>
                                <td><small><?= nl2br(htmlspecialchars($log["valor_anterior"])) ?></small></td>
                                <td><small><?= nl2br(htmlspecialchars($log["valor_nuevo"])) ?></small></td>
                                <td><span class="label label-default"><?= htmlspecialchars($log["ip_usuario"] ?? 'N/A') ?></span></td>
                                
                                <td><span class="text-primary" title="<?= htmlspecialchars($log["navegador"]) ?>" style="cursor:help;">
                                    <?= SimplificarNavegador::obtener($log["navegador"]) ?>
                                  </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<?php 
// Inyectamos el JS en el footer dinámico
ob_start(); 
?>
<script>
$(document).ready(function() {
    $('#tablaLogsCitas').DataTable({
        "language": {
            "url": "<?= BASE_URL ?>Vistas/plugins/datatables/Spanish.json"
        },
        "responsive": true,
        "autoWidth": false,
        "order": [[ 4, "desc" ]] // Ordena por la columna Fecha por defecto (índice 4)
    });
});
</script>
<?php 
global $scriptDinamico; 
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>