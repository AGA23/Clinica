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

function validarFecha(mixed $f): bool
{
    if (!is_string($f) || $f === '') {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $f);
    return $dt !== false && $dt->format('Y-m-d') === $f;
}

function leerFecha(string $key, ?string $default = null): ?string
{
    $v = $_POST[$key] ?? null;
    return validarFecha($v) ? $v : $default;
}

function leerInt(string $key, ?int $default = null, int $min = 1): ?int
{
    $v = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
    return ($v === false || $v === null) ? $default : (int) $v;
}

/**
 * Resuelve el consultorio:
 *   - Secretario   → siempre el suyo (ignora override).
 *   - Administrador → prioriza $idEspecifico (click en el gráfico) sobre $idGlobal (filtro del form).
 */
function resolverConsultorio(?int $idGlobal, ?int $idEspecifico = null): ?int
{
    if (($_SESSION['rol'] ?? null) === 'Secretario') {
        $propio = (int) ($_SESSION['id_consultorio'] ?? 0);
        return $propio > 0 ? $propio : null;
    }
    if ($idEspecifico !== null && $idEspecifico > 0) {
        return $idEspecifico;
    }
    return ($idGlobal !== null && $idGlobal > 0) ? $idGlobal : null;
}

function logError(string $action, Throwable $e): void
{
    error_log(sprintf(
        '[ajax/reportesA] action=%s | %s | %s | %s:%d',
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
    responder(403, ['success' => false, 'error' => 'Acceso no permitido.']);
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

$accion = $_POST['action'] ?? $_POST['accion'] ?? '';
if (!is_string($accion) || $accion === '') {
    responder(400, ['success' => false, 'error' => 'Acción no especificada.']);
}

$accionesValidas = [
    'obtener_perfil_paciente',
    'obtenerRankingDoctores',
    'obtenerRankingPacientes',
    'obtenerPerfilDoctor',
    'obtenerTratamientosConsultorio',
    'obtenerMedicamentosRecetados',
];

if (!in_array($accion, $accionesValidas, true)) {
    responder(400, ['success' => false, 'error' => 'Acción no reconocida.']);
}

// =====================================================================
//  DISPATCH
// =====================================================================

try {
    if (!class_exists('ReportesC') || !class_exists('ReportesM')) {
        throw new RuntimeException('Controlador o modelo no disponible.');
    }

    switch ($accion) {

        case 'obtener_perfil_paciente': {
            $id    = leerInt('id_paciente');
            $desde = leerFecha('desde',  date('Y-m-01'));
            $hasta = leerFecha('hasta',  date('Y-m-t'));

            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de paciente inválido.']);
            }

            $controlador = new ReportesC();
            responder(200, $controlador->ObtenerPerfilPacienteAjaxC($id, $desde, $hasta));
        }

        case 'obtenerRankingDoctores': {
            $desde  = leerFecha('fecha_desde', date('Y-m-01'));
            $hasta  = leerFecha('fecha_hasta', date('Y-m-t'));
            $idCons = resolverConsultorio(leerInt('id_consultorio'));

            $eficiencia = ReportesM::EficienciaDoctores($desde, $hasta, $idCons);
            $eficiencia = is_array($eficiencia) ? $eficiencia : [];

            responder(200, [
                'success' => true,
                'data'    => $eficiencia,
                'total'   => count($eficiencia),
            ]);
        }

        case 'obtenerRankingPacientes': {
            $desde  = leerFecha('fecha_desde', date('Y-m-01'));
            $hasta  = leerFecha('fecha_hasta', date('Y-m-t'));
            $idCons = resolverConsultorio(leerInt('id_consultorio'));

            $pacientes = ReportesM::RankingPacientes($desde, $hasta, $idCons);
            $pacientes = is_array($pacientes) ? $pacientes : [];

            responder(200, [
                'success' => true,
                'data'    => $pacientes,
                'total'   => count($pacientes),
            ]);
        }

        case 'obtenerPerfilDoctor': {
            $id    = leerInt('id_doctor');
            $desde = leerFecha('fecha_desde');
            $hasta = leerFecha('fecha_hasta');

            if ($id === null) {
                responder(400, ['success' => false, 'error' => 'ID de doctor inválido.']);
            }
            if ($desde === null || $hasta === null) {
                responder(400, ['success' => false, 'error' => 'Fechas inválidas.']);
            }

            $perfil = ReportesM::ObtenerPerfilCompletoDoctorReportes($id, $desde, $hasta);
            if ($perfil === null) {
                responder(404, ['success' => false, 'error' => 'Doctor no encontrado.']);
            }

            responder(200, ['success' => true, 'data' => $perfil]);
        }

        case 'obtenerTratamientosConsultorio': {
            $desde            = leerFecha('fecha_desde', date('Y-m-01'));
            $hasta            = leerFecha('fecha_hasta', date('Y-m-t'));
            $idConsEspecifico = leerInt('id_consultorio_especifico');  // ← nuevo: click del gráfico
            $idConsGlobal     = leerInt('id_consultorio');             // ← filtro global del form
            $idCons           = resolverConsultorio($idConsGlobal, $idConsEspecifico);

            $tratamientos = ReportesM::TratamientosPorConsultorio($desde, $hasta, $idCons, true);
            $tratamientos = is_array($tratamientos) ? $tratamientos : [];

            responder(200, [
                'success' => true,
                'data'    => $tratamientos,
                'total'   => count($tratamientos),
            ]);
        }

        case 'obtenerMedicamentosRecetados': {
            $desde  = leerFecha('fecha_desde', date('Y-m-01'));
            $hasta  = leerFecha('fecha_hasta', date('Y-m-t'));
            $idCons = resolverConsultorio(leerInt('id_consultorio'));

            $limit = leerInt('limit', 20, 1);
            $limit = max(1, min($limit, 100));

            $medicamentos = ReportesM::MedicamentosMasRecetados($desde, $hasta, $idCons, $limit);
            $medicamentos = is_array($medicamentos) ? $medicamentos : [];

            responder(200, [
                'success' => true,
                'data'    => $medicamentos,
                'total'   => count($medicamentos),
            ]);
        }
    }

    responder(500, ['success' => false, 'error' => 'Acción no implementada.']);

} catch (ReporteDatosInvalidosException $e) {
    responder(400, ['success' => false, 'error' => $e->getMessage()]);
} catch (ReporteNoAutorizadoException $e) {
    responder(403, ['success' => false, 'error' => $e->getMessage()]);
} catch (ReportePersistenciaException $e) {
    logError($accion, $e);
    responder(500, ['success' => false, 'error' => 'Error interno del servidor.']);
} catch (Throwable $e) {
    logError($accion, $e);
    responder(500, ['success' => false, 'error' => 'Error interno del servidor.']);
}