<?php

require_once __DIR__ . '/../Modelos/ReportesM.php';

class ReportesC {

    public function obtenerDatosCompletosReporte($fecha_desde, $fecha_hasta, $id_consultorio_filtro = null) {

        // ✅ Autocorrección de fechas
        $fecha_desde = $this->validarFecha($fecha_desde) ? $fecha_desde : date('Y-m-01');
        $fecha_hasta = $this->validarFecha($fecha_hasta) ? $fecha_hasta : date('Y-m-t');

        $id_consultorio_final = null;

        // ✅ Control por rol
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Secretario') {
            $id_consultorio_final = $_SESSION['id_consultorio'] ?? null;
        } elseif (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Administrador') {
            $id_consultorio_final = $id_consultorio_filtro;
        }

        $datos = [];

        // ================= WIDGETS =================
        $datos['widgets'] = ReportesM::WidgetsPorConsultorioSeleccion(
            $fecha_desde,
            $fecha_hasta,
            $id_consultorio_final
        ) ?? [
            'total_citas' => 0,
            'citas_completadas' => 0,
            'citas_canceladas' => 0,
            'tasa_cancelacion' => 0
        ];

        // ================= BLOQUEOS =================
        $datos['impacto_bloqueos'] = ReportesM::ImpactoBloqueosPorDoctor(
            $fecha_desde,
            $fecha_hasta,
            $id_consultorio_final
        ) ?? [];

        // ================= EFICIENCIA =================
        $eficiencia = ReportesM::EficienciaDoctores(
            $fecha_desde,
            $fecha_hasta,
            $id_consultorio_final
        );

        if (!is_array($eficiencia)) {
            $eficiencia = [];
        }

        foreach ($eficiencia as &$d) {
            $d['doctor'] = $d['doctor'] ?? 'Sin nombre';
            $d['eficiencia'] = isset($d['eficiencia']) ? (float)$d['eficiencia'] : 0;

            // ✅ FIX IMPORTANTE (antes estaba mal)
            $d['minutos_ocupados'] = (int)($d['ocupados'] ?? 0);
            $d['minutos_cancelados'] = (int)($d['cancelados'] ?? 0);
        }

       

        $datos['eficiencia_doctores'] = $eficiencia;
        $datos['ranking_doctores'] = $this->RankingDoctoresC($eficiencia);

        // ================= FLUJO PACIENTES =================
        $flujo_raw = ReportesM::FlujoPacientesPorPeriodo(
            $fecha_desde,
            $fecha_hasta,
            $id_consultorio_final
        );

        $labels = [];
        $data   = [];

        if (!empty($flujo_raw)) {
            foreach ($flujo_raw as $item) {
                if (!empty($item['mes'])) {
                    $labels[] = date('M Y', strtotime($item['mes'] . '-01'));
                    $data[]   = (int)($item['total'] ?? 0);
                }
            }
        }

        $datos['grafico_flujo_pacientes'] = [
            'labels' => $labels,
            'data'   => $data
        ];

        // ================= PIE PACIENTES =================
        $pacientes = ReportesM::PacientesNuevosVsRecurrentes(
            $fecha_desde,
            $fecha_hasta,
            $id_consultorio_final
        );

        $datos['grafico_pie_pacientes'] = [
            'labels' => ['Pacientes Nuevos', 'Pacientes Recurrentes'],
            'data'   => [
                (int)($pacientes['nuevos'] ?? 0),
                (int)($pacientes['recurrentes'] ?? 0)
            ]
        ];

