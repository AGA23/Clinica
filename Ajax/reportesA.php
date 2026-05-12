<?php
/**
 * Ajax/reportesA.php - VERSIÓN FINAL
 * Endpoints para reportes: ranking, perfiles, tratamientos y detalles de gráficos
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Administrador', 'Secretario'])) {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'Acceso no permitido.']));
}

try {
    $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';
    
    if (!class_exists('ReportesC') || !class_exists('ReportesM')) {
        throw new Exception("Los controladores/modelos no están disponibles.");
    }
    
    $controlador = new ReportesC();
    $respuesta = ['success' => false, 'error' => 'Acción no definida.'];

    // ===================== OBTENER PERFIL PACIENTE =====================
    if ($accion === 'obtener_perfil_paciente') {
        $id_paciente = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);
        $desde = filter_input(INPUT_POST, 'desde', FILTER_SANITIZE_SPECIAL_CHARS);
        $hasta = filter_input(INPUT_POST, 'hasta', FILTER_SANITIZE_SPECIAL_CHARS);
        
        if ($id_paciente) {
            $respuesta = $controlador->ObtenerPerfilPacienteAjaxC($id_paciente, $desde, $hasta);
        } else {
            $respuesta = ['success' => false, 'error' => 'ID de paciente inválido.'];
        }
    }

    // ===================== OBTENER RANKING COMPLETO DOCTORES =====================
    elseif ($accion === 'obtenerRankingDoctores') {
        $fecha_desde = filter_input(INPUT_POST, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS);
        $fecha_hasta = filter_input(INPUT_POST, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS);
        $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);

        if (!validarFecha($fecha_desde) || !validarFecha($fecha_hasta)) {
            $fecha_desde = date('Y-m-01');
            $fecha_hasta = date('Y-m-t');
        }

        // Control por rol
        if ($_SESSION['rol'] === 'Secretario') {
            $id_consultorio = $_SESSION['id_consultorio'] ?? null;
        }

        $eficiencia = ReportesM::EficienciaDoctores($fecha_desde, $fecha_hasta, $id_consultorio);
        
        if (!is_array($eficiencia)) {
            $eficiencia = [];
        }

        foreach ($eficiencia as &$d) {
            $d['minutos_ocupados'] = (int)($d['minutos_ocupados'] ?? 0);
            $d['minutos_cancelados'] = (int)($d['minutos_cancelados'] ?? 0);
            $d['minutos_disponibles'] = (int)($d['minutos_disponibles'] ?? 0);
            $d['eficiencia'] = (float)($d['eficiencia'] ?? 0);
        }

        $respuesta = [
            'success' => true,
            'data' => $eficiencia,
            'total' => count($eficiencia)
        ];
    }

    // ===================== OBTENER RANKING COMPLETO PACIENTES =====================
    elseif ($accion === 'obtenerRankingPacientes') {
        $fecha_desde = filter_input(INPUT_POST, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS);
        $fecha_hasta = filter_input(INPUT_POST, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS);
        $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);

        if (!validarFecha($fecha_desde) || !validarFecha($fecha_hasta)) {
            $fecha_desde = date('Y-m-01');
            $fecha_hasta = date('Y-m-t');
        }

        // Control por rol
        if ($_SESSION['rol'] === 'Secretario') {
            $id_consultorio = $_SESSION['id_consultorio'] ?? null;
        }

        $pacientes = ReportesM::RankingPacientes($fecha_desde, $fecha_hasta, $id_consultorio);

        if (!is_array($pacientes)) {
            $pacientes = [];
        }

        foreach ($pacientes as &$p) {
            $p['total_citas'] = (int)($p['total_citas'] ?? 0);
            $p['completadas'] = (int)($p['completadas'] ?? 0);
            $p['canceladas'] = (int)($p['canceladas'] ?? 0);
            $p['ausentes'] = (int)($p['ausentes'] ?? 0);
            $p['tasa_cancelacion'] = isset($p['tasa_cancelacion']) 
                ? (float)$p['tasa_cancelacion'] 
                : 0;
        }

        $respuesta = [
            'success' => true,
            'data' => $pacientes,
            'total' => count($pacientes)
        ];
    }

    // ===================== OBTENER PERFIL DOCTOR =====================
    elseif ($accion === 'obtenerPerfilDoctor') {
        $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
        $fecha_desde = filter_input(INPUT_POST, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS);
        $fecha_hasta = filter_input(INPUT_POST, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS);

        if (!$id_doctor || $id_doctor <= 0) {
            $respuesta = ['success' => false, 'error' => 'ID de doctor inválido'];
        } elseif (!validarFecha($fecha_desde) || !validarFecha($fecha_hasta)) {
            $respuesta = ['success' => false, 'error' => 'Fechas inválidas'];
        } else {
            $perfil = ReportesM::ObtenerPerfilCompletoDoctorReportes($id_doctor, $fecha_desde, $fecha_hasta);
            
            if ($perfil) {
                $respuesta = [
                    'success' => true,
                    'data' => $perfil
                ];
            } else {
                $respuesta = ['success' => false, 'error' => 'Doctor no encontrado'];
            }
        }
    }

    // ===================== OBTENER TRATAMIENTOS POR CONSULTORIO =====================
    elseif ($accion === 'obtenerTratamientosConsultorio') {
        $fecha_desde = filter_input(INPUT_POST, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS);
        $fecha_hasta = filter_input(INPUT_POST, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS);
        $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);

        if (!validarFecha($fecha_desde) || !validarFecha($fecha_hasta)) {
            $fecha_desde = date('Y-m-01');
            $fecha_hasta = date('Y-m-t');
        }

        // Control por rol
        if ($_SESSION['rol'] === 'Secretario') {
            $id_consultorio = $_SESSION['id_consultorio'] ?? null;
        }

        // El parámetro 'true' indica que solo queremos consultorios con tratamientos activos
        $tratamientos = ReportesM::TratamientosPorConsultorio($fecha_desde, $fecha_hasta, $id_consultorio, true);

        if (!is_array($tratamientos)) {
            $tratamientos = [];
        }

        $respuesta = [
            'success' => true,
            'data' => $tratamientos,
            'total' => count($tratamientos)
        ];
    }

    // ===================== OBTENER DETALLE PIE PACIENTES (NUEVOS VS RECURRENTES) =====================
    elseif ($accion === 'obtenerDetallePiePacientes') {
        $fecha_desde = filter_input(INPUT_POST, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS);
        $fecha_hasta = filter_input(INPUT_POST, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS);
        $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
        $tipo = filter_input(INPUT_POST, 'tipo', FILTER_SANITIZE_SPECIAL_CHARS); // 'nuevos' o 'recurrentes'

        if (!validarFecha($fecha_desde) || !validarFecha($fecha_hasta)) {
            $fecha_desde = date('Y-m-01');
            $fecha_hasta = date('Y-m-t');
        }

        if ($_SESSION['rol'] === 'Secretario') {
            $id_consultorio = $_SESSION['id_consultorio'] ?? null;
        }

        $pacientes = ReportesM::DetallePacientesNuevosVsRecurrentes($fecha_desde, $fecha_hasta, $tipo, $id_consultorio);

        if (!is_array($pacientes)) {
            $pacientes = [];
        }

        foreach ($pacientes as &$p) {
            $p['total_citas'] = (int)($p['total_citas'] ?? 0);
            $p['completadas'] = (int)($p['completadas'] ?? 0);
            $p['canceladas']  = (int)($p['canceladas'] ?? 0);
            $p['ausentes']    = (int)($p['ausentes'] ?? 0);
        }

        $respuesta = [
            'success' => true,
            'data' => $pacientes,
            'total' => count($pacientes)
        ];
    }

    else {
        http_response_code(400);
        $respuesta = ['success' => false, 'error' => 'Acción no reconocida.'];
    }

    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Error interno del servidor.',
        'debug' => $e->getMessage()
    ]);
}

/**
 * Validar formato de fecha YYYY-MM-DD
 */
function validarFecha($fecha) {
    return is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha);
}

?>