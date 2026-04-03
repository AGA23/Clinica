<?php
/**
 * Ajax/doctoresA.php
 * Endpoint AJAX para la gestión de Doctores y sus horarios.
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

try {
    // Unificación de la captura de acciones (GET o POST, 'action' o 'accion')
    $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';

    // 1. Seguridad de roles dinámica
    $rolesPermitidos = ['Secretario', 'Administrador'];
    
    // Permitimos que Doctores y Pacientes consulten horarios para agendar citas
    if ($accion === 'obtenerHorarioPorFecha') {
        $rolesPermitidos[] = 'Doctor';
        $rolesPermitidos[] = 'Paciente';
    }

    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos)) {
        if (ob_get_length()) ob_clean();
        http_response_code(403); 
        exit(json_encode(['success' => false, 'error' => 'Acceso no autorizado.']));
    }

    if (!class_exists('DoctoresC')) {
        throw new Exception("El controlador DoctoresC no está disponible.");
    }

    $controlador = new DoctoresC();
    $rol_sesion = $_SESSION['rol'];
    $id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;
    
    $respuesta = ['success' => false, 'error' => 'Acción no definida.'];

    // 2. Enrutador
    switch ($accion) {
        case 'obtener':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            if ($id) {
                $respuesta = $controlador->ObtenerDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de doctor inválido.'];
            }
            break;

        case 'eliminar':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            if ($id) {
                $respuesta = $controlador->BorrarDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de doctor inválido.'];
            }
            break;

        case 'obtenerHorarios':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            if ($id) {
                $resultado = $controlador->ObtenerHorariosDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion);
                // Evitamos null para que DataTables o JS no colapsen
                $respuesta = $resultado ?: [];
            }
            break;

        case 'guardarHorarios':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $horarios = json_decode($_POST['horarios'] ?? '[]', true);
            if ($id) {
                $respuesta = $controlador->GuardarHorariosDoctorAjaxC($id, $horarios, $rol_sesion, $id_consultorio_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de doctor inválido.'];
            }
            break;

        case 'obtenerTratamientosParaAsignar':
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            if ($id_doctor) {
                $respuesta = $controlador->ObtenerTratamientosParaAsignarAjaxC($id_doctor, $rol_sesion, $id_consultorio_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de doctor inválido.'];
            }
            break;

        case 'guardarTratamientosAsignados':
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $ids_tratamientos = json_decode($_POST['ids_tratamientos'] ?? '[]', true);
            if ($id_doctor) {
                $respuesta = $controlador->GuardarTratamientosAsignadosAjaxC($id_doctor, $ids_tratamientos, $rol_sesion, $id_consultorio_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de doctor inválido.'];
            }
            break;

        case 'obtenerHorarioPorFecha':
            // Toma el ID por POST si es Admin/Secretario/Paciente, o usa el de la sesión si es el propio Doctor
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT) ?: ($_SESSION['id'] ?? 0);
            $fecha = filter_input(INPUT_POST, 'fecha', FILTER_SANITIZE_SPECIAL_CHARS);
            
            if ($id_doctor && $fecha) {
                $respuesta = $controlador->ObtenerHorarioDoctorPorFechaAjaxC($id_doctor, $fecha);
            } else {
                $respuesta = ['success' => false, 'error' => 'Faltan datos de fecha o doctor.'];
            }
            break;

        default:
            http_response_code(400);
            $respuesta = ['success' => false, 'error' => 'Acción no reconocida: ' . htmlspecialchars($accion)];
            break;
    }

    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    error_log("Error crítico en doctoresA.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'error' => 'Error fatal en el servidor.',
        'message' => $e->getMessage()
    ]);
}