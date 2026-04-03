<?php
/**
 * Ajax/dashboardA.php
 * Endpoint AJAX específico para el Dashboard Administrativo.
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'Acceso no autorizado al Dashboard.']));
}

try {
    $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';
    $rol_sesion = $_SESSION['rol'];
    
    if (!class_exists('ConsultoriosC')) {
        throw new Exception("El controlador ConsultoriosC no está disponible.");
    }
    
    $consultoriosControlador = new ConsultoriosC();
    $respuesta = ['success' => false, 'error' => 'Acción no definida.'];

    switch ($accion) {
        case 'obtenerTratamientosParaAsignar':
            $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            if ($id_consultorio) {
                $respuesta = $consultoriosControlador->ObtenerTratamientosParaAsignarAjaxC($id_consultorio, $rol_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID inválido.'];
            }
            break;

        case 'guardarTratamientosAsignados':
            $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            $ids_tratamientos = json_decode($_POST['ids_tratamientos'] ?? '[]', true);
            if ($id_consultorio) {
                $respuesta = $consultoriosControlador->GuardarTratamientosAsignadosAjaxC($id_consultorio, $ids_tratamientos, $rol_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID inválido.'];
            }
            break;

        default:
            http_response_code(400);
            $respuesta = ['success' => false, 'error' => 'Acción no reconocida en el dashboard.'];
            break;
    }

    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Error interno del servidor.',
        'message' => $e->getMessage()
    ]);
}