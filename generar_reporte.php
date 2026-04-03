<?php
/**
 * REPORTE EJECUTIVO - EXPORTACIÓN A EXCEL
 * Basado en la arquitectura MVC del Sistema Clínico
 */

// 1.  Iniciamos el buffer para atrapar cualquier basura (espacios, warnings)
// Esto evita que el Excel se descargue corrupto o con celdas vacías.
ob_start();

// --- DEPURACIÓN (Opcional: Apagar en producción) ---
ini_set('display_errors', 1);
error_reporting(E_ALL);
// --------------------------------------------------

require_once __DIR__ . '/loader.php';

// 2. SEGURIDAD: Solo Admin y Secretario acceden a reportes
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Administrador', 'Secretario'])) {
    if (ob_get_length()) ob_end_clean();
    die("Acceso denegado. No tiene permisos para exportar reportes.");
}

// 3. CAPTURA Y SANITIZACIÓN DE PARÁMETROS
$mes            = filter_input(INPUT_GET, 'mes', FILTER_SANITIZE_SPECIAL_CHARS);
$fecha_desde    = filter_input(INPUT_GET, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS);
$fecha_hasta    = filter_input(INPUT_GET, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS);
$id_consultorio = filter_input(INPUT_GET, 'id_consultorio', FILTER_SANITIZE_NUMBER_INT);

$id_consultorio = ($id_consultorio === '' || $id_consultorio == 0) ? null : $id_consultorio;

// 4. DETERMINAR RANGO DE FECHAS
if ($mes) {
    // Formato esperado: YYYY-MM
    $fecha_desde = $mes . '-01';
    $fecha_hasta = date('Y-m-t', strtotime($fecha_desde));
    $label = "Mes_" . $mes;
} else if ($fecha_desde && $fecha_hasta) {
    $label = date('d-m-Y', strtotime($fecha_desde)) . '_al_' . date('d-m-Y', strtotime($fecha_hasta));
} else {
    if (ob_get_length()) ob_end_clean();
    die("Error: Faltan parámetros de fecha para generar el reporte.");
}

// 5. CARGA DE DATOS DESDE EL CONTROLADOR
if (!class_exists('ReportesC')) {
    if (ob_get_length()) ob_end_clean();
    die("ERROR CRÍTICO: El controlador ReportesC no está cargado.");
}

$controladorReportes = new ReportesC();
$datos = $controladorReportes->obtenerDatosCompletosReporte($fecha_desde, $fecha_hasta, $id_consultorio);

// 6. VALIDACIÓN DE CONTENIDO
if (empty($datos) || (isset($datos['widgets']['total_citas']) && $datos['widgets']['total_citas'] == 0)) {
    if (ob_get_length()) ob_end_clean();
    echo "<script>alert('No se encontraron datos para exportar en el período seleccionado.'); window.close();</script>";
    exit();
}

// 7. [LA MAGIA FINAL] Limpiamos el buffer justo antes de entregar el Excel
// Esto asegura que el archivo .xlsx sea 100% puro.
if (ob_get_length()) {
    ob_end_clean();
}

// 8. EXPORTACIÓN
// Usamos el ExcelHelper que ya tiene las 3 hojas configuradas (Dashboard, Pacientes, Tratamientos)
ExcelHelper::exportarReporteEjecutivo($datos, $label);

exit();