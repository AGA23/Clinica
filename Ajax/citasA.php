<?php

ob_start(); 
error_reporting(E_ALL);
ini_set('display_errors', 0); 

/* Carga de dependencias y constantes */
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;

$loaderPath = __DIR__ . '/../loader.php';
if (file_exists($loaderPath)) require_once $loaderPath;

$helperPath = __DIR__ . '/../Helpers/DocumentosHelper.php';
if (file_exists($helperPath)) require_once $helperPath;

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

/**
 * HELPER: Lectura tipada de inputs.
 */
function input(string $key, string $tipo = 'string', mixed $default = null): mixed {
    $raw = $_REQUEST[$key] ?? $default;
    return match($tipo) {
        'int'    => filter_var($raw, FILTER_VALIDATE_INT) !== false ? (int)$raw : 0,
        'string' => is_string($raw) ? trim(filter_var($raw, FILTER_SANITIZE_SPECIAL_CHARS)) : (string)($default ?? ''),
        'raw'    => $raw,
        default  => $raw,
    };
}

/**
 * MIDDLEWARE: Verifica la sesion del usuario.
 */
function verificarAutenticacion(): void {
    if (!isset($_SESSION['Ingresar']) || $_SESSION['Ingresar'] !== true) {
        if (ob_get_length()) ob_clean();
        echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
        exit;
    }
}

// Ejecutamos la validacion de seguridad
verificarAutenticacion();

try {
    $accion = input('action');
    
    if (!class_exists('CitasC')) {
        throw new Exception("El controlador CitasC no esta cargado.");
    }
    
    $controladorCitas = new CitasC();

    /* Datos de sesion compartidos */
    $rol_sesion            = (string)($_SESSION['rol'] ?? '');
    $id_usuario_sesion     = (int)($_SESSION['id'] ?? 0);
    $id_consultorio_sesion = (int)($_SESSION['id_consultorio'] ?? 0);

    $r = []; 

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
            
            // Fullcalendar requiere el array plano de eventos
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
            // Se inyecta el $_POST completo al controlador para desacoplar el origen de los datos
            $r = $controladorCitas->FinalizarCitaC($_POST);
            break;

        case 'obtenerNombreCobertura':
            $r = $controladorCitas->ObtenerNombreCoberturaC(input('id_cita', 'int'));
            break;

        case 'cambiarEstadoSemaforo':
            $r = $controladorCitas->CambiarEstadoSemaforoC(input('id_cita', 'int'), input('estado'));
            break;

        case 'obtenerDoctoresPorConsultorio':
            $id_con = ($rol_sesion === 'Secretario') ? $id_consultorio_sesion : input('id_consultorio', 'int');
            $r = $controladorCitas->ObtenerDoctoresPorConsultorioC($id_con);
            break;

        case 'obtenerTratamientosPorConsultorio':
            $id_con = ($rol_sesion === 'Secretario') ? $id_consultorio_sesion : input('id_consultorio', 'int');
            $r = $controladorCitas->ObtenerTratamientosPorConsultorioC($id_con);
            break;

        case 'obtenerHorarioConsultorio':
            // Corregido: La logica de SQL se movio al Modelo y se llama mediante el Controlador
            $r = $controladorCitas->ObtenerHorarioConsultorioC(input('id_consultorio', 'int'));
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
            $r = ['success' => false, 'error' => "Accion '{$accion}' no reconocida."];
            break;
    }

    if (ob_get_length()) ob_clean();
    echo json_encode($r);
    exit;

} catch (Throwable $e) {
    error_log("AJAX ERROR FATAL [{$accion}]: " . $e->getMessage() . " en " . $e->getFile() . " linea " . $e->getLine());
    
    if (ob_get_length()) ob_clean();
    
    echo json_encode([
        'success' => false, 
        'error'   => "ERROR SISTEMA: " . $e->getMessage() . " | Archivo: " . basename($e->getFile()) . " | Linea: " . $e->getLine()
    ]);
    exit;
}