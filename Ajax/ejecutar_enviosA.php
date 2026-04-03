<?php
/**
 * Ajax/ejecutar_enviosA.php
 * Endpoint para disparar el Cron de envío de recordatorios.
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

$rolesPermitidos = ['Administrador', 'Secretario'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos)) {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'Acceso no autorizado.']));
}

try {
    if (!class_exists('CitasC')) {
        throw new Exception("El controlador CitasC no está disponible.");
    }

    $rol_sesion = $_SESSION['rol'];
    $controlador = new CitasC();
    
    $resultado = $controlador->EjecutarEnvioRecordatoriosAjaxC($rol_sesion);
    
    if (!$resultado['success'] && isset($resultado['error']) && strpos($resultado['error'], 'ejecutable') === false) {
        http_response_code(500);
    }
    
    if (ob_get_length()) ob_clean();
    echo json_encode($resultado);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Error interno del servidor al procesar la solicitud.',
        'message' => $e->getMessage(),
        'file'    => basename($e->getFile()),
        'line'    => $e->getLine()
    ]);
}