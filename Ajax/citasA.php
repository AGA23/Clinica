<?php
// Ajax/citasA.php

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Manejo de rutas compatible con Docker (Linux)
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. VERIFICACIÓN DE SEGURIDAD Y ROLES
$rolesPermitidos = ['Administrador', 'Secretario', 'Doctor'];
if (!isset($_SESSION['Ingresar']) || $_SESSION['Ingresar'] !== true || !in_array($_SESSION['rol'], $rolesPermitidos)) {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'Acceso no autorizado.']));
}

try {
    $accion = $_REQUEST['action'] ?? '';
    $controladorCitas = new CitasC();
    
    // Datos de sesión blindados
    $rol_sesion = $_SESSION['rol'];
    $id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;
    $id_usuario_sesion = $_SESSION['id'] ?? null;

    $respuesta = ['success' => false, 'error' => 'Acción no reconocida.'];

    switch ($accion) {
        
        // =========================================================================
        // 1. OBTENER CITAS (CALENDARIO) CON FILTRO DE SEGURIDAD
        // =========================================================================
        case 'obtenerCitasAdmin':
            // Definimos el consultorio base
            // Si es Secretario, forzamos el de su sesión (no puede ver otros)
            // Si es Admin, puede elegir uno o ver todos (null)
            $id_consultorio_final = ($rol_sesion === 'Administrador') 
                                    ? (!empty($_GET['id_consultorio']) ? (int)$_GET['id_consultorio'] : null)
                                    : $id_consultorio_sesion;

            $filtros = [
                'start'          => $_GET['start'] ?? date('Y-m-01'),
                'end'            => $_GET['end'] ?? date('Y-m-t'),
                'id_doctor'      => !empty($_GET['id_doctor']) ? (int)$_GET['id_doctor'] : null,
                'paciente'       => !empty($_GET['paciente']) ? trim($_GET['paciente']) : null,
                'estado'         => !empty($_GET['estado']) ? $_GET['estado'] : null,
                'id_consultorio' => $id_consultorio_final 
            ];

            // Pasamos el rol para que el controlador/modelo aplique filtros extra si es necesario
            $respuesta = $controladorCitas->ListarCitasCalendarioC($filtros, $rol_sesion, $id_usuario_sesion);
            break;

        case 'obtenerDetallesCita':
            $id_cita = filter_var($_POST['id_cita'] ?? 0, FILTER_VALIDATE_INT);
            // Validamos que la cita pertenezca al consultorio del secretario
            $respuesta = $controladorCitas->ObtenerDetallesCitaAjaxC($id_cita, $rol_sesion, $id_consultorio_sesion);
            break;

        case 'cancelarCita':
            $id_cita = filter_var($_POST['id_cita'] ?? 0, FILTER_VALIDATE_INT);
            $motivo = filter_var($_POST['motivo'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
            $respuesta = $controladorCitas->CancelarCitaC($id_cita, $motivo);
            break;

        case 'obtenerNombreCobertura':
            $id_cita = filter_var($_POST['id_cita'] ?? 0, FILTER_VALIDATE_INT);
            $respuesta = $controladorCitas->ObtenerNombreCoberturaC($id_cita);
            break;

        // =========================================================================
        // 2. DOCTORES Y TRATAMIENTOS (FILTRADOS POR SEDE)
        // =========================================================================
        case 'obtenerDoctoresPorConsultorio':
            // Si es secretario, ignoramos cualquier ID enviado y usamos el de su sesión
            $id_con = ($rol_sesion === 'Secretario') ? $id_consultorio_sesion : filter_var($_POST['id_consultorio'] ?? 0, FILTER_VALIDATE_INT);
            
            if (class_exists('DoctoresM')) {
                $doctores = (method_exists('DoctoresM', 'ListarDoctoresPorConsultorioM')) 
                            ? DoctoresM::ListarDoctoresPorConsultorioM($id_con)
                            : DoctoresM::ListarDoctoresM();
                $respuesta = ['success' => true, 'doctores' => $doctores];
            }
            break;

        case 'obtenerTratamientosPorConsultorio':
            $id_con = ($rol_sesion === 'Secretario') ? $id_consultorio_sesion : filter_var($_POST['id_consultorio'] ?? 0, FILTER_VALIDATE_INT);
            
            if (class_exists('TratamientosM')) {
                $tratamientos = TratamientosM::ObtenerTratamientosPorConsultorioM($id_con);
                $respuesta = ['success' => true, 'tratamientos' => $tratamientos];
            }
            break;

         case 'obtenerConfiguracionClinica':
    $stmt = ConexionBD::getInstancia()->prepare("SELECT horaE, horas FROM inicio LIMIT 1");
    $stmt->execute();
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Si no hay datos o son 00:00, devolvemos un horario estándar para que no falle el JS
    if (!$res || ($res['horaE'] == '00:00:00' && $res['horas'] == '00:00:00')) {
        $respuesta = ['apertura' => '08:00:00', 'cierre' => '20:00:00', 'status' => 'default'];
    } else {
        $respuesta = ['apertura' => $res['horaE'], 'cierre' => $res['horas'], 'status' => 'db'];
    }
    break;

        case 'obtenerAfiliacionesPaciente':
            $id_paciente = filter_var($_POST['id_paciente'] ?? 0, FILTER_VALIDATE_INT);
            if (class_exists('PacientesM')) {
                $afiliaciones = PacientesM::ObtenerAfiliacionesPacienteM($id_paciente);
                $respuesta = ['success' => true, 'afiliaciones' => $afiliaciones];
            }
            break;

        case 'obtenerHorariosDisponibles':
            $id_doctor = filter_var($_POST['id_doctor'] ?? 0, FILTER_VALIDATE_INT);
            $fecha = filter_var($_POST['fecha'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
            $horarios = $controladorCitas->ObtenerHorariosDisponiblesC($id_doctor, $fecha);
            $respuesta = is_array($horarios) ? ['success' => true, 'horarios' => $horarios] : ['success' => false, 'error' => 'Error al cargar horarios.'];
            break;

           case 'eliminarBloqueo':
            // Instanciamos tu controlador de bloqueos
            if (class_exists('BloqueosC')) {
                $bloqueosControlador = new BloqueosC();
                $respuesta = $bloqueosControlador->EliminarBloqueoC();
            } else {
                $respuesta = ['success' => false, 'error' => 'Controlador de bloqueos no encontrado.'];
            }
            break;
            
            case 'cambiarEstadoSemaforo':
            $id_cita = filter_var($_POST['id_cita'] ?? 0, FILTER_VALIDATE_INT);
            $estado = filter_var($_POST['estado'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
            
            // Validamos que el estado sea uno de los permitidos por el semáforo
            if ($id_cita > 0 && in_array($estado, ['En Espera', 'En Curso'])) {
                $respuesta = $controladorCitas->CambiarEstadoSemaforoC($id_cita, $estado);
            } else {
                $respuesta = ['success' => false, 'error' => 'Datos inválidos.'];
            }
            break;
    }

    // Limpieza de buffer para asegurar JSON puro
    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Error de servidor Ajax', 
        'message' => $e->getMessage()
    ]);
}