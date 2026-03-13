<?php

// 1. SEGURIDAD DE ROL
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. INSTANCIACIÓN DE CONTROLADORES Y OBTENCIÓN DE DATOS
$reportesControlador = new ReportesC();

$fecha_desde = filter_input(INPUT_GET, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS) ?: date('Y-m-01');
$fecha_hasta = filter_input(INPUT_GET, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS) ?: date('Y-m-t');
$id_consultorio = filter_input(INPUT_GET, 'id_consultorio', FILTER_VALIDATE_INT) ?: null;

$datos_reportes = $reportesControlador->obtenerDatosCompletosReporte($fecha_desde, $fecha_hasta, $id_consultorio);

// 3. LISTA DE CONSULTORIOS (Solo para Admin)
$consultorios = ($_SESSION['rol'] === 'Administrador') ? $reportesControlador->ObtenerListaConsultoriosC() : [];

// Construcción de URL para Exportación
$url_export = BASE_URL . "index.php?url=exportar-reportes&action=exportar_excel&fecha_desde=" . urlencode($fecha_desde) . "&fecha_hasta=" . urlencode($fecha_hasta);
if (!empty($id_consultorio)) {
    $url_export .= "&id_consultorio=" . urlencode($id_consultorio);
}
?>

<section class="content-header">
    <h1>Reportes y Estadísticas</h1>
    <?php if($_SESSION['rol'] === 'Secretario'): ?>
        <small>Mostrando datos únicamente de: <strong><?= htmlspecialchars($_SESSION['nombre_consultorio'] ?? 'Mi Consultorio') ?></strong></small>
    <?php else: ?>
        <small>Visión general de la clínica o por sede</small>
    <?php endif; ?>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Reportes</li>
    </ol>
</section>

