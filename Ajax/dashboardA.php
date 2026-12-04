<?php
/**
 * Ajax/dashboardA.php
 * Endpoint AJAX específico para el Dashboard Administrativo.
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

function leerInt(string $key, ?int $default = null, int $min = 1): ?int
{
    $v = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
    return ($v === false || $v === null) ? $default : (int) $v;
}

function leerArrayInts(string $key): array
{
    $raw = $_POST[$key] ?? null;
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }
    $out = [];
    foreach ($decoded as $item) {
        $n = filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($n !== false) {
            $out[] = (int) $n;
        }
    }
    return array_values(array_unique($out));
}

function logError(string $action, Throwable $e): void
{
    error_log(sprintf(
        '[ajax/dashboardA] action=%s | %s | %s | %s:%d',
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

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    responder(403, ['success' => false, 'error' => 'Acceso no autorizado al Dashboard.']);
}

$csrfSession = $_SESSION['csrf_token'] ?? null;
if (is_string($csrfSession) && $csrfSession !== '') {
    $csrfEnviado = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($csrfEnviado) || !hash_equals($csrfSession, $csrfEnviado)) {
        responder(403, ['success' => false, 'error' => 'Token CSRF inválido.']);
    }
}

// =====================================================================
//  ACCIÓN Y DISPATCH
// =====================================================================

$accion = $_POST['action'] ?? $_POST['accion'] ?? '';
if (!is_string($accion) || $accion === '') {
    responder(400, ['success' => false, 'error' => 'Acción no especificada.']);
}

$accionesValidas = ['obtenerTratamientosParaAsignar', 'guardarTratamientosAsignados'];
if (!in_array($accion, $accionesValidas, true)) {
    responder(400, ['success' => false, 'error' => 'Acción no reconocida en el dashboard.']);
}

try {
    if (!class_exists('ConsultoriosC')) {
        throw new RuntimeException('El controlador ConsultoriosC no está disponible.');
    }

    $consultoriosControlador = new ConsultoriosC();
    $rol_sesion              = $_SESSION['rol'];

    switch ($accion) {

        case 'obtenerTratamientosParaAsignar': {
            $id_consultorio = leerInt('id_consultorio');
            if ($id_consultorio === null) {
                responder(400, ['success' => false, 'error' => 'ID de consultorio inválido.']);
            }
            responder(200, $consultoriosControlador->ObtenerTratamientosParaAsignarAjaxC($id_consultorio, $rol_sesion));
        }

        case 'guardarTratamientosAsignados': {
            $id_consultorio = leerInt('id_consultorio');
            if ($id_consultorio === null) {
                responder(400, ['success' => false, 'error' => 'ID de consultorio inválido.']);
            }
            $ids = leerArrayInts('ids_tratamientos');
            responder(200, $consultoriosControlador->GuardarTratamientosAsignadosAjaxC($id_consultorio, $ids, $rol_sesion));
        }
    }

    // Inalcanzable si whitelist y switch están sincronizados
    responder(500, ['success' => false, 'error' => 'Acción no implementada.']);

} catch (Throwable $e) {
    logError($accion, $e);
    responder(500, [
        'success' => false,
        'error'   => 'Error interno del servidor.',
        ...($isDev ? ['debug' => $e->getMessage()] : []),
    ]);
}