<?php
/**
 * Ajax/secretariosA.php
 * Endpoint para la gestión de Secretarios.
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
    exit(json_encode(['success' => false, 'error' => 'Acceso no autorizado.']));
}

try {
    $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';
    
    if (!class_exists('SecretariosC')) {
        throw new Exception("El controlador SecretariosC no esta disponible.");
    }
    
    $controlador = new SecretariosC();
    $respuesta = ['success' => false, 'error' => 'Accion no definida.'];

    switch ($accion) {
        case 'verSecretario':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $respuesta = $controlador->ObtenerSecretarioAjaxC($id);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de secretario invalido.'];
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