<section class="content">

    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-filter"></i> Filtros del Reporte</h3>
            <div class="box-tools pull-right">
                <a href="<?= $url_export ?>" class="btn btn-success btn-sm btn-flat">
                    <i class="fa fa-file-excel-o"></i> Exportar a Excel
                </a>
            </div>
        </div>
        
        <div class="box-body bg-gray-light">
            <form method="GET" class="form-inline" action="<?= BASE_URL ?>index.php">
                <input type="hidden" name="url" value="reportes">
                
                <?php if($_SESSION['rol'] === 'Administrador'): ?>
                <div class="form-group" style="margin-right: 15px;">
                    <label style="margin-right: 5px;">Sede:</label>
                    <select name="id_consultorio" id="id_consultorio" class="form-control">
                        <option value="">-- Todas las Sedes --</option>
                        <?php if(!empty($consultorios)): foreach($consultorios as $c):
                            $selected = ($id_consultorio == $c['id']) ? 'selected' : ''; ?>
                            <option value="<?= $c['id'] ?>" <?= $selected ?>><?= htmlspecialchars($c['nombre']) ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="form-group" style="margin-right: 15px;">
                    <label style="margin-right: 5px;">Desde:</label>
                    <input type="date" name="fecha_desde" id="fecha_desde" class="form-control" value="<?= htmlspecialchars($fecha_desde) ?>" required>
                </div>
                
                <div class="form-group" style="margin-right: 15px;">
                    <label style="margin-right: 5px;">Hasta:</label>
                    <input type="date" name="fecha_hasta" id="fecha_hasta" class="form-control" value="<?= htmlspecialchars($fecha_hasta) ?>" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-search"></i> Aplicar Filtros</button>
                <a href="<?= BASE_URL ?>index.php?url=reportes" class="btn btn-default btn-flat">Limpiar</a>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-aqua shadow-sm">
                <div class="inner">
                    <h3><?= $datos_reportes['widgets']['total_citas'] ?? 0 ?></h3>
                    <p>Citas Totales</p>
                </div>
                <div class="icon"><i class="fa fa-calendar"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-green shadow-sm">
                <div class="inner">
                    <h3><?= $datos_reportes['widgets']['citas_completadas'] ?? 0 ?></h3>
                    <p>Citas Completadas</p>
                </div>
                <div class="icon"><i class="fa fa-check"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-red shadow-sm">
                <div class="inner">
                    <h3><?= $datos_reportes['widgets']['citas_canceladas'] ?? 0 ?></h3>
                    <p>Citas Canceladas</p>
                </div>
                <div class="icon"><i class="fa fa-times"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-yellow shadow-sm">
                <div class="inner">
                    <h3><?= $datos_reportes['widgets']['tasa_cancelacion'] ?? 0 ?>%</h3>
                    <p>Tasa de Cancelación</p>
                </div>
                <div class="icon"><i class="fa fa-line-chart"></i></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="box box-success shadow-sm">
                <div class="box-header with-border"><h3 class="box-title">Flujo de Pacientes por Mes</h3></div>
                <div class="box-body"><canvas id="grafFlujoPacientes" style="height: 250px;"></canvas></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="box box-info shadow-sm">
                <div class="box-header with-border"><h3 class="box-title">Pacientes Nuevos vs Recurrentes</h3></div>
                <div class="box-body"><canvas id="grafPacientesNuevos" style="height: 250px;"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="box box-info shadow-sm">
                <div class="box-header with-border"><h3 class="box-title">Análisis Detallado de Pacientes</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped dt-responsive" width="100%">
                        <thead class="bg-info text-white">
                            <tr>
                                <th>Paciente (ID)</th>
                                <th>Visitas Completadas</th>
                                <th>Citas Canceladas</th>
                                <th>Tasa de Cancelación (%)</th>
                                <th>Tratamiento Frecuente</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($datos_reportes['analisis_pacientes'])): foreach($datos_reportes['analisis_pacientes'] as $p): ?>
                                <tr>
                                    <td>
                                        <a href="#" class="link-perfil-paciente font-weight-bold" data-id-paciente="<?= $p['id_paciente'] ?>">
                                            <?= htmlspecialchars($p['paciente']) ?>
                                        </a> 
                                        <span class="text-muted">(ID: <?= $p['id_paciente'] ?>)</span>
                                    </td>
                                    <td><span class="badge bg-green"><?= $p['visitas_completadas'] ?></span></td>
                                    <td><span class="badge bg-red"><?= $p['citas_canceladas'] ?></span></td>
                                    <td>
                                        <?php $color = ($p['tasa_cancelacion'] > 30) ? 'bg-red' : 'bg-green'; ?>
                                        <span class="badge <?= $color ?>"><?= round($p['tasa_cancelacion'], 1) ?>%</span>
                                    </td>
                                    <td><?= htmlspecialchars($p['tratamiento_frecuente'] ?? 'N/A') ?></td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="5" class="text-center text-muted">No hay datos de pacientes para el período seleccionado.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="box shadow-sm">
                <div class="box-header with-border"><h3 class="box-title">Doctores con más Bloqueos</h3></div>
                <div class="box-body no-padding">
                    <table class="table table-striped">
                        <tr><th>Doctor</th><th>Total Bloqueos</th></tr>
                        <?php if(!empty($datos_reportes['bloqueos_doctores'])): foreach($datos_reportes['bloqueos_doctores'] as $b): ?>
                            <tr>
                                <td><?= htmlspecialchars($b['doctor']) ?></td>
                                <td><span class="badge bg-purple"><?= $b['total'] ?></span></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="2" class="text-center text-muted">No hay datos registrados en este período.</td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box shadow-sm">
                <div class="box-header with-border"><h3 class="box-title">Horarios con más Cancelaciones</h3></div>
                <div class="box-body no-padding">
                    <table class="table table-striped">
                        <tr><th>Rango Horario</th><th>Cancelaciones</th></tr>
                        <?php if(!empty($datos_reportes['horarios_cancel'])): foreach($datos_reportes['horarios_cancel'] as $h): ?>
                            <tr>
                                <td><?= str_pad($h['hora'], 2, '0', STR_PAD_LEFT) ?>:00 - <?= str_pad($h['hora']+1, 2, '0', STR_PAD_LEFT) ?>:00</td>
                                <td><span class="badge bg-orange"><?= $h['total'] ?></span></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="2" class="text-center text-muted">No hay datos registrados en este período.</td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>

