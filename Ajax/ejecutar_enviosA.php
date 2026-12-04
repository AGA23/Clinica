<?php
/**
 * Ajax/ejecutar_enviosA.php
 * Endpoint para disparar el Cron de envío de recordatorios.
 */

declare(strict_types=1);

// --- Errores visibles solo en desarrollo ---
$appEnv = $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production';
$isDev  = in_array($appEnv, ['development', 'dev', 'local'], true);
error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('log_errors', '1');

// --- Autoload ---
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}
require_once __DIR__ . '/../loader.php';

// --- Sesión endurecida ---
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// =====================================================================
//  HELPERS
// =====================================================================

function responder(int $httpCode, array $payload): never
{
    http_response_code($httpCode);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function logError(Throwable $e): void
{
    error_log(sprintf(
        '[ajax/ejecutar_enviosA] %s | %s | %s:%d',
        get_class($e),
        $e->getMessage(),
        basename($e->getFile()),
        $e->getLine()
    ));
}

// =====================================================================
//  VALIDACIONES DE ENTRADA
// =====================================================================

// 1. POST obligatorio (CRÍTICO: evita que se dispare el cron por GET)
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['success' => false, 'error' => 'Método no permitido.']);
}

// 2. Control de Roles
$rolesPermitidos = ['Administrador', 'Secretario'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos, true)) {
    responder(403, ['success' => false, 'error' => 'Acceso no autorizado.']);
}

// 3. CSRF opcional
$csrfSession = $_SESSION['csrf_token'] ?? null;
if (is_string($csrfSession) && $csrfSession !== '') {
    $csrfEnviado = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($csrfEnviado) || !hash_equals($csrfSession, $csrfEnviado)) {
        responder(403, ['success' => false, 'error' => 'Token CSRF inválido.']);
    }
}

// =====================================================================
//  EJECUCIÓN
// =====================================================================

try {
    if (!class_exists('CitasC')) {
        throw new RuntimeException('El controlador CitasC no está disponible.');
    }

    $rol_sesion = $_SESSION['rol'];
    $controlador = new CitasC();
    
    $resultado = $controlador->EjecutarEnvioRecordatoriosAjaxC($rol_sesion);
    
    // El controlador ya devuelve la estructura {success, error?, data?}
    // Manejamos el código HTTP según el resultado.
    if (!$resultado['success']) {
        // Si el script falló pero no fue por permisos de ejecutable, devolvemos 500.
        if (isset($resultado['error']) && strpos($resultado['error'], 'ejecutable') === false) {
            responder(500, $resultado);
        }
    }
    
    responder(200, $resultado);

} catch (Throwable $e) {
    logError($e);
    responder(500, [
        'success' => false,
        'error'   => 'Error interno del servidor al procesar la solicitud.',
        ...($isDev ? ['debug' => $e->getMessage()] : []),
    ]);
}