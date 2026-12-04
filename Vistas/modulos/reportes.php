<?php
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

$reportesControlador = new ReportesC();

$fecha_desde = $_REQUEST['fecha_desde'] ?? date('Y-m-01');
$fecha_hasta = $_REQUEST['fecha_hasta'] ?? date('Y-m-t');
$id_consultorio = empty($_REQUEST['id_consultorio']) ? null : (int) $_REQUEST['id_consultorio'];

$datos = $reportesControlador->obtenerDatosCompletosReporte($fecha_desde, $fecha_hasta, $id_consultorio) ?? [];
$kpis  = $datos['kpis_personalizados'] ?? [];

$consultorios = ($_SESSION['rol'] === 'Administrador')
    ? $reportesControlador->ObtenerListaConsultoriosC()
    : [];

// ---------- Datos de ranking / widgets ----------
$ranking         = $datos['eficiencia_doctores'] ?? [];
$pacientes       = $datos['ranking_pacientes'] ?? [];
$w               = $datos['widgets'] ?? [];

// Incluye 'ids' para poder resolver el click de cada barra en el gráfico
$consultorioData = !empty($datos['grafico_eficiencia_consultorios']['data'])
    ? $datos['grafico_eficiencia_consultorios']
    : ['labels' => [], 'data' => [], 'ids' => []];

$flujoData       = !empty($datos['grafico_flujo_pacientes']['data'])
    ? $datos['grafico_flujo_pacientes']
    : ['labels' => [], 'data' => []];

// ---------- Datos nuevos ----------
$tasaAusentismo    = $datos['tasa_ausentismo']              ?? [];
$ausentismoPorDia  = $datos['ausentismo_por_dia_semana']    ?? [];
$esperaSala        = $datos['tiempo_espera_sala']           ?? [];
$mixCobertura      = $datos['mix_cobertura']                ?? [];
$ocupacionAgenda   = $datos['ocupacion_agenda']             ?? ['doctores' => [], 'global' => []];
$medicamentos      = $datos['medicamentos_mas_recetados']   ?? [];

// ---------- Transformaciones a estructura {labels, data} para iframes ----------

// Ausentismo por año
$ausentismoAnioChart = [
    'labels' => array_map(fn($r) => (string) $r['anio'], $tasaAusentismo),
    'data'   => array_map(fn($r) => (float) $r['tasa_ausentismo_pct'], $tasaAusentismo),
];

// Ausentismo por día de semana
$ausentismoDiaChart = [
    'labels' => array_map(fn($r) => $r['dia_nombre'], $ausentismoPorDia),
    'data'   => array_map(fn($r) => (float) $r['tasa_ausentismo_pct'], $ausentismoPorDia),
];

// Tiempo de espera: dos series (promedio + P90)
$esperaChart = [
    'labels'   => array_map(fn($r) => (string) $r['anio'], $esperaSala),
    'promedio' => array_map(fn($r) => (float) $r['espera_promedio'], $esperaSala),
    'p90'      => array_map(fn($r) => (int) $r['espera_p90'], $esperaSala),
];

// Mix de cobertura: usamos el año más reciente
$mixChart = ['labels' => [], 'data' => [], 'anio' => null];
if (!empty($mixCobertura[0]['detalle'])) {
    $mixChart['anio'] = (int) $mixCobertura[0]['anio'];
    foreach ($mixCobertura[0]['detalle'] as $item) {
        $mixChart['labels'][] = (string) $item['cobertura'];
        $mixChart['data'][]   = (int) $item['citas'];
    }
}

// Ocupación de agenda por doctor
$ocupacionChart = [
    'labels' => array_map(fn($d) => $d['doctor'], $ocupacionAgenda['doctores'] ?? []),
    'data'   => array_map(fn($d) => (float) $d['ocupacion_pct'], $ocupacionAgenda['doctores'] ?? []),
];
$ocupacionGlobal = $ocupacionAgenda['global'] ?? ['ocupacion_pct' => 0];