</section>

<div class="modal fade" id="modal-perfil-paciente">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                <h4 class="modal-title">Perfil Analítico del Paciente: <strong id="perfil-nombre-paciente"></strong></h4>
            </div>
            <div class="modal-body bg-gray-light" id="perfil-modal-body">
                <p class="text-center text-muted" style="padding: 40px 0;"><i class="fa fa-spinner fa-spin fa-3x fa-fw"></i><br>Cargando datos...</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
$(document).ready(function() {
    
    $('.dt-responsive').DataTable({
        "language": { "url": BASE_URL + "Vistas/plugins/datatables/Spanish.json" },
        "responsive": true,
        "autoWidth": false,
        "order": []
    });

    // --- GRÁFICOS ---
    var flujoData = <?= json_encode($datos_reportes['grafico_flujo_pacientes'] ?? ['labels'=>[], 'data'=>[]]) ?>;
    if(flujoData.labels.length > 0){
        new Chart(document.getElementById('grafFlujoPacientes').getContext('2d'), {
            type:'line',
            data: {
                labels: flujoData.labels,
                datasets: [{
                    label: 'Visitas Mensuales',
                    data: flujoData.data,
                    backgroundColor: 'rgba(60,141,188,0.2)',
                    borderColor: 'rgba(60,141,188,1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.1
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
        });
    }

    var pieData = <?= json_encode($datos_reportes['grafico_pie_pacientes'] ?? ['labels'=>[], 'data'=>[]]) ?>;
    if(pieData.data && (pieData.data[0] > 0 || pieData.data[1] > 0)){
        new Chart(document.getElementById('grafPacientesNuevos').getContext('2d'), {
            type:'doughnut',
            data: {
                labels: pieData.labels,
                datasets: [{
                    data: pieData.data,
                    backgroundColor: ['#00a65a','#f39c12']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    // --- MODAL PERFIL PACIENTE AJAX ---
    $('.dt-responsive').on('click', '.link-perfil-paciente', function(e){
        e.preventDefault();
        var idPaciente = $(this).data('id-paciente');
        var modal = $('#modal-perfil-paciente');
        var modalBody = $('#perfil-modal-body');
        
        modal.modal('show');
        modalBody.html('<p class="text-center text-muted" style="padding:40px 0;"><i class="fa fa-spinner fa-spin fa-3x fa-fw"></i><br>Procesando analítica...</p>');

        $.post(BASE_URL + 'Ajax/reportesA.php', {
            action: 'obtener_perfil_paciente',
            id_paciente: idPaciente,
            desde: $('#fecha_desde').val(),
            hasta: $('#fecha_hasta').val()
        }).done(function(r) {
            if(typeof r === 'string') r = JSON.parse(r);

            if(r.success){
                var p = r.datos;
                var html = `
                <div class="row">
                    <div class="col-md-4">
                        <div class="box box-solid shadow-sm">
                            <div class="box-header with-border"><h4 class="box-title">Datos Personales</h4></div>
                            <div class="box-body no-padding">
                                <ul class="list-group list-group-unbordered" style="margin-bottom:0;">
                                    <li class="list-group-item" style="padding-left:15px; padding-right:15px;"><strong>ID Sistema:</strong> <span class="pull-right">${p.info_basica.id}</span></li>
                                    <li class="list-group-item" style="padding-left:15px; padding-right:15px;"><strong>Email:</strong> <span class="pull-right">${p.info_basica.correo || 'N/A'}</span></li>
                                    <li class="list-group-item" style="padding-left:15px; padding-right:15px;"><strong>Teléfono:</strong> <span class="pull-right">${p.info_basica.telefono || 'N/A'}</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h4 style="margin-top:0;">Resumen de Actividad <small>(en período)</small></h4>
                        <div class="row">
                            <div class="col-sm-4"><div class="info-box bg-aqua shadow-sm"><span class="info-box-icon"><i class="fa fa-calendar"></i></span><div class="info-box-content"><span class="info-box-text">Total Citas</span><span class="info-box-number">${p.resumen_actividad.total_citas||0}</span></div></div></div>
                            <div class="col-sm-4"><div class="info-box bg-green shadow-sm"><span class="info-box-icon"><i class="fa fa-check"></i></span><div class="info-box-content"><span class="info-box-text">Completadas</span><span class="info-box-number">${p.resumen_actividad.completadas||0}</span></div></div></div>
                            <div class="col-sm-4"><div class="info-box bg-red shadow-sm"><span class="info-box-icon"><i class="fa fa-times"></i></span><div class="info-box-content"><span class="info-box-text">Canceladas</span><span class="info-box-number">${p.resumen_actividad.canceladas||0}</span></div></div></div>
                        </div>
                    </div>
                </div>`;

                html += `
                <div class="row" style="margin-top:10px;">
                    <div class="col-md-6">
                        <div class="box box-solid shadow-sm">
                            <div class="box-header with-border"><h4 class="box-title">Doctores Frecuentes</h4></div>
                            <div class="box-body no-padding" style="max-height:200px; overflow-y:auto;">
                                <ul class="list-group" style="margin-bottom:0;">`;
                (p.doctores_frecuentes.length > 0) ? p.doctores_frecuentes.forEach(d => { html += `<li class="list-group-item" style="border-radius:0; border-left:0; border-right:0;">${d.doctor}<span class="badge bg-blue pull-right">${d.total}</span></li>`; }) : html += `<li class="list-group-item text-muted">Sin datos.</li>`;
                html += `</ul></div></div></div>
                    <div class="col-md-6">
                        <div class="box box-solid shadow-sm">
                            <div class="box-header with-border"><h4 class="box-title">Tratamientos Recibidos</h4></div>
                            <div class="box-body no-padding" style="max-height:200px; overflow-y:auto;">
                                <ul class="list-group" style="margin-bottom:0;">`;
                (p.tratamientos_frecuentes.length > 0) ? p.tratamientos_frecuentes.forEach(t => { html += `<li class="list-group-item" style="border-radius:0; border-left:0; border-right:0;">${t.tratamiento}<span class="badge bg-yellow pull-right">${t.total}</span></li>`; }) : html += `<li class="list-group-item text-muted">Sin datos.</li>`;
                html += `</ul></div></div></div></div>`;

                html += `
                <div class="box box-solid shadow-sm" style="margin-top:10px;">
                    <div class="box-header with-border"><h4 class="box-title">Historial Completo en el Período</h4></div>
                    <div class="box-body table-responsive" style="max-height:250px; overflow-y:auto;">
                        <table class="table table-condensed table-bordered table-striped" style="margin-bottom:0;">
                            <thead class="bg-gray"><tr><th>Fecha</th><th>Motivo</th><th>Doctor</th><th>Estado</th></tr></thead>
                            <tbody>`;
                (p.historial_reciente.length > 0) ? p.historial_reciente.forEach(c => {
                    let fechaObj = new Date(c.fecha + 'T00:00:00'); 
                    let fechaLocal = fechaObj.toLocaleDateString('es-ES');
                    
                    let estadoLabel = 'label-default';
                    if(c.estado === 'Completada') estadoLabel = 'label-success';
                    if(c.estado === 'Cancelada') estadoLabel = 'label-danger';
                    if(c.estado === 'Pendiente') estadoLabel = 'label-warning';

                    html += `<tr><td>${fechaLocal}</td><td>${c.motivo}</td><td>${c.doctor}</td><td><span class="label ${estadoLabel}">${c.estado}</span></td></tr>`;
                }) : html += `<tr><td colspan="4" class="text-center text-muted">Sin historial en este período.</td></tr>`;
                html += `</tbody></table></div></div>`;

                $('#perfil-nombre-paciente').text(p.info_basica.nyaP);
                modalBody.html(html);

            } else { 
                modalBody.html('<div class="alert alert-danger" style="margin:20px;">' + (r.error || 'Error al cargar el perfil') + '</div>'); 
            }
        }).fail(() => modalBody.html('<div class="alert alert-danger" style="margin:20px;">Error de comunicación con el servidor.</div>'));
    });
});
</script>
<?php 
global $scriptDinamico;
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>