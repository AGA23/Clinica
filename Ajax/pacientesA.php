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

/**
 * Lee un string de $_POST sin aplicar htmlspecialchars.
 * FIX: antes se aplicaba FILTER_SANITIZE_SPECIAL_CHARS en el endpoint
 * y corrompía los datos guardados (ej: "&" quedaba como "&amp;").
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

function logError(string $accion, Throwable $e): void
{
    error_log(sprintf(
        '[ajax/pacientesA] action=%s | %s | %s | %s:%d',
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

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['success' => false, 'error' => 'Método no permitido.']);
}

if (!isset($_SESSION['rol'])) {
    responder(403, ['success' => false, 'error' => 'Acceso no autorizado.']);
}

// CSRF opcional (si existe token en sesión, se exige)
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

$accionesValidas = [
    'obtener',
    'eliminar',
    'verificarUsuario',
    'obtenerPlanes',
    'sugerirCambio',
    'validarCondicionDoctor',
    'eliminarCondicionClinica',
];

if (!in_array($accion, $accionesValidas, true)) {
    responder(400, ['success' => false, 'error' => 'Acción no reconocida.']);
}

// =====================================================================
//  DISPATCH
// =====================================================================

try {
    if (!class_exists('PacientesC')) {
        throw new RuntimeException('El controlador PacientesC no está disponible.');
    }

    $controlador = new PacientesC();
    $rol         = (string) $_SESSION['rol'];

    switch ($accion) {

        case 'obtener': {
            $id = leerInt('id_paciente');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de paciente inválido.']);
            }
            responder(200, $controlador->ObtenerPacienteAjaxC($id));
        }

        case 'eliminar': {
            if (!in_array($rol, ['Administrador', 'Secretario'], true)) {
                responder(403, ['success' => false, 'error' => 'Permiso denegado para eliminar.']);
            }

            $id = leerInt('id_paciente');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de paciente inválido.']);
            }

            // FIX: sin htmlspecialchars. La ruta es un path literal.
            $rutaFoto = leerString('ruta_foto', 255, '');

            responder(200, $controlador->BorrarPacienteAjaxC($id, $rutaFoto));
        }

        case 'verificarUsuario': {
            // FIX: sin htmlspecialchars. Un usuario "juan&maria" es válido como string.
            $usuario = leerString('usuario', 100);
            if ($usuario === null) {
                responder(400, ['success' => false, 'error' => 'Usuario no proporcionado.']);
            }
            responder(200, $controlador->VerificarUsuarioAjaxC($usuario));
        }

        case 'obtenerPlanes': {
            $id = leerInt('id_obra_social');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'Obra social inválida.']);
            }
            responder(200, $controlador->ObtenerPlanesAjaxC($id));
        }

        case 'sugerirCambio': {
            $id         = leerInt('id_paciente');
            // FIX: sin htmlspecialchars. El campo es un enum ('alergia','enfermedad',...).
            $campo      = leerString('campo', 50);
            $sugerencia = leerString('sugerencia', 1000);

            if ($id === null || $campo === null || $sugerencia === null) {
                responder(400, ['success' => false, 'error' => 'Faltan datos para la sugerencia.']);
            }

            // Defensa en profundidad: validar el enum del campo
            $camposPermitidos = ['alergia', 'enfermedad', 'antecedente', 'habito'];
            if (!in_array($campo, $camposPermitidos, true)) {
                responder(400, ['success' => false, 'error' => 'Campo de sugerencia inválido.']);
            }

            responder(200, $controlador->GuardarSugerenciaCambioAjaxC($id, $campo, $sugerencia));
        }

        case 'validarCondicionDoctor': {
            if ($rol !== 'Doctor') {
                responder(403, ['success' => false, 'error' => 'Permiso denegado. Solo doctores pueden validar.']);
            }

            $idCondicion = leerInt('id_condicion');
            $idUsuario   = (int) ($_SESSION['id'] ?? 0);

            if ($idCondicion === null || $idUsuario <= 0) {
                responder(400, ['success' => false, 'error' => 'Datos incompletos para validación.']);
            }

            responder(200, $controlador->ValidarCondicionClinicaDoctorAjaxC($idCondicion, $idUsuario));
        }

        case 'eliminarCondicionClinica': {
            if (!in_array($rol, ['Administrador', 'Doctor'], true)) {
                responder(403, ['success' => false, 'error' => 'Permiso denegado.']);
            }

            $id = leerInt('id_condicion');
            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de condición inválido.']);
            }
            responder(200, $controlador->EliminarCondicionClinicaAjaxC($id));
        }
    }

    // Inalcanzable si whitelist y switch están sincronizados
    responder(500, ['success' => false, 'error' => 'Acción no implementada.']);

} catch (Throwable $e) {
    logError($accion, $e);
    responder(500, [
        'success' => false,
        'error'   => 'Error interno del servidor al procesar la petición.',
        ...($isDev ? ['debug' => $e->getMessage()] : []),
    ]);
}