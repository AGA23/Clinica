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
$loaderPath = __DIR__ . '/../loader.php';
if (file_exists($loaderPath)) {
    require_once $loaderPath;
}
$helperPath = __DIR__ . '/../Helpers/DocumentosHelper.php';
if (file_exists($helperPath)) {
    require_once $helperPath;
}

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

/**
 * Lee un entero de $_POST o $_GET. Rechaza si no es válido.
 */
function leerInt(string $key, ?int $default = null, int $min = 0): ?int
{
    $fuente = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
    $v = $fuente[$key] ?? null;
    if ($v === null) {
        return $default;
    }
    $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
    return ($n === false) ? $default : (int) $n;
}

/**
 * Lee un string de $_POST o $_GET. NO aplica htmlspecialchars:
 * los datos se guardan tal cual y se escapan en la vista.
 */
function leerString(string $key, int $maxLen = 255, ?string $default = null): ?string
{
    $fuente = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
    $v = $fuente[$key] ?? null;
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

/**
 * Lee un valor de $_POST y lo valida contra un enum permitido.
 *
 * @param array<int,string> $permitidos
 */
function leerEnum(string $key, array $permitidos, ?string $default = null): ?string
{
    $v = $_POST[$key] ?? null;
    if (!is_string($v)) {
        return $default;
    }
    $v = trim($v);
    return in_array($v, $permitidos, true) ? $v : $default;
}

function logError(string $accion, Throwable $e): void
{
    error_log(sprintf(
        '[ajax/citasA] action=%s | %s | %s | %s:%d',
        $accion,
        get_class($e),
        $e->getMessage(),
        basename($e->getFile()),
        $e->getLine()
    ));
}

// =====================================================================
//  AUTENTICACIÓN
// =====================================================================

if (!isset($_SESSION['Ingresar']) || $_SESSION['Ingresar'] !== true) {
    responder(403, ['success' => false, 'error' => 'Acceso no autorizado.']);
}

// =====================================================================
//  ACCIÓN Y WHITELIST
// =====================================================================

$accion = $_POST['action'] ?? $_GET['action'] ?? '';
if (!is_string($accion) || $accion === '') {
    responder(400, ['success' => false, 'error' => 'Acción no especificada.']);
}

/**
 * Acciones permitidas.
 * Las de "solo lectura" se permiten por GET (FullCalendar las usa así).
 * Las de escritura SOLO se permiten por POST.
 */
$accionesLectura = [
    'obtenerConfiguracionClinica',
    'obtenerConsultoriosPorDoctor',
    'obtenerCitasAdmin',
    'obtenerDetallesCita',
    'obtenerNombreCobertura',
    'obtenerDoctoresPorConsultorio',
    'obtenerTratamientosPorConsultorio',
    'obtenerHorarioConsultorio',
    'obtenerAfiliacionesPaciente',
    'obtenerHorariosDisponibles',
];

$accionesEscritura = [
    'cancelarCita',
    'finalizarCita',
    'cambiarEstadoSemaforo',
    'eliminarBloqueo',
];

$todas = array_merge($accionesLectura, $accionesEscritura);

if (!in_array($accion, $todas, true)) {
    responder(400, ['success' => false, 'error' => 'Acción no reconocida.']);
}

// Validación de método según tipo de acción
$esEscritura = in_array($accion, $accionesEscritura, true);
$esPost      = ($_SERVER['REQUEST_METHOD'] === 'POST');

if ($esEscritura && !$esPost) {
    responder(405, ['success' => false, 'error' => 'Esta acción requiere POST.']);
}

// CSRF opcional (si existe token en sesión, se exige)
$csrfSession = $_SESSION['csrf_token'] ?? null;
if (is_string($csrfSession) && $csrfSession !== '') {
    
    $csrfEnviado = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    
    if (!is_string($csrfEnviado) || !hash_equals($csrfSession, $csrfEnviado)) {
        responder(403, ['success' => false, 'error' => 'Token CSRF inválido.']);
    }
}

// =====================================================================
//  DISPATCH
// =====================================================================

try {
    if (!class_exists('CitasC')) {
        throw new RuntimeException('El controlador CitasC no está cargado.');
    }

    $controladorCitas      = new CitasC();
    $rol_sesion            = (string) ($_SESSION['rol'] ?? '');
    $id_usuario_sesion     = (int) ($_SESSION['id'] ?? 0);
    $id_consultorio_sesion = (int) ($_SESSION['id_consultorio'] ?? 0);

    switch ($accion) {

        // =============================================================
        //  LECTURAS
        // =============================================================

        case 'obtenerConfiguracionClinica': {
            if (!class_exists('InicioM')) {
                responder(500, ['success' => false, 'error' => 'Modelo de configuración no disponible.']);
            }
            $config = InicioM::MostrarInicioM("inicio", "1");
            responder(200, ['success' => true, 'data' => $config ?: []]);
        }

        case 'obtenerConsultoriosPorDoctor': {
            if ($rol_sesion === 'Doctor') {
                $stmt = ConexionBD::getInstancia()->prepare(
                    "SELECT id FROM doctores WHERE id_usuario = :u AND eliminado_en IS NULL LIMIT 1"
                );
                $stmt->execute([':u' => $id_usuario_sesion]);
                $id_doctor = (int) ($stmt->fetchColumn() ?: 0);
            } else {
                $id_doctor = leerInt('id_doctor', 0, 1) ?? 0;
            }

            if ($id_doctor <= 0) {
                responder(400, ['success' => false, 'error' => 'Doctor inválido o sin perfil.']);
            }

            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT c.id, c.nombre
                   FROM consultorios c
                   JOIN doctor_consultorio dc ON dc.id_consultorio = c.id
                  WHERE dc.id_doctor = :d
                    AND dc.estado = 'Activo'
                    AND c.estado NOT IN ('Inactivo','Mantenimiento')
                  ORDER BY c.nombre"
            );
            $stmt->execute([':d' => $id_doctor]);
            responder(200, [
                'success' => true,
                'data'    => ['consultorios' => $stmt->fetchAll(PDO::FETCH_ASSOC)],
            ]);
        }

        case 'obtenerCitasAdmin': {
            // Filtro de sede según rol
            if ($rol_sesion === 'Administrador') {
                $id_con_final = leerInt('id_consultorio', null, 1);
            } elseif ($rol_sesion === 'Secretario') {
                $id_con_final = $id_consultorio_sesion ?: null;
            } else {
                $id_con_final = null;
            }

            $filtros = [
                'start'          => leerString('start', 30) ?: date('Y-m-01'),
                'end'            => leerString('end',   30) ?: date('Y-m-t'),
                'id_doctor'      => leerInt('id_doctor', null, 1),
                'paciente'       => leerString('paciente', 100),
                'estado'         => leerEnum('estado',
                                        ['Pendiente','Cancelada','Completada','Ausente','En Espera','En Curso'],
                                        null),
                'id_consultorio' => $id_con_final,
            ];

            $eventos = $controladorCitas->ListarCitasCalendarioC($filtros, $rol_sesion, $id_usuario_sesion);
            responder(200, is_array($eventos) ? $eventos : []);
        }

        case 'obtenerDetallesCita': {
            $id = leerInt('id_cita', 0, 1) ?? 0;
            if ($id <= 0) {
                responder(400, ['success' => false, 'error' => 'ID de cita inválido.']);
            }
            responder(200, $controladorCitas->ObtenerDetallesCitaAjaxC($id, $rol_sesion, $id_consultorio_sesion));
        }

        case 'obtenerNombreCobertura': {
            $id = leerInt('id_cita', 0, 1) ?? 0;
            if ($id <= 0) {
                responder(400, ['success' => false, 'error' => 'ID de cita inválido.']);
            }
            responder(200, $controladorCitas->ObtenerNombreCoberturaC($id));
        }

        case 'obtenerDoctoresPorConsultorio': {
            $id_con = ($rol_sesion === 'Secretario')
                ? $id_consultorio_sesion
                : (leerInt('id_consultorio', 0, 1) ?? 0);
            responder(200, $controladorCitas->ObtenerDoctoresPorConsultorioC($id_con));
        }

        case 'obtenerTratamientosPorConsultorio': {
            $id_con = ($rol_sesion === 'Secretario')
                ? $id_consultorio_sesion
                : (leerInt('id_consultorio', 0, 1) ?? 0);
            responder(200, $controladorCitas->ObtenerTratamientosPorConsultorioC($id_con));
        }

        case 'obtenerHorarioConsultorio': {
            if (!class_exists('ConsultoriosM')) {
                responder(500, ['success' => false, 'error' => 'Modelo de consultorios no disponible.']);
            }
            $id_con = leerInt('id_consultorio', 0, 1) ?? 0;
            if ($id_con <= 0) {
                responder(400, ['success' => false, 'error' => 'ID de consultorio inválido.']);
            }
            $horarios = ConsultoriosM::ObtenerHorarioConsultorioM($id_con);
            responder(200, ['success' => true, 'data' => is_array($horarios) ? $horarios : []]);
        }

        case 'obtenerAfiliacionesPaciente': {
            $id = leerInt('id_paciente', 0, 1) ?? 0;
            if ($id <= 0) {
                responder(400, ['success' => false, 'error' => 'ID de paciente inválido.']);
            }
            responder(200, $controladorCitas->ObtenerAfiliacionesPacienteAjaxC($id));
        }

        case 'obtenerHorariosDisponibles': {
            $id_doctor = leerInt('id_doctor', 0, 1) ?? 0;
            $fecha     = leerString('fecha', 30);
            $id_con    = ($rol_sesion === 'Secretario')
                ? $id_consultorio_sesion
                : (leerInt('id_consultorio', 0, 1) ?? 0);

            if ($id_doctor <= 0 || $id_con <= 0 || !$fecha) {
                responder(400, ['success' => false, 'error' => 'Faltan datos obligatorios para calcular disponibilidad.']);
            }

            // Validar formato de fecha
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
            if ($dt === false || $dt->format('Y-m-d') !== $fecha) {
                responder(400, ['success' => false, 'error' => 'Fecha inválida.']);
            }

            $info = $controladorCitas->ObtenerHorariosDisponiblesC($id_doctor, $id_con, $fecha);
            responder(200, [
                'success' => true,
                'data'    => [
                    'horarios'   => is_array($info['horarios']   ?? null) ? $info['horarios']   : [],
                    'rango_base' => $info['rango_base'] ?? null,
                    'trabaja'    => (bool) ($info['trabaja'] ?? false),
                ],
            ]);
        }

        // =============================================================
        //  ESCRITURAS
        // =============================================================

        case 'cancelarCita': {
            $id     = leerInt('id_cita', 0, 1) ?? 0;
            $motivo = leerString('motivo', 255) ?? 'Sin motivo indicado.';
            if ($id <= 0) {
                responder(400, ['success' => false, 'error' => 'ID de cita inválido.']);
            }
            responder(200, $controladorCitas->CancelarCitaC($id, $motivo));
        }

        case 'finalizarCita': {
            // Este pasa $_POST completo al controlador porque incluye muchos
            // campos (observaciones, recetas, tratamientos, documentos, etc.).
            responder(200, $controladorCitas->FinalizarCitaC($_POST));
        }

        case 'cambiarEstadoSemaforo': {
            $id     = leerInt('id_cita', 0, 1) ?? 0;
            $estado = leerEnum('estado',
                ['Pendiente','En Espera','En Curso','Completada','Ausente','Cancelada'],
                null);

            if ($id <= 0) {
                responder(400, ['success' => false, 'error' => 'ID de cita inválido.']);
            }
            if ($estado === null) {
                responder(400, ['success' => false, 'error' => 'Estado inválido.']);
            }
            responder(200, $controladorCitas->CambiarEstadoSemaforoC($id, $estado));
        }

        case 'eliminarBloqueo': {
            if (!class_exists('BloqueosC')) {
                responder(500, ['success' => false, 'error' => 'Controlador de bloqueos no disponible.']);
            }
            responder(200, (new BloqueosC())->EliminarBloqueoC());
        }
    }

    // Inalcanzable si whitelist y switch están sincronizados
    responder(500, ['success' => false, 'error' => 'Acción no implementada.']);

} catch (Throwable $e) {
    logError($accion ?? '-', $e);
    responder(500, [
        'success' => false,
        'error'   => 'Error interno del servidor. Contacte a soporte.',
        ...($isDev ? ['debug' => $e->getMessage()] : []),
    ]);
}