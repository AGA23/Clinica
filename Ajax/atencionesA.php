<?php
/**
 * Ajax/atencionesA.php
 * Endpoint para las acciones clínicas durante una cita "En Curso".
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

function logError(string $accion, Throwable $e): void
{
    error_log(sprintf(
        '[ajax/atencionesA] action=%s | %s | %s | %s:%d',
        $accion,
        get_class($e),
        $e->getMessage(),
        basename($e->getFile()),
        $e->getLine()
    ));
}

// =====================================================================
//  VALIDACIONES DE ENTRADA
// =====================================================================

// 1. POST obligatorio (mitiga CSRF por GET)
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['success' => false, 'error' => 'Método no permitido.']);
}

// 2. Control de Roles
$rolesPermitidos = ['Doctor', 'Secretario', 'Administrador'];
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
//  ACCIÓN Y DISPATCH
// =====================================================================

$accion = $_POST['action'] ?? $_POST['accion'] ?? '';
if (!is_string($accion) || $accion === '') {
    responder(400, ['success' => false, 'error' => 'Acción no especificada.']);
}

$accionesValidas = [
    'cargar_atencion',
    'guardar_signos',
    'add_tratamiento',
    'del_tratamiento',
    'add_medicamento',
    'del_medicamento'
];

if (!in_array($accion, $accionesValidas, true)) {
    responder(400, ['success' => false, 'error' => 'Acción no reconocida.']);
}

try {
    if (!class_exists('AtencionesC')) {
        throw new RuntimeException('El controlador AtencionesC no está disponible.');
    }

    $controlador = new AtencionesC();

    switch ($accion) {

        case 'cargar_atencion': {
            $id_cita = leerInt('id_cita');
            if ($id_cita === null) {
                responder(400, ['success' => false, 'error' => 'ID de cita inválido.']);
            }
            responder(200, $controlador->ObtenerAtencionCompletaAjaxC($id_cita));
        }

        case 'guardar_signos': {
            // NOTA: Se pasa $_POST completo porque el controlador procesa múltiples campos (peso, talla, presión, etc.)
            // Se recomienda auditar AtencionesC::GuardarSignosVitalesAjaxC para validar tipos.
            responder(200, $controlador->GuardarSignosVitalesAjaxC($_POST));
        }

        case 'add_tratamiento': {
            $id_atencion    = leerInt('id_atencion');
            $id_tratamiento = leerInt('id_tratamiento');
            
            if ($id_atencion === null || $id_tratamiento === null) {
                responder(400, ['success' => false, 'error' => 'IDs inválidos.']);
            }
            responder(200, $controlador->AgregarTratamientoAjaxC($id_atencion, $id_tratamiento));
        }

        case 'del_tratamiento': {
            $id_registro = leerInt('id_registro');
            if ($id_registro === null) {
                responder(400, ['success' => false, 'error' => 'ID de registro inválido.']);
            }
            responder(200, $controlador->QuitarTratamientoAjaxC($id_registro));
        }

        case 'add_medicamento': {
            // NOTA: Se pasa $_POST completo porque el controlador procesa dosis, frecuencia, etc.
            responder(200, $controlador->AgregarMedicamentoAjaxC($_POST));
        }

        case 'del_medicamento': {
            $id_registro = leerInt('id_registro');
            if ($id_registro === null) {
                responder(400, ['success' => false, 'error' => 'ID de registro inválido.']);
            }
            responder(200, $controlador->QuitarMedicamentoAjaxC($id_registro));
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