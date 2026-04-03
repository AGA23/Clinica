<?php
/**
 * Ajax/reportesA.php
 * Endpoint para la generación de reportes y perfiles analíticos.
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
    
    if (!class_exists('ReportesC')) {
        throw new Exception("El controlador ReportesC no está disponible.");
    }
    
    $controlador = new ReportesC();
    $respuesta = ['success' => false, 'error' => 'Acción no definida.'];

    switch ($accion) {
        case 'obtener_perfil_paciente':
            $id_paciente = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);
            $desde = filter_input(INPUT_POST, 'desde', FILTER_SANITIZE_SPECIAL_CHARS);
            $hasta = filter_input(INPUT_POST, 'hasta', FILTER_SANITIZE_SPECIAL_CHARS);
            
            if ($id_paciente) {
                $respuesta = $controlador->ObtenerPerfilPacienteAjaxC($id_paciente, $desde, $hasta);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de paciente inválido.'];
            }
            break;
        
        default:
            http_response_code(400);
            $respuesta = ['success' => false, 'error' => 'Acción no reconocida en este endpoint.'];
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