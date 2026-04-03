<?php
/**
 * Ajax/consultoriosA.php
 * Endpoint AJAX para la gestión de Consultorios/Sedes.
 */

// 1. Iniciar buffer contra corrupción de JSON
ob_start();

// 2. Control de Errores para Docker
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 3. Carga segura
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

// 4. Seguridad
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Administrador', 'Secretario'])) {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'Acceso no autorizado.']));
}

try {
    $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';
    
    if (!class_exists('ConsultoriosC')) {
        throw new Exception("El controlador ConsultoriosC no está disponible.");
    }
    
    $controlador = new ConsultoriosC();
    $rol_sesion = $_SESSION['rol'];
    $id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;
    $id_usuario = $_SESSION['id'] ?? 0;
    
    $respuesta = ['success' => false, 'error' => 'Acción no definida.'];

    // 5. Enrutador
    switch ($accion) {
        case 'obtenerParaEditar':
            $id = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            if ($id) {
                $respuesta = $controlador->ObtenerParaEditarAjaxC($id, $rol_sesion, $id_consultorio_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de consultorio inválido.'];
            }
            break;

        case 'eliminar':
            $id = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            if ($id) {
                $respuesta = $controlador->BorrarConsultorioAjaxC($id, $rol_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de consultorio inválido.'];
            }
            break;

        case 'cambiarEstado':
            $id = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            $estado = filter_input(INPUT_POST, 'estado', FILTER_SANITIZE_SPECIAL_CHARS);
            $motivo = filter_input(INPUT_POST, 'motivo', FILTER_SANITIZE_SPECIAL_CHARS);
            if ($id && $estado) {
                $respuesta = $controlador->CambiarEstadoAjaxC($id, $estado, $motivo, $rol_sesion, $id_usuario);
            } else {
                $respuesta = ['success' => false, 'error' => 'Datos incompletos para cambiar estado.'];
            }
            break;

        case 'obtenerTratamientosParaAsignar':
            $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            if ($id_consultorio) {
                $respuesta = $controlador->ObtenerTratamientosParaAsignarAjaxC($id_consultorio, $rol_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de consultorio inválido.'];
            }
            break;

        case 'guardarTratamientosAsignados':
            $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            $ids_tratamientos = json_decode($_POST['ids_tratamientos'] ?? '[]', true);
            if ($id_consultorio) {
                $respuesta = $controlador->GuardarTratamientosAsignadosAjaxC($id_consultorio, $ids_tratamientos, $rol_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de consultorio inválido.'];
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
    echo json_encode([
        'success' => false, 
        'error' => 'Error interno del servidor.',
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}