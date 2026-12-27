<?php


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
 * Lee un JSON de horarios de $_POST y valida la estructura mínima.
 * Devuelve [] si falta, no es JSON, o algún item no tiene el formato correcto.
 *
 * @return array<int,array{dia_semana:int,hora_inicio:string,hora_fin:string}>
 */
function leerArrayHorarios(string $key): array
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
        if (!is_array($item)) continue;
        $dia  = filter_var($item['dia_semana'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 7]]);
        $ini  = $item['hora_inicio'] ?? null;
        $fin  = $item['hora_fin']    ?? null;
        if ($dia === false || $dia === null) continue;
        if (!is_string($ini) || !is_string($fin)) continue;
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $ini)) continue;
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $fin)) continue;
        $out[] = [
            'dia_semana'  => (int) $dia,
            'hora_inicio' => $ini,
            'hora_fin'    => $fin,
        ];
    }
    return $out;
}

/**
 * Lee un JSON array de ints positivos de $_POST.
 *
 * @return array<int,int>
 */
function leerArrayInts(string $key): array
{
    $raw = $_POST[$key] ?? null;
    $decoded = is_string($raw) ? json_decode($raw) : null;
    if (!is_array($decoded) || count($decoded) > 10000) {
        responder(400, ['success' => false, 'error' => 'Lista de tratamientos inválida.']);
    }
    $out = [];
    foreach ($decoded as $item) {
        if ((!is_int($item) && !is_string($item)) ||
            !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$item) || (int)$item > 2147483647) {
            responder(400, ['success' => false, 'error' => 'Identificador de tratamiento inválido.']);
        }
        $out[] = (int)$item;
    }
    return array_values(array_unique($out));
}

function logError(string $action, Throwable $e): void
{
    error_log(sprintf(
        '[ajax/doctoresA] action=%s | %s | %s | %s:%d',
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

// POST obligatorio (mantiene el JS actual que usa $.post)
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['success' => false, 'error' => 'Método no permitido.']);
}

// Sesión con rol administrativo o médico
$rolesPermitidos = ['Administrador', 'Secretario'];
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos, true)) {
    responder(403, ['success' => false, 'error' => 'Acceso denegado.']);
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
//  ACCIÓN (compatibilidad: el JS actual envía ?action= en la query)
// =====================================================================

$accion = $_POST['action'] ?? $_POST['accion'] ?? $_GET['action'] ?? $_GET['accion'] ?? '';
if (!is_string($accion) || $accion === '') {
    responder(400, ['success' => false, 'error' => 'Acción no especificada.']);
}

$accionesValidas = [
    'obtener',
    'eliminar',
    'obtenerHorariosConLimites',
    'guardarHorarios',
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
    if (!class_exists('DoctoresC')) {
        throw new RuntimeException('El controlador DoctoresC no está disponible.');
    }

    $controlador        = new DoctoresC();
    $rol_sesion         = $_SESSION['rol'];
    $id_consultorio_ses = isset($_SESSION['id_consultorio']) ? (int) $_SESSION['id_consultorio'] : null;
    $id_usuario_ses     = isset($_SESSION['id']) ? (int) $_SESSION['id'] : null;

    switch ($accion) {

        case 'obtener': {
            $id = leerInt('id_doctor');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de doctor inválido.']);
            }
            responder(200, $controlador->ObtenerDoctorAjaxC($id, $rol_sesion, $id_consultorio_ses));
        }

        case 'eliminar': {
            $id = leerInt('id_doctor');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de doctor inválido.']);
            }
            responder(200, $controlador->BorrarDoctorAjaxC($id, $rol_sesion, $id_usuario_ses));
        }

        case 'obtenerHorariosConLimites': {
            $idDoctor = leerInt('id_doctor');
            $idCon    = leerInt('id_consultorio');
            if ($idDoctor === null || $idCon === null) {
                responder(400, ['success' => false, 'error' => 'Parámetros inválidos.']);
            }
            responder(200, $controlador->ObtenerHorariosConLimitesAjaxC($idDoctor, $idCon));
        }

        case 'guardarHorarios': {
            $idDoctor = leerInt('id_doctor');
            $idConObj = leerInt('id_consultorio');
            if ($idDoctor === null || $idConObj === null) {
                responder(400, ['success' => false, 'error' => 'ID de doctor o consultorio inválido.']);
            }

            $horarios = leerArrayHorarios('horarios');
            // Si el usuario desmarcó todos los días, $horarios = [] es válido.
            // Pero si el JSON era basura (formato incorrecto), también es [].
            // Para distinguir: si el raw no era '[]' pero el decoded falló, rechazar.
            $raw = $_POST['horarios'] ?? '';
            $decoded = is_string($raw) ? json_decode($raw) : null;
            $decodedOk = is_array($decoded) && count($decoded) === count($horarios);
            if (!$decodedOk) {
                responder(400, ['success' => false, 'error' => 'Formato de horarios inválido.']);
            }

            responder(200, $controlador->GuardarHorariosDoctorAjaxC(
                $idDoctor, $idConObj, $horarios, $rol_sesion, $id_consultorio_ses
            ));
        }

        case 'obtenerTratamientosParaAsignar': {
            $idDoctor = leerInt('id_doctor');
            if ($idDoctor === null) {
                responder(400, ['success' => false, 'error' => 'ID de doctor inválido.']);
            }
            responder(200, $controlador->ObtenerTratamientosParaAsignarAjaxC(
                $idDoctor, $rol_sesion, $id_consultorio_ses
            ));
        }

        case 'guardarTratamientosAsignados': {
            $idDoctor = leerInt('id_doctor');
            if ($idDoctor === null) {
                responder(400, ['success' => false, 'error' => 'ID de doctor inválido.']);
            }
            $ids = leerArrayInts('ids_tratamientos');
            $esperados = leerArrayInts('asignacion_original');
            responder(200, $controlador->GuardarTratamientosAsignadosAjaxC(
                $idDoctor, $ids, $rol_sesion, $id_consultorio_ses, $esperados
            ));
        }
    }

    // Inalcanzable si el whitelist y el switch están sincronizados
    responder(500, ['success' => false, 'error' => 'Acción no implementada.']);

} catch (Throwable $e) {
    logError($accion, $e);
    responder(500, [
        'success' => false,
        'error'   => 'Error interno del servidor. Contacte soporte.',
        ...($isDev ? ['debug' => $e->getMessage()] : []),
    ]);
}