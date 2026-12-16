<?php


declare(strict_types=1);

$appEnv = $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production';
$isDev  = in_array($appEnv, ['development', 'dev', 'local'], true);
error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('log_errors', '1');

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}
require_once __DIR__ . '/../loader.php';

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

function leerInt(string $key, ?int $default = null, int $min = 1): ?int
{
    $v = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
    return ($v === false || $v === null) ? $default : (int) $v;
}

function logError(string $action, Throwable $e): void
{
    error_log(sprintf(
        '[ajax/tratamientosA] action=%s | %s | %s | %s:%d',
        $action,
        get_class($e),
        $e->getMessage(),
        basename($e->getFile()),
        $e->getLine()
    ));
}

// =====================================================================
//  VALIDACIONES DE ENTRADA
// =====================================================================

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['success' => false, 'error' => 'Método no permitido.']);
}

$rolesPermitidos = ['Administrador', 'Secretario'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos, true)) {
    responder(403, ['success' => false, 'error' => 'Acceso no autorizado.']);
}

$csrfSession = $_SESSION['csrf_token'] ?? null;
if (is_string($csrfSession) && $csrfSession !== '') {
    $csrfEnviado = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($csrfEnviado) || !hash_equals($csrfSession, $csrfEnviado)) {
        responder(403, ['success' => false, 'error' => 'Token CSRF inválido.']);
    }
}

// =====================================================================
//  ACCIÓN
// =====================================================================

$accion = $_POST['action'] ?? $_POST['accion'] ?? $_GET['action'] ?? '';
if (!is_string($accion) || $accion === '') {
    responder(400, ['success' => false, 'error' => 'Acción no especificada.']);
}

$accionesValidas = ['obtener', 'eliminar'];
if (!in_array($accion, $accionesValidas, true)) {
    responder(400, ['success' => false, 'error' => 'Acción no reconocida.']);
}

// =====================================================================
//  DISPATCH
// =====================================================================

try {
    if (!class_exists('TratamientosC')) {
        throw new RuntimeException('El controlador TratamientosC no está disponible.');
    }

    $controlador = new TratamientosC();

    switch ($accion) {

        case 'obtener': {
            $id = leerInt('id_tratamiento');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de tratamiento inválido.']);
            }
            responder(200, $controlador->ObtenerTratamientoAjaxC($id));
        }

        case 'eliminar': {
            $id = leerInt('id_tratamiento');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de tratamiento inválido.']);
            }
            responder(200, $controlador->BorrarTratamientoAjaxC($id));
        }
    }

    responder(500, ['success' => false, 'error' => 'Acción no implementada.']);

} catch (Throwable $e) {
    logError($accion, $e);
    responder(500, [
        'success' => false,
        'error'   => 'Error interno del servidor.',
        ...($isDev ? ['debug' => $e->getMessage()] : []),
    ]);
}