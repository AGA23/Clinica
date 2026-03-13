<?php


// 1. SEGURIDAD ESTRICTA (Redirección desde el servidor, no desde el cliente)
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. PROCESAMIENTO DEL FORMULARIO
if (isset($_POST['generar_reporte_mensual'])) {
    $reportesControlador = new ReportesC();
    $reportesControlador->GenerarReporteManualC('exportar-reportes');
}

// 3. OBTENCIÓN Y SANITIZACIÓN DE DATOS
$anio_seleccionado   = filter_input(INPUT_GET, 'anio', FILTER_SANITIZE_NUMBER_INT) ?: date('Y');
$reportes_guardados  = ReportesM::ObtenerReportesMensualesGuardados($anio_seleccionado);
$consultorios_filtro = ReportesM::ObtenerListaConsultorios();

// Helper para meses en español
$meses_espanol = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];
?>

<section class="content-header">
    <h1>Gestión y Exportación de Reportes</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Exportar Reportes</li>
    </ol>
</section>

<section class="content">

<?php if (isset($_SESSION['mensaje_reportes'])): ?>
    <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_reportes']) ?> alert-dismissible shadow-sm">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
        <h4><i class="icon fa fa-info"></i> Notificación</h4>
        <?= htmlspecialchars($_SESSION['mensaje_reportes']) ?>
    </div>
<?php unset($_SESSION['mensaje_reportes'], $_SESSION['tipo_mensaje_reportes']); ?>
<?php endif; ?>

<div class="box box-success shadow-sm">
    <div class="box-header with-border">
        <h3 class="box-title">
            <i class="fa fa-file-excel-o"></i> Exportar Reporte Personalizado a Excel
        </h3>
    </div>
    <div class="box-body">
        <div class="form-inline">

            <div class="form-group" style="margin:5px;">
                <label>Desde:</label>
                <input type="date" id="export-fecha-desde" class="form-control" value="<?= date('Y-m-01') ?>">
            </div>

            <div class="form-group" style="margin:5px;">
                <label>Hasta:</label>
                <input type="date" id="export-fecha-hasta" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="form-group" style="margin:5px;">
                <label>Consultorio:</label>
                <select id="export-id-consultorio" class="form-control">
                    <option value="">-- Todos los Consultorios --</option>
                    <?php if(!empty($consultorios_filtro)): foreach($consultorios_filtro as $c): ?>
                        <option value="<?= $c['id'] ?>">
                            <?= htmlspecialchars($c['nombre']) ?>
                        </option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <button type="button" id="btn-exportar-rango" class="btn btn-success" style="margin:5px;">
                <i class="fa fa-download"></i> Exportar Ahora
            </button>

        </div>
    </div>
</div>

<div class="box box-primary shadow-sm">
    <div class="box-header with-border">
        <h3 class="box-title">
            <i class="fa fa-archive"></i> Gestión de Reportes Mensuales Guardados
        </h3>
    </div>

    <div class="box-body">

        <form method="post" class="form-inline" style="margin-bottom:20px;">
            <div class="form-group" style="margin-right: 15px;">
                <label>Generar/Actualizar Reporte para el Mes:</label>
                <input type="month" id="mes_anio" name="mes_anio" class="form-control" value="<?= date('Y-m') ?>" required>
            </div>

            <button type="submit" name="generar_reporte_mensual" class="btn btn-primary" style="margin-right: 5px;">
                <i class="fa fa-refresh"></i> Generar / Actualizar
            </button>

            <button type="button" id="btn-descargar-mensual" class="btn btn-success">
                <i class="fa fa-file-excel-o"></i> Descargar Excel del Mes
            </button>
        </form>

        <hr>

        <form method="get" class="form-inline pull-right" style="margin-bottom: 15px;">
            <input type="hidden" name="url" value="exportar-reportes">
            <div class="form-group">
                <label>Ver año:</label>
                <div class="input-group">
                    <input type="number" name="anio" class="form-control" value="<?= htmlspecialchars($anio_seleccionado) ?>" min="2020" max="<?= date('Y') ?>">
                    <span class="input-group-btn">
                        <button type="submit" class="btn btn-default btn-flat">Filtrar</button>
                    </span>
                </div>
            </div>
        </form>

        <h4 style="margin-top: 10px; margin-bottom: 20px;">Mostrando Reportes para el Año <strong><?= htmlspecialchars($anio_seleccionado) ?></strong></h4>

        <div class="table-responsive clear">
            <table class="table table-bordered table-striped dt-responsive" width="100%">
                <thead class="bg-primary text-white">
                    <tr>
                        <th>Mes</th>
                        <th>Consultorio</th>
                        <th>Completadas</th>
                        <th>Canceladas</th>
                        <th>Total</th>
                        <th>Generado el</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(!empty($reportes_guardados)): ?>
                    <?php foreach($reportes_guardados as $reporte): ?>
                        <tr>
                            <td><strong><?= $meses_espanol[(int)$reporte['mes']] ?? 'Desconocido' ?></strong></td>
                            <td><?= htmlspecialchars($reporte['nombre_consultorio']) ?></td>
                            <td><span class="badge bg-green"><?= $reporte['citas_completadas'] ?></span></td>
                            <td><span class="badge bg-red"><?= $reporte['citas_canceladas'] ?></span></td>
                            <td><strong><?= $reporte['total_citas'] ?></strong></td>
                            <td><?= date("d/m/Y - H:i", strtotime($reporte['generado_en'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                            No hay reportes generados para este año.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

</section>

<?php ob_start(); ?>
<script>
$(document).ready(function() {

    // =========================
    // EXPORTAR POR RANGO
    // =========================
    $('#btn-exportar-rango').on('click', function() {

        var fd  = $('#export-fecha-desde').val();
        var fh  = $('#export-fecha-hasta').val();
        var idc = $('#export-id-consultorio').val();

        if (!fd || !fh) {
            Swal.fire('Atención', 'Seleccione un rango de fechas válido.', 'warning');
            return;
        }

        var urlDescarga = BASE_URL + "index.php?url=exportar-reportes&action=exportar_excel&fecha_desde=" + fd + "&fecha_hasta=" + fh;

        if (idc) {
            urlDescarga += "&id_consultorio=" + idc;
        }

        // Usamos location.href en lugar de window.open para evitar bloqueos de pop-ups
        window.location.href = urlDescarga;
    });

    // =========================
    // EXPORTAR MENSUAL
    // =========================
    $('#btn-descargar-mensual').on('click', function() {

        var mes = $('#mes_anio').val();

        if (!mes) {
            Swal.fire('Atención', 'Seleccione un mes para descargar.', 'warning');
            return;
        }

        var urlDescarga = BASE_URL + "index.php?url=exportar-reportes&action=exportar_excel&mes=" + mes;

        // Descarga directa sin abrir pestañas basura
        window.location.href = urlDescarga;
    });

    // =========================
    // DATATABLE
    // =========================
    try {
        $('.dt-responsive').DataTable({
            language: {
                url: BASE_URL + "Vistas/plugins/datatables/Spanish.json"
            },
            order: [[0, "desc"], [1, "asc"]], // Ordenar por mes y luego por consultorio
            responsive: true
        });
    } catch (err) {
        console.warn("Tabla no inicializada:", err);
    }

});
</script>
<?php 
global $scriptDinamico; 
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>