// =========================================================================================
// FUNCIÓN CÁPSULA (iframe aislado con Chart.js)
// Tipos: bar | line | line-multi | doughnut
// Opciones: etiqueta, colorBg, colorBorde, maxY, permitirCero, onClickTratamientos
// =========================================================================================
function generarCapsulaGrafico($tipo, $datos, $titulo, array $opciones = [])
{
    $json         = json_encode($datos, JSON_UNESCAPED_UNICODE);
    $colorBg      = $opciones['colorBg']    ?? 'rgba(23, 162, 184, 0.7)';
    $colorBorde   = $opciones['colorBorde'] ?? '#17a2b8';
    $maxY         = isset($opciones['maxY']) ? (int) $opciones['maxY'] : null;
    $permitirCero = (bool) ($opciones['permitirCero'] ?? false);

    // Handler opcional de click (solo aplica al tipo 'bar')
    $onClickJS = '';
    if (!empty($opciones['onClickTratamientos'])) {
        $onClickJS = ", onClick: function(evt, els, chart) {
            if (els.length > 0) {
                const idx = els[0].index;
                const idCons = d.ids && d.ids[idx] ? d.ids[idx] : null;
                if (idCons && window.parent && window.parent.abrirTratamientosConsultorio) {
                    window.parent.abrirTratamientosConsultorio(idCons);
                }
            }
        }";
    }

    $maxYClause = $maxY !== null ? ", max: $maxY" : '';

    $configJS = '';
    if ($tipo === 'bar') {
        $configJS = "{
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: [{
                    label: '{$opciones['etiqueta']}',
                    data: d.data,
                    backgroundColor: '$colorBg',
                    borderColor: '$colorBorde',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: { y: { beginAtZero: true{$maxYClause} } }
                {$onClickJS}
            }
        }";
    } elseif ($tipo === 'line') {
        $configJS = "{
            type: 'line',
            data: {
                labels: d.labels,
                datasets: [{
                    label: '{$opciones['etiqueta']}',
                    data: d.data,
                    borderColor: '$colorBorde',
                    backgroundColor: '$colorBg',
                    fill: true, tension: 0.3
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        }";
    } elseif ($tipo === 'line-multi') {
        $configJS = "{
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Espera promedio (min)',
                        data: d.promedio,
                        backgroundColor: 'rgba(23, 162, 184, 0.7)',
                        borderColor: '#17a2b8',
                        borderWidth: 1,
                        yAxisID: 'y'
                    },
                    {
                        type: 'line',
                        label: 'Espera P90 (min)',
                        data: d.p90,
                        borderColor: '#dc3545',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        fill: false, tension: 0.2, borderWidth: 2,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } }
            }
        }";
    } elseif ($tipo === 'doughnut') {
        $configJS = "{
            type: 'doughnut',
            data: {
                labels: d.labels,
                datasets: [{
                    data: d.data,
                    backgroundColor: [
                        '#17a2b8', '#ffc107', '#28a745', '#dc3545',
                        '#6f42c1', '#fd7e14', '#20c997', '#6c757d',
                        '#e83e8c', '#343a40'
                    ]
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'right' } }
            }
        }";
    }

    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <style>
            body, html { margin: 0; padding: 0; height: 100%; overflow: hidden; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; }
            .alerta { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: #856404; background-color: #fff3cd; border: 1px dashed #ffeeba; border-radius: 5px; padding: 20px; text-align: center; box-sizing: border-box; }
            .alerta h4 { margin: 0 0 10px 0; font-size: 16px; }
            .alerta p { margin: 0; font-size: 13px; }
        </style>
    </head>
    <body>
        <canvas id="miCanvas" style="display:none;"></canvas>
        <div id="miAlerta" class="alerta" style="display:none;">
            <h4>⚠️ Sin datos para: ' . htmlspecialchars($titulo) . '</h4>
            <p>No hay registros en el rango de fechas seleccionado.</p>
        </div>
        <script>
            const d = ' . $json . ';
            const suma = (d && d.data) ? d.data.reduce((a, b) => a + Number(b || 0), 0) : 0;
            const hayDatos = d && (
                (Array.isArray(d.data) && d.data.length > 0) ||
                (Array.isArray(d.promedio) && d.promedio.length > 0)
            );
            const mostrar = hayDatos && (' . ($permitirCero ? 'true' : 'false') . ' || suma > 0);
            if (mostrar) {
                document.getElementById("miCanvas").style.display = "block";
                new Chart(document.getElementById("miCanvas").getContext("2d"), ' . $configJS . ');
            } else {
                document.getElementById("miAlerta").style.display = "flex";
            }
        </script>
    </body>
    </html>';

    return htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
}
?>

