<?php
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Administrador"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

$reportesControlador = new ReportesC();

$fecha_desde = $get->fecha('fecha_desde',false) ?? date('Y-m-01');
$fecha_hasta = $get->fecha('fecha_hasta',false) ?? date('Y-m-t');
$id_consultorio = $get->id('id_consultorio',false);
if ($fecha_desde > $fecha_hasta) {
    [$fecha_desde,$fecha_hasta] = [$fecha_hasta,$fecha_desde];
}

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
    $colorBg      = $opciones['colorBg']    ?? 'rgba(67, 137, 222, 0.78)';
    $colorBorde   = $opciones['colorBorde'] ?? '#4c8ad6';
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
                        backgroundColor: 'rgba(67, 137, 222, 0.78)',
                        borderColor: '#4c8ad6',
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
                        '#4c8ad6', '#ffc107', '#28a745', '#dc3545',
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
        <script src="Vistas/ui/assets/chart.js"></script>
        <style>
            body, html { background: var(--superficie); margin: 0; padding: 0; height: 100%; overflow: hidden; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; }
            .alerta { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: var(--muted); background: var(--tenue); border: 1px dashed var(--borde); border-radius: 5px; padding: 20px; text-align: center; box-sizing: border-box; }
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
            const pagina = window.parent.document.documentElement;
            const estilos = window.parent.getComputedStyle(pagina);
            const color = nombre => estilos.getPropertyValue("--" + nombre).trim();
            const aplicarTema = () => {
                for (const nombre of ["muted", "tenue", "borde", "superficie"]) {
                    document.documentElement.style.setProperty("--" + nombre, color(nombre));
                }
                Chart.defaults.color = color("detalle");
                Chart.defaults.borderColor = color("borde");
                Chart.defaults.elements.arc.borderColor = color("superficie");
                Chart.getChart("miCanvas")?.update("none");
            };
            aplicarTema();
            new MutationObserver(aplicarTema).observe(pagina, {attributes: true, attributeFilter: ["data-tema"]});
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



<header class="encabezado">
    <div><h1>Reportes</h1><p>Actividad del <?= date('d/m/Y', strtotime($fecha_desde)) ?> al <?= date('d/m/Y', strtotime($fecha_hasta)) ?>.</p></div>
    <a class="boton" href="exportar-reportes"><?= icono('download') ?> Exportaciones</a>
</header>

