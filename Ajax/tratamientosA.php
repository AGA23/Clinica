<?php
/**
 * Ajax/tratamientosA.php
 * Endpoint para la gestión de Tratamientos Médicos.
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

$rolesPermitidos = ['Secretario', 'Administrador'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos)) {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'Acceso no autorizado.']));
}

try {
    $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';
    
    if (!class_exists('TratamientosC')) {
        throw new Exception("El controlador TratamientosC no esta disponible.");
    }
    
    $controlador = new TratamientosC();
    $respuesta = ['success' => false, 'error' => 'Accion no definida.'];

    switch ($accion) {
        case 'obtener':
            $id = filter_input(INPUT_POST, 'id_tratamiento', FILTER_VALIDATE_INT);
            if ($id) {
                $respuesta = $controlador->ObtenerTratamientoAjaxC($id);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de tratamiento invalido.'];
            }
            break;

        case 'eliminar':
            $id = filter_input(INPUT_POST, 'id_tratamiento', FILTER_VALIDATE_INT);
            if ($id) {
                $respuesta = $controlador->BorrarTratamientoAjaxC($id);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de tratamiento invalido.'];
            }
            break;

        default:
            http_response_code(400); 
            $respuesta = ['success' => false, 'error' => 'Accion no reconocida: ' . htmlspecialchars($accion)];
            break;
    }

    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500); 
    echo json_encode([
        'success' => false, 
        'error'   => 'Error interno del servidor.',
        'message' => $e->getMessage(),
        'file'    => basename($e->getFile()),
        'line'    => $e->getLine()
    ]);
}