<style>
    /* ==================== ESTILOS PROFESIONALES ==================== */
    .report-container { background: #f5f5f5; padding-bottom: 40px; }
    .stat-box { border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.3s ease; border: none; }
    .stat-box:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
    .rank-item { padding: 15px; border-left: 4px solid #00a65a; background: white; margin-bottom: 10px; border-radius: 4px; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
    .rank-item:hover { background: #f9f9f9; box-shadow: 0 2px 6px rgba(0,0,0,0.1); transform: translateX(5px); }
    .rank-item.top1 { border-left-color: #ffc107; background: linear-gradient(90deg, rgba(255,193,7,0.1), transparent); }
    .rank-item.top2 { border-left-color: #17a2b8; background: linear-gradient(90deg, rgba(23,162,184,0.1), transparent); }
    .rank-item.top3 { border-left-color: #28a745; background: linear-gradient(90deg, rgba(40,167,69,0.1), transparent); }
    .rank-header { font-weight: bold; display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px; }
    .rank-value { background: #17a2b8; color: white; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; }
    .rank-item.top1 .rank-value { background: #ffc107; color: #333; }
    .rank-item.top2 .rank-value { background: #17a2b8; color: white; }
    .filter-box { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-top: 4px solid #17a2b8; }
    .filter-box form { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    .filter-box input, .filter-box select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 13px; background: white; }
    .filter-box .btn-primary { padding: 8px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: bold; background: #17a2b8; color: white; transition: all 0.3s ease; }
    .filter-box .btn-primary:hover { background: #138496; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
    .chart-container { position: relative; height: 350px; width: 100%; margin-bottom: 20px; background: white; border-radius: 4px; padding: 10px; }
    .box { box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-top: 4px solid #17a2b8; }
    .box.box-success { border-top-color: #28a745; }
    .box.box-warning { border-top-color: #ffc107; }
    .box.box-info { border-top-color: #17a2b8; }
    .box.box-danger { border-top-color: #dc3545; }
    .treatments-table { width: 100%; border-collapse: collapse; }
    .treatments-table th { background: #f5f5f5; padding: 12px; text-align: left; font-weight: bold; border-bottom: 2px solid #ddd; font-size: 13px; }
    .treatments-table td { padding: 12px; border-bottom: 1px solid #eee; font-size: 13px; }
    .treatments-table tbody tr:hover { background: #f9f9f9; }
    .modal-lg { max-width: 900px; }
    .modal-body { max-height: 75vh; overflow-y: auto; }
    .empty-state { text-align: center; padding: 40px 20px; color: #999; }
    .empty-state i { font-size: 48px; margin-bottom: 15px; opacity: 0.5; }
    .badge { display: inline-block; padding: 4px 10px; border-radius: 3px; font-size: 11px; font-weight: bold; margin-right: 5px; }
    .badge-success { background: #d4edda; color: #155724; }
    .badge-danger { background: #f8d7da; color: #721c24; }
    .badge-warning { background: #fff3cd; color: #856404; }
    .badge-info { background: #d1ecf1; color: #0c5460; }
    .box-header.with-border { border-bottom: 1px solid #f4f4f4; }
    .box-title { font-size: 16px; font-weight: 600; }
    .content-header h1 { font-size: 32px; font-weight: 300; margin: 0; padding: 20px 0; color: #333; }
</style>

<section class="content-header">
    <h1><i class="fa fa-chart-line"></i> Dashboard de Reportes</h1>
    <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Reportes</li>
    </ol>
</section>

<section class="content report-container">

    <!-- ==================== FILTROS ==================== -->
    <div class="alert alert-info" style="margin-bottom: 20px; border-radius: 5px;">
        <i class="fa fa-info-circle"></i> Mostrando datos desde el <b><?= date('d/m/Y', strtotime($fecha_desde)) ?></b> hasta el <b><?= date('d/m/Y', strtotime($fecha_hasta)) ?></b>
    </div>

    <div class="filter-box">
        <form method="GET" action="">
            <input type="hidden" name="url" value="reportes">

            <?php if ($_SESSION['rol'] === 'Administrador'): ?>
                <select name="id_consultorio" class="form-control" style="max-width: 300px;">
                    <option value="">📍 Todas las sedes</option>
                    <?php foreach ($consultorios as $c): ?>
                        <option value="<?= htmlspecialchars($c['id']) ?>" <?= ($id_consultorio == $c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <input type="date" name="fecha_desde" value="<?= htmlspecialchars($fecha_desde) ?>" class="form-control" style="max-width: 150px;">
            <span style="color: #999; margin: 0 5px; font-weight: 600;">hasta</span>
            <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($fecha_hasta) ?>" class="form-control" style="max-width: 150px;">

            <button type="submit" class="btn btn-primary">
                <i class="fa fa-filter"></i> Filtrar
            </button>
        </form>
    </div>

    <!-- ==================== WIDGETS BÁSICOS ==================== -->
    <div class="row">
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="small-box stat-box bg-aqua">
                <div class="inner">
                    <h3><?= htmlspecialchars($w['total_citas'] ?? 0) ?></h3>
                    <p><i class="fa fa-calendar"></i> Total de Citas</p>
                </div>
                <div class="icon"><i class="fa fa-calendar-check-o"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="small-box stat-box bg-green">
                <div class="inner">
                    <h3><?= htmlspecialchars($w['citas_completadas'] ?? 0) ?></h3>
                    <p><i class="fa fa-check"></i> Completadas</p>
                </div>
                <div class="icon"><i class="fa fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="small-box stat-box bg-red">
                <div class="inner">
                    <h3><?= htmlspecialchars($w['citas_canceladas'] ?? 0) ?></h3>
                    <p><i class="fa fa-times"></i> Canceladas</p>
                </div>
                <div class="icon"><i class="fa fa-times-circle"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="small-box stat-box bg-yellow">
                <div class="inner">
                    <h3><?= number_format($w['tasa_cancelacion'] ?? 0, 1) ?>%</h3>
                    <p><i class="fa fa-warning"></i> Tasa Cancelación</p>
                </div>
                <div class="icon"><i class="fa fa-exclamation-triangle"></i></div>
            </div>
        </div>
    </div>

    <!-- ==================== MÉTRICAS PERSONALIZADAS ==================== -->
    <div class="row" style="margin-top: 30px;">
        <div class="col-md-12">
            <h4 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #17a2b8; padding-bottom: 10px;">
                <i class="fa fa-star"></i> Métricas Personalizadas
            </h4>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="small-box stat-box" style="background: linear-gradient(135deg, #4a90e2, #357abd); color: white;">
                <div class="inner">
                    <h3><?= number_format($kpis['eficiencia_promedio_doctores'] ?? 0, 1) ?>%</h3>
                    <p><i class="fa fa-heartbeat"></i> Eficiencia Promedio</p>
                </div>
                <div class="icon"><i class="fa fa-star"></i></div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="small-box stat-box" style="background: linear-gradient(135deg, #1abc9c, #16a085); color: white;">
                <div class="inner">
                    <h3><?= number_format($kpis['ocupacion_agenda_pct'] ?? 0, 1) ?>%</h3>
                    <p><i class="fa fa-tasks"></i> Ocupación de Agenda</p>
                </div>
                <div class="icon"><i class="fa fa-calendar-check-o"></i></div>
            </div>
        </div>

        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="small-box stat-box" style="background: linear-gradient(135deg, #c0392b, #a93226); color: white;">
                <div class="inner">
                    <h3 style="font-size: 20px; margin-top: 15px;"><?= htmlspecialchars(substr($kpis['doctor_mas_eficiente'] ?? 'N/A', 0, 20)) ?></h3>
                    <p><i class="fa fa-user-md"></i> Doctor Top</p>
                </div>
                <div class="icon"><i class="fa fa-award"></i></div>
                <span style="font-size: 11px; color: rgba(255,255,255,0.8); display: block; margin-top: 5px; padding: 0 10px;">
                    Eficiencia: <?= number_format($kpis['eficiencia_doctor_top'] ?? 0, 1) ?>%
                </span>
            </div>
        </div>
    </div>

    <!-- ==================== NUEVAS MÉTRICAS ==================== -->
    <div class="row" style="margin-top: 20px;">
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="small-box stat-box" style="background: linear-gradient(135deg, #e67e22, #d35400); color: white;">
                <div class="inner">
                    <h3><?= number_format($kpis['tasa_ausentismo'] ?? 0, 1) ?>%</h3>
                    <p><i class="fa fa-user-times"></i> Tasa de Ausentismo</p>
                </div>
                <div class="icon"><i class="fa fa-user-slash"></i></div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="small-box stat-box" style="background: linear-gradient(135deg, #8e44ad, #6f42c1); color: white;">
                <div class="inner">
                    <h3><?= number_format($kpis['espera_promedio_min'] ?? 0, 1) ?> min</h3>
                    <p><i class="fa fa-clock-o"></i> Espera Promedio en Sala</p>
                </div>
                <div class="icon"><i class="fa fa-hourglass-half"></i></div>
                <span style="font-size: 11px; color: rgba(255,255,255,0.85); display: block; margin-top: 5px; padding: 0 10px;">
                    P90: <?= (int) ($kpis['espera_p90_min'] ?? 0) ?> min
                </span>
            </div>
        </div>

        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="small-box stat-box" style="background: linear-gradient(135deg, #34495e, #2c3e50); color: white;">
                <div class="inner">
                    <h3><?= number_format($kpis['pct_particular'] ?? 0, 1) ?>%</h3>
                    <p><i class="fa fa-money"></i> Citas Particulares</p>
                </div>
                <div class="icon"><i class="fa fa-credit-card"></i></div>
            </div>
        </div>
    </div>

    <!-- ==================== INFORMACIÓN ADICIONAL ==================== -->
    <div class="row" style="margin-top: 30px;">
        <div class="col-md-12">
            <div class="box box-widget" style="border-top: 4px solid #17a2b8; background: #f9f9f9; padding: 20px;">
                <div class="row">
                    <div class="col-md-6">
                        <div style="text-align: center; padding: 15px;">
                            <h4 style="color: #17a2b8; margin: 0 0 10px 0;">📊 Tasa de Completación</h4>
                            <div style="font-size: 24px; font-weight: bold; color: #333;">
                                <?= number_format($kpis['tasa_completacion'] ?? 0, 1) ?>%
                            </div>
                            <small style="color: #999;">Objetivo: ≥ 85%</small>
                        </div>
                    </div>
                    <div class="col-md-6" style="border-left: 1px solid #ddd;">
                        <div style="text-align: center; padding: 15px;">
                            <h4 style="color: #e67e22; margin: 0 0 10px 0;">⏳ Tasa de Ausentismo</h4>
                            <div style="font-size: 24px; font-weight: bold; color: #333;">
                                <?= number_format($kpis['tasa_ausentismo'] ?? 0, 1) ?>%
                            </div>
                            <small style="color: #999;">Objetivo: ≤ 10%</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== ESTADÍSTICAS DE PACIENTES ==================== -->
    <?php
        $totalCitasP = array_sum(array_column($pacientes, 'total_citas'));
        $totalAusP   = array_sum(array_column($pacientes, 'ausentes'));
        $totalCanP   = array_sum(array_column($pacientes, 'canceladas'));
        $totalCompP  = array_sum(array_column($pacientes, 'completadas'));

        $tasaAusP  = $totalCitasP > 0 ? round(($totalAusP / $totalCitasP) * 100, 1) : 0;
        $tasaCanP  = $totalCitasP > 0 ? round(($totalCanP / $totalCitasP) * 100, 1) : 0;
        $tasaCompP = $totalCitasP > 0 ? round(($totalCompP / $totalCitasP) * 100, 1) : 0;
    ?>
    <div class="row">
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="small-box stat-box bg-blue">
                <div class="inner"><h3><?= count($pacientes) ?></h3><p><i class="fa fa-users"></i> Pacientes Atendidos</p></div>
                <div class="icon"><i class="fa fa-users"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="small-box stat-box bg-green">
                <div class="inner"><h3><?= $tasaCompP ?>%</h3><p><i class="fa fa-check"></i> Asistencia</p></div>
                <div class="icon"><i class="fa fa-thumbs-up"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="small-box stat-box bg-yellow">
                <div class="inner"><h3><?= $tasaAusP ?>%</h3><p><i class="fa fa-user-times"></i> Ausencias</p></div>
                <div class="icon"><i class="fa fa-times"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="small-box stat-box bg-red">
                <div class="inner"><h3><?= $tasaCanP ?>%</h3><p><i class="fa fa-ban"></i> Cancelaciones</p></div>
                <div class="icon"><i class="fa fa-ban"></i></div>
            </div>
        </div>
    </div>

    <!-- ==================== RANKINGS ==================== -->
    <div class="row">
        <div class="col-md-6">
            <div class="box box-success" id="boxRanking" style="cursor: pointer;" onclick="abrirRankingCompleto('doctores')">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-trophy"></i> Ranking de Doctores</h3>
                    <div class="box-tools pull-right">
                        <span class="badge badge-success"><?= count($ranking) ?> Doctores</span>
                        <small style="display: block; margin-top: 8px; color: #999;">👆 Click para ver todos</small>
                    </div>
                </div>
                <div class="box-body">
                    <?php if (empty($ranking)): ?>
                        <div class="empty-state"><i class="fa fa-inbox"></i><p>No hay datos disponibles</p></div>
                    <?php else: ?>
                        <?php foreach (array_slice($ranking, 0, 3) as $index => $d): ?>
                            <div class="rank-item top<?= $index + 1 ?>">
                                <div class="rank-header">
                                    <span>
                                        <i class="fa fa-medal" style="margin-right: 8px; color: <?= $index === 0 ? '#ffc107' : ($index === 1 ? '#c0c0c0' : '#cd7f32') ?>"></i>
                                        <strong><?= htmlspecialchars($d['doctor']) ?></strong>
                                    </span>
                                    <span class="rank-value"><?= round($d['eficiencia'], 1) ?>%</span>
                                </div>
                                <small style="color: #999; display: block; margin-top: 5px;">
                                    📊 <?= htmlspecialchars($d['minutos_ocupados']) ?> min | 🏥 <?= htmlspecialchars($d['consultorio'] ?? 'N/A') ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="box box-warning" id="boxPacientes" style="cursor: pointer;" onclick="abrirRankingCompleto('pacientes')">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-users"></i> Pacientes Frecuentes</h3>
                    <div class="box-tools pull-right">
                        <span class="badge badge-warning"><?= count($pacientes) ?> Pacientes</span>
                        <small style="display: block; margin-top: 8px; color: #999;">👆 Click para ver todos</small>
                    </div>
                </div>
                <div class="box-body">
                    <?php if (empty($pacientes)): ?>
                        <div class="empty-state"><i class="fa fa-inbox"></i><p>No hay datos disponibles</p></div>
                    <?php else: ?>
                        <?php foreach (array_slice($pacientes, 0, 3) as $index => $p): ?>
                            <div class="rank-item">
                                <div class="rank-header">
                                    <span>
                                        <i class="fa fa-user-circle" style="margin-right: 8px;"></i>
                                        <strong><?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?></strong>
                                    </span>
                                    <span class="rank-value"><?= htmlspecialchars($p['total_citas']) ?> citas</span>
                                </div>
                                <small style="color: #999; display: block; margin-top: 5px;">
                                    ✅ <?= htmlspecialchars($p['completadas']) ?> | ❌ <?= htmlspecialchars($p['canceladas']) ?> | 🚫 <?= htmlspecialchars($p['ausentes']) ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== GRÁFICOS ==================== -->

    <!-- Eficiencia por consultorio con click handler -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-hospital-o"></i> Eficiencia por Consultorio</h3>
                    <div class="box-tools pull-right">
                        <small style="color: #999;">👆 Click en cada barra para ver tratamientos</small>
                    </div>
                </div>
                <div class="box-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('bar', $consultorioData, 'Eficiencia Consultorios', [
                        'etiqueta'            => 'Eficiencia (%)',
                        'maxY'                => 100,
                        'onClickTratamientos' => true,
                    ]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- Flujo de pacientes + Mix de cobertura -->
    <div class="row">
        <div class="col-md-6">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-line-chart"></i> Flujo de Pacientes</h3>
                </div>
                <div class="box-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('line', $flujoData, 'Flujo de Pacientes', [
                        'etiqueta'   => 'Pacientes Atendidos',
                        'colorBorde' => '#28a745',
                        'colorBg'    => 'rgba(40,167,69,0.1)',
                    ]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        <i class="fa fa-pie-chart"></i> Mix de Cobertura
                        <?php if ($mixChart['anio']): ?>
                            <small style="color: #999; font-weight: normal;">(<?= (int) $mixChart['anio'] ?>)</small>
                        <?php endif; ?>
                    </h3>
                </div>
                <div class="box-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('doughnut', $mixChart, 'Mix de Cobertura', ['permitirCero' => true]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- Ausentismo por año + Ausentismo por día -->
    <div class="row">
        <div class="col-md-6">
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-user-times"></i> Tasa de Ausentismo Anual</h3>
                </div>
                <div class="box-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('bar', $ausentismoAnioChart, 'Ausentismo Anual', [
                        'etiqueta'     => 'Ausentismo (%)',
                        'maxY'         => 100,
                        'colorBg'      => 'rgba(230, 126, 34, 0.7)',
                        'colorBorde'   => '#e67e22',
                        'permitirCero' => true,
                    ]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="box box-danger">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-calendar-times-o"></i> Ausentismo por Día</h3>
                </div>
                <div class="box-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('bar', $ausentismoDiaChart, 'Ausentismo por Día', [
                        'etiqueta'     => 'Ausentismo (%)',
                        'maxY'         => 100,
                        'colorBg'      => 'rgba(220, 53, 69, 0.7)',
                        'colorBorde'   => '#dc3545',
                        'permitirCero' => true,
                    ]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- Tiempo de espera + Ocupación agenda -->
    <div class="row">
        <div class="col-md-6">
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-clock-o"></i> Tiempo de Espera en Sala</h3>
                </div>
                <div class="box-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('line-multi', $esperaChart, 'Tiempo de Espera', ['permitirCero' => true]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-tasks"></i> Ocupación de Agenda por Doctor</h3>
                    <div class="box-tools pull-right">
                        <span class="badge badge-info">Global: <?= number_format($ocupacionGlobal['ocupacion_pct'] ?? 0, 1) ?>%</span>
                    </div>
                </div>
                <div class="box-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('bar', $ocupacionChart, 'Ocupación de Agenda', [
                        'etiqueta'     => 'Ocupación (%)',
                        'maxY'         => 100,
                        'colorBg'      => 'rgba(26, 188, 156, 0.7)',
                        'colorBorde'   => '#1abc9c',
                        'permitirCero' => true,
                    ]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- Top medicamentos más recetados (tabla + botón Ver más) -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-pills"></i> Medicamentos Más Recetados</h3>
                    <div class="box-tools pull-right">
                        <span class="badge badge-info">Top <?= count($medicamentos) ?></span>
                        <button type="button" class="btn btn-sm btn-default" style="margin-left: 8px;" onclick="abrirMedicamentosCompletos()">
                            <i class="fa fa-expand"></i> Ver más
                        </button>
                    </div>
                </div>
                <div class="box-body">
                    <?php if (empty($medicamentos)): ?>
                        <div class="empty-state"><i class="fa fa-inbox"></i><p>No hay recetas registradas en el período</p></div>
                    <?php else: ?>
                        <table class="treatments-table">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">#</th>
                                    <th>Medicamento</th>
                                    <th>Presentación</th>
                                    <th style="text-align: right;">Recetas</th>
                                    <th style="text-align: right;">Atenciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($medicamentos as $i => $m): ?>
                                    <tr>
                                        <td><strong><?= $i + 1 ?></strong></td>
                                        <td><?= htmlspecialchars($m['medicamento'] ?? 'Sin nombre') ?></td>
                                        <td><?= htmlspecialchars($m['presentacion'] ?: '—') ?></td>
                                        <td style="text-align: right;"><?= (int) $m['total_recetas'] ?></td>
                                        <td style="text-align: right;"><?= (int) $m['total_atenciones'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</section>

<!-- ==================== MODALES ==================== -->
<div class="modal fade" id="modalRankingDoctores">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #28a745, #20c997);">
                <button class="close" data-dismiss="modal" style="color: white;">&times;</button>
                <h4 class="modal-title" style="color: white;"><i class="fa fa-trophy"></i> Ranking Completo de Doctores</h4>
            </div>
            <div class="modal-body" id="bodyRankingDoctores"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalRankingPacientes">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #ffc107, #ff9800);">
                <button class="close" data-dismiss="modal" style="color: white;">&times;</button>
                <h4 class="modal-title" style="color: white;"><i class="fa fa-users"></i> Ranking Completo de Pacientes</h4>
            </div>
            <div class="modal-body" id="bodyRankingPacientes"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPerfilDoctor">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #17a2b8, #138496);">
                <button class="close" data-dismiss="modal" style="color: white;">&times;</button>
                <h4 class="modal-title" style="color: white;"><i class="fa fa-user-md"></i> Perfil del Doctor</h4>
            </div>
            <div class="modal-body" id="bodyPerfilDoctor"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPerfilPaciente">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #17a2b8, #138496);">
                <button class="close" data-dismiss="modal" style="color: white;">&times;</button>
                <h4 class="modal-title" style="color: white;"><i class="fa fa-user"></i> Perfil del Paciente</h4>
            </div>
            <div class="modal-body" id="bodyPerfilPaciente"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTratamientos">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #17a2b8, #138496);">
                <button class="close" data-dismiss="modal" style="color: white;">&times;</button>
                <h4 class="modal-title" style="color: white;"><i class="fa fa-pills"></i> Tratamientos por Consultorio</h4>
            </div>
            <div class="modal-body" id="bodyTratamientos"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMedicamentos">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #17a2b8, #138496);">
                <button class="close" data-dismiss="modal" style="color: white;">&times;</button>
                <h4 class="modal-title" style="color: white;"><i class="fa fa-pills"></i> Top Medicamentos Recetados</h4>
            </div>
            <div class="modal-body" id="bodyMedicamentos"></div>
        </div>
    </div>
</div>

<script src="Vistas/js/reportes.js"></script>