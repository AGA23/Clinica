<?php
/**
 * Ajax/doctoresA.php
 * Enrutador AJAX para el módulo de Doctores.
 * Arquitectura: Router -> Controller -> Model
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0); // Desactivamos en producción para no romper el JSON

require_once __DIR__ . '/../loader.php'; // Asegura carga de clases y configuración

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

try {
    // 1. CAPTURA Y LIMPIEZA DE ACCIÓN
    $accion = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_SPECIAL_CHARS) 
              ?? filter_input(INPUT_POST, 'action', FILTER_SANITIZE_SPECIAL_CHARS) 
              ?? '';

    // 2. SEGURIDAD: Definición de privilegios por acción
    $rolesPermitidos = ['Secretario', 'Administrador'];
    
    // Acciones de consulta permitidas también para otros roles si es necesario
    if ($accion === 'obtenerHorarioPorFecha') {
        $rolesPermitidos[] = 'Doctor';
        $rolesPermitidos[] = 'Paciente';
    }

    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos)) {
        http_response_code(403); 
        throw new Exception("Acceso denegado. No tiene permisos para esta acción.");
    }

    $controlador = new DoctoresC();
    $rol_sesion = $_SESSION['rol'];
    $id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;
    
    $respuesta = ['success' => false, 'error' => 'Acción no reconocida.'];

    // 3. ENRUTADOR (Delegación total al Controlador)
    switch ($accion) {

        case 'obtener':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $respuesta = $controlador->ObtenerDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion);
            break;

        case 'eliminar':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $respuesta = $controlador->BorrarDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion);
            break;

        case 'obtenerHorarios':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $respuesta = $controlador->ObtenerHorariosDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion);
            break;
        case 'obtenerAnalisisDoctor':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $desde = filter_input(INPUT_POST, 'desde', FILTER_SANITIZE_SPECIAL_CHARS);
            $hasta = filter_input(INPUT_POST, 'hasta', FILTER_SANITIZE_SPECIAL_CHARS);
            $respuesta = $controlador->ObtenerAnalisisDoctorAjaxC(
            $id,
            $desde,
            $hasta,
            $rol_sesion,
            $id_consultorio_sesion);
           break;

        // NUEVA ACCIÓN: Soporta la ayuda visual con límites de sede
        case 'obtenerHorariosConLimites':
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $id_con = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            $respuesta = $controlador->ObtenerHorariosConLimitesAjaxC($id_doctor, $id_con);
            break;

            
        case 'obtenerPerfilCompleto':
    $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
    $respuesta = $controlador->ObtenerPerfilCompletoAjaxC(
        $id,
        $rol_sesion,
        $id_consultorio_sesion
    );
break;

        case 'guardarHorarios':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            // El JSON viene del frontend incluyendo el id_consultorio para evitar huérfanos
            $horarios = json_decode($_POST['horarios'] ?? '[]', true);
            $respuesta = $controlador->GuardarHorariosDoctorAjaxC($id, $horarios, $rol_sesion, $id_consultorio_sesion);
            break;

        case 'obtenerTratamientosParaAsignar':
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $respuesta = $controlador->ObtenerTratamientosParaAsignarAjaxC($id_doctor, $rol_sesion, $id_consultorio_sesion);
            break;

        case 'guardarTratamientosAsignados':
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $ids_tratamientos = json_decode($_POST['ids_tratamientos'] ?? '[]', true);
            $respuesta = $controlador->GuardarTratamientosAsignadosAjaxC($id_doctor, $ids_tratamientos, $rol_sesion, $id_consultorio_sesion);
            break;

        case 'obtenerHorarioPorFecha':
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT) ?: ($_SESSION['id'] ?? 0);
            $fecha = filter_input(INPUT_POST, 'fecha', FILTER_SANITIZE_SPECIAL_CHARS);
            $respuesta = $controlador->ObtenerHorarioDoctorPorFechaAjaxC($id_doctor, $fecha);
            break;

        default:
            http_response_code(400);
            break;
    }

    // 4. SALIDA LIMPIA
    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    error_log("Error en doctoresA.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'error'   => $e->getMessage()
    ]);
}