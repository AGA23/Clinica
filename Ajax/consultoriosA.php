<?php
/**
 * Ajax/consultoriosA.php
 * Endpoints JSON para la gestión de Consultorios/Sedes.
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

function validarFecha(mixed $f): bool
{
    if (!is_string($f) || $f === '') {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $f);
    return $dt !== false && $dt->format('Y-m-d') === $f;
}

function leerInt(string $key, ?int $default = null, int $min = 1): ?int
{
    $v = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
    return ($v === false || $v === null) ? $default : (int) $v;
}

/**
 * Lee un string de $_POST, recortado. Devuelve null si vacío/ausente.
 * NO aplica htmlspecialchars: eso es responsabilidad de la capa de salida.
 */
function leerString(string $key, int $maxLen = 255): ?string
{
    $v = $_POST[$key] ?? null;
    if (!is_string($v)) {
        return null;
    }
    $v = trim($v);
    if ($v === '') {
        return null;
    }
    if (mb_strlen($v) > $maxLen) {
        return null; // el caller decide si es error o default
    }
    return $v;
}

/**
 * Lee un valor de $_POST y lo valida contra un enum permitido.
 * Devuelve null si no está en la lista.
 *
 * @param array<int,string> $permitidos
 */
function leerEnum(string $key, array $permitidos): ?string
{
    $v = $_POST[$key] ?? null;
    if (!is_string($v)) {
        return null;
    }
    $v = trim($v);
    return in_array($v, $permitidos, true) ? $v : null;
}


function leerEnumNormalizado(string $key, array $permitidos): ?string
{
    $v = $_POST[$key] ?? null;
    if (!is_string($v)) {
        return null;
    }
    $v = trim($v);
    if ($v === '') {
        return null;
    }
    foreach ($permitidos as $permitido) {
        if (strcasecmp($v, $permitido) === 0) {
            return $permitido;
        }
    }
    return null;
}

/**
 * Lee un JSON array de ints positivos de $_POST.
 * Devuelve [] si falta, no es JSON, o no es array.
 *
 * @return array<int,int>
 */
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
        '[ajax/consultoriosA] action=%s | %s | %s | %s:%d',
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

if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Administrador', 'Secretario'], true)) {
    responder(403, ['success' => false, 'error' => 'Acceso no autorizado.']);
}

// CSRF opcional (si el login generó token, se exige)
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

$accionesValidas = [
    'obtenerParaEditar',
    'eliminar',
    'cambiarEstado',
    'obtenerTratamientosParaAsignar',
    'guardarTratamientosAsignados',
];

if (!in_array($accion, $accionesValidas, true)) {
    responder(400, ['success' => false, 'error' => 'Acción no reconocida.']);
}

// =====================================================================
//  DISPATCH
// =====================================================================

try {
    if (!class_exists('ConsultoriosC')) {
        throw new RuntimeException('El controlador ConsultoriosC no está disponible.');
    }

    $controlador        = new ConsultoriosC();
    $rol_sesion         = $_SESSION['rol'];
    $id_consultorio_ses = (int) ($_SESSION['id_consultorio'] ?? 0) ?: null;
    $id_usuario         = (int) ($_SESSION['id'] ?? 0);

    $estadosPermitidos = ['Disponible', 'Ocupado', 'Mantenimiento', 'Inactivo'];

    switch ($accion) {

        case 'obtenerParaEditar': {
            $id = leerInt('id_consultorio');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de consultorio inválido.']);
            }
            responder(200, $controlador->ObtenerParaEditarAjaxC($id, $rol_sesion, $id_consultorio_ses));
        }

        case 'eliminar': {
            $id = leerInt('id_consultorio');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de consultorio inválido.']);
            }
            responder(200, $controlador->BorrarConsultorioAjaxC($id, $rol_sesion));
        }

        case 'cambiarEstado': {
            $id     = leerInt('id_consultorio');
            $estado = leerEnumNormalizado('estado', $estadosPermitidos);
            $motivo = leerString('motivo', 255);
            $fecha  = $_POST['fecha'] ?? null;

            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de consultorio inválido.']);
            }
            if ($estado === null) {
                responder(400, ['success' => false, 'error' => 'Estado inválido. Valores permitidos: ' . implode(', ', $estadosPermitidos) . '.']);
            }
            // Si la fecha viene y no es válida, se rechaza. Si no viene, default a hoy.
            if ($fecha === null || $fecha === '') {
                $fecha = date('Y-m-d');
            } elseif (!validarFecha($fecha)) {
                responder(400, ['success' => false, 'error' => 'Fecha inválida.']);
            }

            responder(200, $controlador->CambiarEstadoAjaxC(
                $id, $estado, $motivo, $rol_sesion, $id_usuario, $fecha
            ));
        }

        case 'obtenerTratamientosParaAsignar': {
            $id = leerInt('id_consultorio');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de consultorio inválido.']);
            }
            responder(200, $controlador->ObtenerTratamientosParaAsignarAjaxC($id, $rol_sesion));
        }

        case 'guardarTratamientosAsignados': {
            $id = leerInt('id_consultorio');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de consultorio inválido.']);
            }
            $ids = leerArrayInts('ids_tratamientos');
            responder(200, $controlador->GuardarTratamientosAsignadosAjaxC($id, $ids, $rol_sesion));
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