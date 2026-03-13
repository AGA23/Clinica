<?php
// =========================================================================
// 1. VERIFICACIÓN DE PERMISOS Y CARGA DE DATOS
// =========================================================================
if (!isset($_SESSION["Ingresar"]) || $_SESSION["rol"] !== "Paciente") {
    echo '<script>window.location.href = "' . BASE_URL . 'inicio";</script>';
    exit();
}

$id_paciente = $_SESSION["id"];
$citasController = new CitasC();

$citas = $citasController->VerCitasPacienteC($id_paciente);
if (!is_array($citas)) $citas = [];

// =========================================================================
// 2. LÓGICA DE FILTRADO Y CLASIFICACIÓN
// =========================================================================
$filtro_doctor = $_GET['doctor'] ?? '';
$filtro_fecha = $_GET['fecha'] ?? '';

$doctores_paciente = [];
$ids_doctores_vistos = [];
$citas_pasadas = [];
$citas_proximas = [];
$ahora = new DateTime();

foreach ($citas as $cita) {
    if (!in_array($cita['id_doctor'], $ids_doctores_vistos)) {
        $doctores_paciente[] = ['id' => $cita['id_doctor'], 'nombre' => $cita['nombre_doctor']];
        $ids_doctores_vistos[] = $cita['id_doctor'];
    }

    $pasa_filtro_doctor = empty($filtro_doctor) || $cita['id_doctor'] == $filtro_doctor;
    $pasa_filtro_fecha = empty($filtro_fecha) || date('Y-m-d', strtotime($cita['inicio'])) == $filtro_fecha;

    if ($pasa_filtro_doctor && $pasa_filtro_fecha) {
        $fecha_cita = new DateTime($cita['inicio']);
        if ($fecha_cita < $ahora) {
            $citas_pasadas[] = $cita;
        } else {
            $citas_proximas[] = $cita;
        }
    }
}

function etiquetaEstado($estado) {
    $clases = ["Pendiente" => "label-warning", "Completada" => "label-success", "Cancelada" => "label-danger", "Confirmada" => "label-info", "Ausente" => "label-default"];
    return "<span class='label " . ($clases[$estado] ?? "label-default") . "'>" . htmlspecialchars($estado) . "</span>";
}
?>

<div class="content-wrapper">
    <section class="content-header">
        <h1>Gestión de Turnos y Citas <small>Panel del Paciente</small></h1>
        <ol class="breadcrumb">
            <li><a href="<?= BASE_URL ?>inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
            <li class="active">Mis Citas</li>
        </ol>
    </section>

    <section class="content">

        <div class="box box-default shadow-sm">
            <div class="box-body">
                <form method="get" class="form-inline">
                    <input type="hidden" name="url" value="citas">
                    <div class="form-group">
                        <label>Doctor:</label>
                        <select name="doctor" class="form-control" style="margin: 0 10px;">
                            <option value="">Todos</option>
                            <?php foreach ($doctores_paciente as $doc): ?>
                                <option value="<?= $doc['id'] ?>" <?= ($filtro_doctor == $doc['id']) ? 'selected' : '' ?>><?= htmlspecialchars($doc['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fecha:</label>
                        <input type="date" name="fecha" class="form-control" value="<?= htmlspecialchars($filtro_fecha) ?>" style="margin: 0 10px;">
                    </div>
                    <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-search"></i> Filtrar</button>
                    <a href="citas" class="btn btn-default btn-flat">Limpiar</a>
                </form>
            </div>
        </div>

        <div class="box box-success shadow-sm">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-calendar-check-o text-green"></i> Próximos Turnos</h3>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped dt-responsive" width="100%">
                    <thead class="bg-green">
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Doctor</th>
                            <th>Consultorio / Dirección</th>
                            <th>Motivo / Tratamiento</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($citas_proximas)): ?>
                            <tr><td colspan="5" class="text-center text-muted">No tienes turnos pendientes programados.</td></tr>
                        <?php else: foreach ($citas_proximas as $cita): ?>
                            <tr>
                                <td data-sort="<?= htmlspecialchars($cita["inicio"]) ?>">
                                    <strong><i class="fa fa-clock-o"></i> <?= date("d/m/Y H:i", strtotime($cita["inicio"])) ?></strong>
                                </td>
                                <td>Dr(a). <?= htmlspecialchars($cita["nombre_doctor"]) ?></td>
                                <td>
                                    <i class="fa fa-map-marker text-red"></i> <b><?= htmlspecialchars($cita["nombre_consultorio"] ?? 'Sede') ?></b><br>
                                    <small class="text-muted"><?= htmlspecialchars($cita["direccion_consultorio"] ?? 'Dirección no disponible') ?></small>
                                </td>
                                <td><?= htmlspecialchars($cita["tratamientos"] ?: $cita["motivo"]) ?></td>
                                <td><?= etiquetaEstado($cita["estado"]) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="box box-primary shadow-sm">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-history text-blue"></i> Historial de Citas</h3>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped dt-responsive" width="100%">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>Fecha</th>
                            <th>Doctor</th>
                            <th>Ubicación</th>
                            <th>Diagnóstico / Observaciones</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($citas_pasadas)): ?>
                            <tr><td colspan="5" class="text-center text-muted">No hay registros en el historial médico.</td></tr>
                        <?php else: foreach ($citas_pasadas as $cita): ?>
                            <tr>
                                <td data-sort="<?= htmlspecialchars($cita["inicio"]) ?>">
                                    <?= date("d/m/Y H:i", strtotime($cita["inicio"])) ?>
                                </td>
                                <td>Dr(a). <?= htmlspecialchars($cita["nombre_doctor"]) ?></td>
                                <td><?= htmlspecialchars($cita["nombre_consultorio"]) ?></td>
                                <td><small class="text-muted"><?= !empty($cita["observaciones"]) ? nl2br(htmlspecialchars($cita["observaciones"])) : 'N/A' ?></small></td>
                                <td><?= etiquetaEstado($cita["estado"]) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="callout callout-warning shadow-sm" style="background-color: #fff !important; border-left: 5px solid #f39c12 !important; color: #333 !important;">
            <h4><i class="fa fa-info-circle"></i> Gestión de Turnos</h4>
            <p>Para reprogramar o cancelar una cita, por favor comuníquese con la secretaría de la sede correspondiente vía telefónica.</p>
        </div>

    </section>
</div>

<?php ob_start(); ?>
<script>
$(document).ready(function() {
    $('.dt-responsive').DataTable({
        "language": {"url": "<?= BASE_URL ?>Vistas/plugins/datatables/Spanish.json"},
        "responsive": true, "autoWidth": false, "order": [[ 0, "desc" ]]
    });
});
</script>
<?php 
global $scriptDinamico;
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>