<?php

ob_start(); // Inicia el buffer de salida para evitar que advertencias rompan el JSON
error_reporting(E_ALL);
ini_set('display_errors', 0); // Ocultamos errores en crudo, los formatearemos en el catch

// Rutas de carga de dependencias
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;

$loaderPath = __DIR__ . '/../loader.php';
if (file_exists($loaderPath)) require_once $loaderPath;

// Seguro extra: Forzamos la carga del Helper si el loader no lo incluyó
$helperPath = __DIR__ . '/../Helpers/DocumentosHelper.php';
if (file_exists($helperPath)) require_once $helperPath;

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

// =============================================================================
// HELPER: lectura tipada de inputs (GET + POST)
// =============================================================================
function input(string $key, string $tipo = 'string', mixed $default = null): mixed {
    $raw = $_REQUEST[$key] ?? $default;
    return match($tipo) {
        'int'    => filter_var($raw, FILTER_VALIDATE_INT) !== false ? (int)$raw : 0,
        'string' => is_string($raw) ? trim(filter_var($raw, FILTER_SANITIZE_SPECIAL_CHARS)) : (string)($default ?? ''),
        'raw'    => $raw,
        default  => $raw,
    };
}

// =============================================================================
// MIDDLEWARE GLOBAL BÁSICO DE AUTENTICACIÓN
// =============================================================================
if (!isset($_SESSION['Ingresar']) || $_SESSION['Ingresar'] !== true) {
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
    exit;
}

// =============================================================================
// ENRUTADOR (DISPATCH)
// =============================================================================
try {
    $accion = input('action');
    
    // Blindaje de clases: Verificamos si el controlador existe antes de instanciarlo
    if (!class_exists('CitasC')) {
        throw new Exception("El controlador CitasC no está cargado. Revisa tus requires.");
    }
    
    $controladorCitas = new CitasC();

    // Datos de sesión compartidos
    $rol_sesion            = (string)($_SESSION['rol'] ?? '');
    $id_usuario_sesion     = (int)($_SESSION['id'] ?? 0);
    $id_consultorio_sesion = (int)($_SESSION['id_consultorio'] ?? 0);

    $r = []; // Aquí guardaremos la respuesta de cada case

    switch ($accion) {

        case 'obtenerCitasAdmin':
            $id_con_final = ($rol_sesion === 'Administrador') ? (input('id_consultorio', 'int') ?: null) : $id_consultorio_sesion;
            $filtros = [
                'start'          => input('start') ?: date('Y-m-01'),
                'end'            => input('end')   ?: date('Y-m-t'),
                'id_doctor'      => input('id_doctor', 'int') ?: null,
                'paciente'       => input('paciente') ?: null,
                'estado'         => input('estado') ?: null,
                'id_consultorio' => $id_con_final,
            ];
            $eventos = $controladorCitas->ListarCitasCalendarioC($filtros, $rol_sesion, $id_usuario_sesion);
            // Fullcalendar requiere que se devuelva el array de eventos directamente, sin envoltorio 'success'
            if (ob_get_length()) ob_clean();
            echo json_encode(is_array($eventos) ? $eventos : []);
            exit;

        case 'obtenerDetallesCita':
            $r = $controladorCitas->ObtenerDetallesCitaAjaxC(input('id_cita', 'int'), $rol_sesion, $id_consultorio_sesion);
            break;

        case 'cancelarCita':
            $r = $controladorCitas->CancelarCitaC(input('id_cita', 'int'), input('motivo'));
            break;

        case 'finalizarCita':
            $r = $controladorCitas->FinalizarCitaC();
            break;

        case 'obtenerNombreCobertura':
            $r = $controladorCitas->ObtenerNombreCoberturaC(input('id_cita', 'int'));
            break;

        case 'cambiarEstadoSemaforo':
            $r = $controladorCitas->CambiarEstadoSemaforoC(input('id_cita', 'int'), input('estado'));
            break;

        case 'obtenerDoctoresPorConsultorio':
            $id_con = ($rol_sesion === 'Secretario') ? $id_consultorio_sesion : input('id_consultorio', 'int');
            $metodo = method_exists('DoctoresM', 'ListarDoctoresPorConsultorioM') ? 'ListarDoctoresPorConsultorioM' : 'ListarDoctoresM';
            $doctores = ($metodo === 'ListarDoctoresPorConsultorioM') ? DoctoresM::$metodo($id_con) : (new DoctoresM())->ListarDoctoresM();
            $r = ['success' => true, 'data' => ['doctores' => is_array($doctores) ? $doctores : []]];
            break;

        case 'obtenerTratamientosPorConsultorio':
            $id_con = ($rol_sesion === 'Secretario') ? $id_consultorio_sesion : input('id_consultorio', 'int');
            $tratamientos = TratamientosM::ObtenerTratamientosPorConsultorioM($id_con);
            $r = ['success' => true, 'data' => ['tratamientos' => is_array($tratamientos) ? $tratamientos : []]];
            break;

        case 'obtenerConfiguracionClinica':
            $stmt = ConexionBD::getInstancia()->prepare("SELECT horaE, horas FROM inicio LIMIT 1");
            $stmt->execute();
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            $r = ['success' => true, 'data' => ['apertura' => $res['horaE'] ?? '08:00:00', 'cierre' => $res['horas'] ?? '20:00:00']];
            break;

        case 'obtenerHorarioConsultorio':
            // Fallback global de sede, necesario para el filtro superior del calendario
            $stmt = ConexionBD::getInstancia()->prepare("SELECT horaE, horas FROM inicio LIMIT 1");
            $stmt->execute();
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            $r = ['success' => true, 'data' => ['apertura' => $res['horaE'] ?? '08:00:00', 'cierre' => $res['horas'] ?? '20:00:00']];
            break;

        case 'obtenerAfiliacionesPaciente':
            $r = $controladorCitas->ObtenerAfiliacionesPacienteAjaxC(input('id_paciente', 'int'));
            break;

        case 'obtenerHorariosDisponibles':
            $horarios = $controladorCitas->ObtenerHorariosDisponiblesC(input('id_doctor', 'int'), input('fecha'));
            $r = ['success' => true, 'data' => ['horarios' => is_array($horarios) ? $horarios : []]];
            break;

        case 'eliminarBloqueo':
            $r = (new BloqueosC())->EliminarBloqueoC();
            break;

        default:
            $r = ['success' => false, 'error' => "Acción '{$accion}' no reconocida."];
            break;
    }

    // 1. Limpiamos cualquier texto basura que se haya colado (warnings, espacios en blanco, etc)
    if (ob_get_length()) ob_clean();
    
    // 2. Enviamos la respuesta limpia
    echo json_encode($r);
    exit;

} catch (Throwable $e) {
    // CAPTURADOR MAESTRO DE ERRORES
    // 1. Lo registramos en el servidor
    error_log("AJAX ERROR FATAL [{$accion}]: " . $e->getMessage() . " en " . $e->getFile() . " línea " . $e->getLine());
    
    // 2. Limpiamos el buffer
    if (ob_get_length()) ob_clean();
    
    // 3. Enviamos un JSON controlado. Al no usar http_response_code(500), 
    //    el JavaScript lo procesará como "success" de AJAX y leerá este mensaje:
    echo json_encode([
        'success' => false, 
        'error'   => "⚠️ ERROR PHP: " . $e->getMessage() . " | Archivo: " . basename($e->getFile()) . " | Línea: " . $e->getLine()
    ]);
    exit;
}