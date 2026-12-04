<?php
/**
 * Ajax/plantillas-documentosA.php
 * Endpoint para la gestión de Plantillas de Documentos Médicos.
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

/**
 * Lee un string sin aplicar htmlspecialchars.
 * FIX: Evita corromper datos con caracteres especiales (&, <, >).
 */
function leerString(string $key, int $maxLen = 255, ?string $default = null): ?string
{
    $v = $_POST[$key] ?? null;
    if (!is_string($v)) {
        return $default;
    }
    $v = trim($v);
    if ($v === '') {
        return $default;
    }
    if (mb_strlen($v) > $maxLen) {
        return $default;
    }
    return $v;
}

function logError(string $action, Throwable $e): void
{
    error_log(sprintf(
        '[ajax/plantillas-documentosA] action=%s | %s | %s | %s:%d',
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

// POST obligatorio
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['success' => false, 'error' => 'Método no permitido.']);
}

// Roles permitidos
$rolesPermitidos = ['Administrador', 'Secretario', 'Doctor'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos, true)) {
    responder(403, ['success' => false, 'error' => 'Acceso no autorizado.']);
}

// CSRF opcional
$csrfSession = $_SESSION['csrf_token'] ?? null;
if (is_string($csrfSession) && $csrfSession !== '') {
    $csrfEnviado = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($csrfEnviado) || !hash_equals($csrfSession, $csrfEnviado)) {
        responder(403, ['success' => false, 'error' => 'Token CSRF inválido.']);
    }
}

// =====================================================================
//  ACCIÓN + WHITELIST
// =====================================================================

$accion = $_POST['action'] ?? $_POST['accion'] ?? '';
if (!is_string($accion) || $accion === '') {
    responder(400, ['success' => false, 'error' => 'Acción no especificada.']);
}

$accionesValidas = ['listar', 'obtener', 'eliminar', 'obtenerEjemplo'];
if (!in_array($accion, $accionesValidas, true)) {
    responder(400, ['success' => false, 'error' => 'Acción no reconocida.']);
}

// =====================================================================
//  DISPATCH
// =====================================================================

try {
    if (!class_exists('PlantillasDocumentosC')) {
        throw new RuntimeException('El controlador PlantillasDocumentosC no está disponible.');
    }

    $controlador = new PlantillasDocumentosC();

    switch ($accion) {

        case 'listar': {
            $plantillas = $controlador->ListarPlantillasC();
            responder(200, ["data" => is_array($plantillas) ? $plantillas : []]);
        }

        case 'obtener': {
            // FIX: Permite strings ("def_receta") sin corromper con htmlspecialchars
            $id = leerString('id_plantilla', 100);
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de plantilla no válido.']);
            }
            $plantilla = $controlador->ObtenerPlantillaPorIdC($id);
            responder(200, $plantilla ?: []);
        }

        case 'eliminar': {
            // SEGURIDAD ESTRICTA: Solo Administrador
            if ($_SESSION['rol'] !== 'Administrador') {
                responder(403, ['success' => false, 'error' => 'Solo el administrador puede eliminar plantillas.']);
            }

            $id = leerInt('id_plantilla');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de plantilla no válido.']);
            }
            responder(200, $controlador->BorrarPlantillaC($id));
        }

        case 'obtenerEjemplo': {
            $tipo = leerString('tipo', 50);
            
            // Validación del enum (defensa en profundidad)
            $tiposPermitidos = ['receta', 'certificado', 'orden', 'hoja_servicio'];
            if ($tipo === null || !in_array($tipo, $tiposPermitidos, true)) {
                responder(400, ['success' => false, 'error' => 'Tipo de plantilla no válido.']);
            }

            $ejemplo = $controlador->ObtenerEjemploPlantillaC($tipo);
            $placeholders = $controlador->ObtenerPlaceholdersC($tipo);
            
            responder(200, [
                'success'      => true,
                'ejemplo'      => $ejemplo,
                'placeholders' => $placeholders
            ]);
        }
    }

    // Inalcanzable si whitelist y switch están sincronizados
    responder(500, ['success' => false, 'error' => 'Acción no implementada.']);

} catch (Throwable $e) {
    logError($accion, $e);
    responder(500, [
        'data'  => [],
        'error' => 'Error interno en el servidor.',
        ...($isDev ? ['debug' => $e->getMessage()] : []),
    ]);
}