<section class="content report-container">

    <!-- ==================== FILTROS ==================== -->
    <div class="filter-box">
        <form method="GET" action="">
            <input type="hidden" name="url" value="reportes">

            <?php if ($_SESSION['rol'] === 'Administrador'): ?>
                <select name="id_consultorio" aria-label="Sede" class="form-control" style="max-width: 300px;">
                    <option value="">Todas las sedes</option>
                    <?php foreach ($consultorios as $c): ?>
                        <option value="<?= htmlspecialchars($c['id']) ?>" <?= ($id_consultorio == $c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <input type="date" name="fecha_desde" aria-label="Desde" value="<?= htmlspecialchars($fecha_desde) ?>" class="form-control" style="max-width: 150px;">
            <span style="color: var(--muted); margin: 0 5px; font-weight: 600;">hasta</span>
            <input type="date" name="fecha_hasta" aria-label="Hasta" value="<?= htmlspecialchars($fecha_hasta) ?>" class="form-control" style="max-width: 150px;">

            <button type="submit" class="btn btn-primary">
                <?= icono('filter') ?> Filtrar
            </button>
        </form>
    </div>

    <!-- ==================== WIDGETS BÁSICOS ==================== -->
    <div class="row">
        <div class="col-md-3 col-sm-6 col-12">
            <div class="small-box stat-box">
                <div class="inner">
                    <h3><?= htmlspecialchars($w['total_citas'] ?? 0) ?></h3>
                    <p>Turnos del período</p>
                </div>
                <div class="small-box-icon"><?= icono("calendar-days") ?></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-12">
            <div class="small-box stat-box completadas">
                <div class="inner">
                    <h3><?= htmlspecialchars($w['citas_completadas'] ?? 0) ?></h3>
                    <p>Completados</p>
                </div>
                <div class="small-box-icon"><?= icono("circle-check") ?></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-12">
            <div class="small-box stat-box canceladas">
                <div class="inner">
                    <h3><?= htmlspecialchars($w['citas_canceladas'] ?? 0) ?></h3>
                    <p>Cancelados</p>
                </div>
                <div class="small-box-icon"><?= icono("calendar-x") ?></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-12">
            <div class="small-box stat-box tasa-cancelacion">
                <div class="inner">
                    <h3><?= number_format($w['tasa_cancelacion'] ?? 0, 1, ',', '.') ?>%</h3>
                    <p>Tasa de cancelación</p>
                </div>
                <div class="small-box-icon"><?= icono("triangle-alert") ?></div>
            </div>
        </div>
    </div>

    <!-- ==================== MÉTRICAS PERSONALIZADAS ==================== -->
    <div class="row" style="margin-top: 30px;">
        <div class="col-md-12">
            <h4 style="margin-bottom: 20px; color: var(--tinta); border-bottom: 2px solid var(--resalte); padding-bottom: 10px;">
                Actividad y tiempos de atención
            </h4>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 col-sm-6 col-12">
            <div class="small-box stat-box">
                <div class="inner">
                    <h3><?= number_format($kpis['eficiencia_promedio_doctores'] ?? 0, 1, ',', '.') ?>%</h3>
                    <p>Eficiencia promedio</p>
                </div>
                <div class="small-box-icon"><?= icono("activity") ?></div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6 col-12">
            <div class="small-box stat-box">
                <div class="inner">
                    <h3><?= number_format($kpis['ocupacion_agenda_pct'] ?? 0, 1, ',', '.') ?>%</h3>
                    <p>Ocupación de agenda</p>
                </div>
                <div class="small-box-icon"><?= icono("calendar-clock") ?></div>
            </div>
        </div>

        <div class="col-md-4 col-sm-12 col-12">
            <div class="small-box stat-box">
                <div class="inner">
                    <h3 class="profesional"><?= h($kpis['doctor_mas_eficiente'] ?? 'Sin datos') ?></h3>
                    <p>Mayor eficiencia</p>
                </div>
                <div class="small-box-icon"><?= icono("stethoscope") ?></div>
                <span class="detalle-metrica">
                    Eficiencia: <?= number_format($kpis['eficiencia_doctor_top'] ?? 0, 1, ',', '.') ?>%
                </span>
            </div>
        </div>
    </div>

    <!-- ==================== NUEVAS MÉTRICAS ==================== -->
    <div class="row" style="margin-top: 20px;">
        <div class="col-md-4 col-sm-6 col-12">
            <div class="small-box stat-box">
                <div class="inner">
                    <h3><?= number_format($kpis['tasa_ausentismo'] ?? 0, 1, ',', '.') ?>%</h3>
                    <p>Tasa de ausentismo</p>
                </div>
                <div class="small-box-icon"><?= icono("user-x") ?></div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6 col-12">
            <div class="small-box stat-box">
                <div class="inner">
                    <h3><?= number_format($kpis['espera_promedio_min'] ?? 0, 1, ',', '.') ?> min</h3>
                    <p>Espera promedio en sala</p>
                </div>
                <div class="small-box-icon"><?= icono("hourglass") ?></div>
                <span class="detalle-metrica">
                    P90: <?= (int) ($kpis['espera_p90_min'] ?? 0) ?> min
                </span>
            </div>
        </div>

        <div class="col-md-4 col-sm-12 col-12">
            <div class="small-box stat-box">
                <div class="inner">
                    <h3><?= number_format($kpis['pct_particular'] ?? 0, 1, ',', '.') ?>%</h3>
                    <p>Turnos particulares</p>
                </div>
                <div class="small-box-icon"><?= icono("contact-round") ?></div>
            </div>
        </div>
    </div>

    <!-- ==================== INFORMACIÓN ADICIONAL ==================== -->
    <div class="row" style="margin-top: 30px;">
        <div class="col-md-12">
            <div class="card" style="border-top: 4px solid var(--resalte); background: var(--tenue); padding: 20px;">
                <div class="row">
                    <div class="col-md-6">
                        <div style="text-align: center; padding: 15px;">
                            <h4 style="color: var(--acento); margin: 0 0 10px 0;"><?= icono('chart-column') ?> Turnos completados</h4>
                            <div style="font-size: 24px; font-weight: bold; color: var(--tinta);">
                                <?= number_format($kpis['tasa_completacion'] ?? 0, 1, ',', '.') ?>%
                            </div>
                            <small style="color: var(--muted);">Objetivo: ≥ 85%</small>
                        </div>
                    </div>
                    <div class="col-md-6" style="border-left: 1px solid var(--borde);">
                        <div style="text-align: center; padding: 15px;">
                            <h4 style="color: var(--alerta); margin: 0 0 10px 0;"><?= icono('hourglass') ?> Tasa de ausentismo</h4>
                            <div style="font-size: 24px; font-weight: bold; color: var(--tinta);">
                                <?= number_format($kpis['tasa_ausentismo'] ?? 0, 1, ',', '.') ?>%
                            </div>
                            <small style="color: var(--muted);">Objetivo: ≤ 10%</small>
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
        <div class="col-md-3 col-sm-6 col-12">
            <div class="small-box stat-box">
                <div class="inner"><h3><?= count($pacientes) ?></h3><p>Pacientes atendidos</p></div>
                <div class="small-box-icon"><?= icono("users-round") ?></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-12">
            <div class="small-box stat-box completadas">
                <div class="inner"><h3><?= $tasaCompP ?>%</h3><p>Asistencia</p></div>
                <div class="small-box-icon"><?= icono("user-round-check") ?></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-12">
            <div class="small-box stat-box tasa-cancelacion">
                <div class="inner"><h3><?= $tasaAusP ?>%</h3><p>Ausencias</p></div>
                <div class="small-box-icon"><?= icono("user-x") ?></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-12">
            <div class="small-box stat-box canceladas">
                <div class="inner"><h3><?= $tasaCanP ?>%</h3><p>Cancelaciones</p></div>
                <div class="small-box-icon"><?= icono("calendar-x") ?></div>
            </div>
        </div>
    </div>

    <!-- ==================== RANKINGS ==================== -->
    <div class="row">
        <div class="col-md-6">
            <div class="card" id="boxRanking">
                <div class="card-header">
                    <h3 class="card-title"><?= icono('chart-column') ?> Profesionales por eficiencia</h3>
                    <div class="card-tools float-end">
                        <span class="badge badge-success"><?= count($ranking) ?> profesionales</span>
                        <button type="button" class="enlace" data-ranking="doctores">Ver todos <?= icono('arrow-right') ?></button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($ranking)): ?>
                        <div class="empty-state"><?= icono('inbox') ?><p>No hay datos disponibles</p></div>
                    <?php else: ?>
                        <?php foreach (array_slice($ranking, 0, 3) as $index => $d): ?>
                            <div class="rank-item top<?= $index + 1 ?>">
                                <div class="rank-header">
                                    <span>
                                        <span class="rank-value"><?= $index+1 ?></span>
                                        <strong><?= htmlspecialchars($d['doctor']) ?></strong>
                                    </span>
                                    <span class="rank-value"><?= round($d['eficiencia'], 1) ?>%</span>
                                </div>
                                <small style="color: var(--muted); display: block; margin-top: 5px;">
                                    <?= htmlspecialchars($d['minutos_ocupados']) ?> min | <?= htmlspecialchars($d['consultorio'] ?? 'N/A') ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card" id="boxPacientes">
                <div class="card-header">
                    <h3 class="card-title"><?= icono('users-round') ?> Pacientes frecuentes</h3>
                    <div class="card-tools float-end">
                        <span class="badge badge-warning"><?= count($pacientes) ?> Pacientes</span>
                        <button type="button" class="enlace" data-ranking="pacientes">Ver todos <?= icono('arrow-right') ?></button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($pacientes)): ?>
                        <div class="empty-state"><?= icono('inbox') ?><p>No hay datos disponibles</p></div>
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
                                <small style="color: var(--muted); display: block; margin-top: 5px;">
                                    <?= htmlspecialchars($p['completadas']) ?> | <?= htmlspecialchars($p['canceladas']) ?> | 🚫 <?= htmlspecialchars($p['ausentes']) ?>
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
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= icono('hospital') ?> Eficiencia por Consultorio</h3>
                    <div class="card-tools float-end">
                        <small style="color: var(--muted);">👆 Click en cada barra para ver tratamientos</small>
                    </div>
                </div>
                <div class="card-body" style="min-height: 350px; padding: 0;">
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
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= icono('activity') ?> Flujo de Pacientes</h3>
                </div>
                <div class="card-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('line', $flujoData, 'Flujo de Pacientes', [
                        'etiqueta'   => 'Pacientes Atendidos',
                        'colorBorde' => '#28a745',
                        'colorBg'    => 'rgba(40,167,69,0.1)',
                    ]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <?= icono('chart-pie') ?> Distribución por cobertura
                        <?php if ($mixChart['anio']): ?>
                            <small style="color: var(--muted); font-weight: normal;">(<?= (int) $mixChart['anio'] ?>)</small>
                        <?php endif; ?>
                    </h3>
                </div>
                <div class="card-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('doughnut', $mixChart, 'Distribución por cobertura', ['permitirCero' => true]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- Ausentismo por año + Ausentismo por día -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= icono('user-x') ?> Tasa de Ausentismo Anual</h3>
                </div>
                <div class="card-body" style="min-height: 350px; padding: 0;">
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
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= icono('calendar-x') ?> Ausentismo por Día</h3>
                </div>
                <div class="card-body" style="min-height: 350px; padding: 0;">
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
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= icono('clock-3') ?> Tiempo de Espera en Sala</h3>
                </div>
                <div class="card-body" style="min-height: 350px; padding: 0;">
                    <iframe srcdoc="<?= generarCapsulaGrafico('line-multi', $esperaChart, 'Tiempo de Espera', ['permitirCero' => true]) ?>" style="width: 100%; height: 350px; border: none; display: block;" scrolling="no"></iframe>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= icono('calendar-days') ?> Ocupación de Agenda por Doctor</h3>
                    <div class="card-tools float-end">
                        <span class="badge badge-info">Global: <?= number_format($ocupacionGlobal['ocupacion_pct'] ?? 0, 1) ?>%</span>
                    </div>
                </div>
                <div class="card-body" style="min-height: 350px; padding: 0;">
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
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= icono('pill') ?> Medicación registrada</h3>
                    <div class="card-tools float-end">
                        <span class="badge badge-info">Top <?= count($medicamentos) ?></span>
                        <button type="button" class="btn btn-sm btn-secondary" style="margin-left: 8px;" id="ver-medicamentos">
                            Ver más
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($medicamentos)): ?>
                        <div class="empty-state"><?= icono('inbox') ?><p>No hay medicamentos registrados en el período</p></div>
                    <?php else: ?>
                        <table class="treatments-table">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">#</th>
                                    <th>Medicamento</th>
                                    <th>Presentación</th>
                                    <th style="text-align: right;">Registros</th>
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
<div class="modal fade" tabindex="-1" aria-hidden="true" id="modalRankingDoctores">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button class="close" data-bs-dismiss="modal">&times;</button>
                <h4 class="modal-title"><?= icono('chart-column') ?> Ranking Completo de Doctores</h4>
            </div>
            <div class="modal-body" id="bodyRankingDoctores"></div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modalRankingPacientes">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button class="close" data-bs-dismiss="modal">&times;</button>
                <h4 class="modal-title"><?= icono('users-round') ?> Ranking Completo de Pacientes</h4>
            </div>
            <div class="modal-body" id="bodyRankingPacientes"></div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modalPerfilDoctor">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button class="close" data-bs-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-user-md"></i> Perfil del Doctor</h4>
            </div>
            <div class="modal-body" id="bodyPerfilDoctor"></div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modalPerfilPaciente">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button class="close" data-bs-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-user"></i> Perfil del Paciente</h4>
            </div>
            <div class="modal-body" id="bodyPerfilPaciente"></div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modalTratamientos">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button class="close" data-bs-dismiss="modal">&times;</button>
                <h4 class="modal-title"><?= icono('pill') ?> Tratamientos por Consultorio</h4>
            </div>
            <div class="modal-body" id="bodyTratamientos"></div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" aria-hidden="true" id="modalMedicamentos">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button class="close" data-bs-dismiss="modal">&times;</button>
                <h4 class="modal-title"><?= icono('pill') ?> Medicación registrada</h4>
            </div>
            <div class="modal-body" id="bodyMedicamentos"></div>
        </div>
    </div>
</div>

<script src="Vistas/js/reportes.js"></script>