        // ================= EFICIENCIA CONSULTORIOS =================
$consultoriosRaw = ReportesM::EficienciaConsultorios(
    $fecha_desde,
    $fecha_hasta,
    $id_consultorio_final
);

$labelsConsultorios = [];
$dataConsultorios   = [];

// ✅ DEBUG
error_log("DEBUG - ConsultoriosRaw: " . json_encode($consultoriosRaw));

if (!empty($consultoriosRaw) && is_array($consultoriosRaw)) {

    foreach ($consultoriosRaw as $c) {

        // ✅ Validar que exista 'nombre'
        if (isset($c['nombre'])) {
            $labelsConsultorios[] = (string)$c['nombre'];
        } else {
            error_log("ADVERTENCIA: Consultorio sin nombre - " . json_encode($c));
            $labelsConsultorios[] = 'Sin nombre';
        }

        // ✅ Validar que exista 'eficiencia'
        $eficienciaValue = 0;
        if (isset($c['eficiencia']) && is_numeric($c['eficiencia'])) {
            $eficienciaValue = (float)$c['eficiencia'];
        } else {
            error_log("ADVERTENCIA: Consultorio sin eficiencia o valor inválido - " . json_encode($c));
        }

        $dataConsultorios[] = $eficienciaValue;
    }
} else {
    error_log("ADVERTENCIA: ConsultoriosRaw vacío o no es array: " . gettype($consultoriosRaw));
}

// ✅ Siempre devolver estructura válida
$datos['grafico_eficiencia_consultorios'] = [
    'labels' => $labelsConsultorios,
    'data'   => $dataConsultorios
];

error_log("DEBUG - Gráfico final: " . json_encode($datos['grafico_eficiencia_consultorios']));


// Siempre devolver estructura (evita errores en JS)
$datos['grafico_eficiencia_consultorios'] = [
    'labels' => $labelsConsultorios,
    'data'   => $dataConsultorios
];


// ================= TRATAMIENTOS POR CONSULTORIO =================
$tratamientosRaw = ReportesM::TratamientosPorConsultorio(
    $fecha_desde,
    $fecha_hasta,
    $id_consultorio_final
);

$datos['tratamientos_por_consultorio'] = is_array($tratamientosRaw) ? $tratamientosRaw : [];

// ================= PACIENTES =================
$rankingPacientes = ReportesM::RankingPacientes(
    $fecha_desde,
    $fecha_hasta,
    $id_consultorio_final
);

// 🔒 asegurar que siempre sea array válido
$datos['ranking_pacientes'] = is_array($rankingPacientes)
    ? $rankingPacientes
    : [];

// ================= KPIs PERSONALIZADOS =================
$datos['kpis_personalizados'] = $this->generarKpisPersonalizados(
    $datos,
    $fecha_desde,
    $fecha_hasta
);

return $datos;
}

/**
 * Genera KPIs personalizados basados en los datos disponibles
 */
private function generarKpisPersonalizados($datos, $fecha_desde, $fecha_hasta) {
    $w = $datos['widgets'] ?? [];
    $eficiencia = $datos['eficiencia_doctores'] ?? [];
    $flujo = $datos['grafico_flujo_pacientes'] ?? ['data' => []];
    $pacientes = $datos['grafico_pie_pacientes'] ?? ['data' => [0, 0]];

    $total_citas = $w['total_citas'] ?? 0;
    $citas_completadas = $w['citas_completadas'] ?? 0;
    $citas_canceladas = $w['citas_canceladas'] ?? 0;
    $tasa_cancelacion = $w['tasa_cancelacion'] ?? 0;

    // Calcular eficiencia promedio
    $eficiencia_promedio = 0;
    if (!empty($eficiencia)) {
        $eficiencia_promedio = round(
            array_sum(array_column($eficiencia, 'eficiencia')) / count($eficiencia),
            2
        );
    }

    // Calcular tasa de completación
    $tasa_completacion = ($total_citas > 0) 
        ? round(($citas_completadas / $total_citas) * 100, 2)
        : 0;

    // Calcular pacientes nuevos vs recurrentes
    $nuevos = $pacientes['data'][0] ?? 0;
    $recurrentes = $pacientes['data'][1] ?? 0;
    $total_pacientes = $nuevos + $recurrentes;
    $tasa_retencion = ($total_pacientes > 0)
        ? round(($recurrentes / $total_pacientes) * 100, 2)
        : 0;

    // Total de pacientes únicos este mes
    $total_flujo = array_sum($flujo['data'] ?? []);

    // Doctor más eficiente
    $doctor_top = !empty($eficiencia) ? $eficiencia[0] : null;

    return [
        'tasa_completacion' => $tasa_completacion,
        'tasa_cancelacion' => $tasa_cancelacion,
        'eficiencia_promedio_doctores' => $eficiencia_promedio,
        'tasa_retencion_pacientes' => $tasa_retencion,
        'total_pacientes_atendidos' => $total_pacientes,
        'pacientes_nuevos' => $nuevos,
        'pacientes_recurrentes' => $recurrentes,
        'doctor_mas_eficiente' => $doctor_top ? $doctor_top['doctor'] : 'N/A',
        'eficiencia_doctor_top' => $doctor_top ? $doctor_top['eficiencia'] : 0,
        'ratio_completadas_canceladas' => ($citas_canceladas > 0)
            ? round($citas_completadas / $citas_canceladas, 2)
            : '-',
        'minutos_totales_ocupados' => (int)array_sum(array_column($eficiencia, 'minutos_ocupados'))
    ];
}

// ================= ESTRUCTURA VACÍA =================
private function estructuraVacia() {
    return [
        'widgets' => [
            'total_citas' => 0,
            'citas_completadas' => 0,
            'citas_canceladas' => 0,
            'tasa_cancelacion' => 0
        ],
        'impacto_bloqueos' => [],
        'eficiencia_doctores' => [],
        'ranking_doctores' => ['top' => [], 'bottom' => []],
        'grafico_flujo_pacientes' => ['labels' => [], 'data' => []],
        'grafico_pie_pacientes' => ['labels' => [], 'data' => []],
        'tratamientos_por_consultorio' => [],
        'kpis_personalizados' => []
    ];
}

// ================= VALIDACIÓN =================
private function validarFecha($fecha) {
    return is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha);
}

// ================= CONSULTORIOS =================
public function ObtenerListaConsultoriosC() {
    return ReportesM::ObtenerListaConsultorios();
}

// ================= RANKING =================
public function RankingDoctoresC($data, $limite = 2) {

    if (empty($data)) {
        return ['top' => [], 'bottom' => []];
    }

    $top = array_slice($data, 0, $limite);
    $bottom = array_slice($data, -$limite);

    return [
        'top' => $top,
        'bottom' => array_reverse($bottom)
    ];
}

    // ================= EXPORT EXCEL =================
    public function manejarExportarExcelGET() {

        if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Administrador', 'Secretario'])) {
            http_response_code(403);
            exit("Acceso denegado.");
        }

        $fecha_desde    = filter_input(INPUT_GET, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS);
        $fecha_hasta    = filter_input(INPUT_GET, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS);
        $id_consultorio = filter_input(INPUT_GET, 'id_consultorio', FILTER_SANITIZE_NUMBER_INT);

        $id_consultorio = empty($id_consultorio) ? null : $id_consultorio;

        if (!$fecha_desde || !$fecha_hasta) {
            exit("Faltan parámetros");
        }

        $datos = $this->obtenerDatosCompletosReporte($fecha_desde, $fecha_hasta, $id_consultorio);

        // ✅ validación real
        if (empty($datos['widgets']['total_citas'])) {
            exit("Sin datos");
        }

        ExcelHelper::exportarReporteEjecutivo($datos, "reporte");
    }

    // ================= AJAX PACIENTE =================
   public function ObtenerPerfilPacienteAjaxC($id_paciente, $desde, $hasta) {

        if (!$id_paciente || $id_paciente <= 0) {
            return ['success' => false, 'error' => 'ID inválido'];
        }

        $desde = $this->validarFecha($desde) ? $desde : date('Y-m-01');
        $hasta = $this->validarFecha($hasta) ? $hasta : date('Y-m-t');

        
        $perfil = ReportesM::ObtenerPerfilCompletoPaciente($id_paciente, $desde, $hasta);

        return $perfil
            ? ['success' => true, 'datos' => $perfil]
            : ['success' => false, 'error' => 'Sin datos'];
    }
}