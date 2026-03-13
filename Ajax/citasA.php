<?php
// Ajax/citasA.php

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

$rolesPermitidos = ['Administrador', 'Secretario', 'Doctor'];
if (!isset($_SESSION['Ingresar']) || $_SESSION['Ingresar'] !== true || !in_array($_SESSION['rol'], $rolesPermitidos)) {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'No autorizado.']));
}

try {
    $accion = $_REQUEST['action'] ?? '';
    $controladorCitas = new CitasC();
    $rol_sesion = $_SESSION['rol'];
    $id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;
    $respuesta = ['success' => false, 'error' => 'Acción no reconocida.'];

    switch ($accion) {
        
        // 1. GESTIÓN DE CITAS (Va a CitasC o CitasM)
        case 'obtenerCitasAdmin':
            $filtros = [
                'start'          => $_GET['start'] ?? date('Y-m-01'),
                'end'            => $_GET['end'] ?? date('Y-m-t'),
                'id_consultorio' => !empty($_GET['id_consultorio']) ? (int)$_GET['id_consultorio'] : null,
                'id_doctor'      => !empty($_GET['id_doctor']) ? (int)$_GET['id_doctor'] : null
            ];
            $respuesta = $controladorCitas->ObtenerCitasAdminAjaxC($filtros, $rol_sesion, $id_consultorio_sesion);
            break;

        case 'obtenerDetallesCita':
            $id_cita = filter_var($_POST['id_cita'] ?? 0, FILTER_VALIDATE_INT);
            // El tercer parámetro era $id_consultorio_sesion según tu CitasC
            $respuesta = $controladorCitas->ObtenerDetallesCitaAjaxC($id_cita, $rol_sesion, $id_consultorio_sesion);
            break;

        case 'cancelarCita':
            $id_cita = filter_var($_POST['id_cita'] ?? 0, FILTER_VALIDATE_INT);
            $motivo = filter_var($_POST['motivo'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
            $respuesta = $controladorCitas->CancelarCitaC($id_cita, $motivo); // Llama al método C
            break;

        case 'obtenerNombreCobertura':
            $id_cita = filter_var($_POST['id_cita'] ?? 0, FILTER_VALIDATE_INT);
            $respuesta = $controladorCitas->ObtenerNombreCoberturaC($id_cita); // Llama al método C
            break;

        // 2. PACIENTES (Va directo a PacientesM)
        case 'obtenerAfiliacionesPaciente':
            $id_paciente = filter_var($_POST['id_paciente'] ?? 0, FILTER_VALIDATE_INT);
            if (class_exists('PacientesM')) {
                $afiliaciones = PacientesM::ObtenerAfiliacionesPacienteM($id_paciente);
                $respuesta = ['success' => true, 'afiliaciones' => $afiliaciones];
            } else {
                $respuesta = ['success' => false, 'error' => 'PacientesM no cargado.'];
            }
            break;

        // 3. TRATAMIENTOS (Va directo a TratamientosM)
        case 'obtenerTratamientosPorConsultorio':
            $id_consultorio = filter_var($_POST['id_consultorio'] ?? 0, FILTER_VALIDATE_INT);
            if (class_exists('TratamientosM')) {
                $tratamientos = TratamientosM::ObtenerTratamientosPorConsultorioM($id_consultorio);
                $respuesta = ['success' => true, 'tratamientos' => $tratamientos];
            } else {
                $respuesta = ['success' => false, 'error' => 'TratamientosM no cargado.'];
            }
            break;

        // 4. DOCTORES (Va directo a DoctoresM)
        case 'obtenerDoctoresPorConsultorio':
            $id_consultorio = filter_var($_POST['id_consultorio'] ?? 0, FILTER_VALIDATE_INT);
            if (class_exists('DoctoresM')) {
                // Aquí asumo que tienes una función para listar doctores de un consultorio.
                // Si la función se llama diferente, cámbiala aquí.
                if (method_exists('DoctoresM', 'ListarDoctoresPorConsultorioM')) {
                     $doctores = DoctoresM::ListarDoctoresPorConsultorioM($id_consultorio);
                } else {
                     $doctores = DoctoresM::ListarDoctoresM(); // Fallback de seguridad
                }
                $respuesta = ['success' => true, 'doctores' => $doctores];
            } else {
                $respuesta = ['success' => false, 'error' => 'DoctoresM no cargado.'];
            }
            break;

        // 5. HORARIOS DISPONIBLES (Va directo a CitasM o CitasC)
        case 'obtenerHorariosDisponibles':
            $id_doctor = filter_var($_POST['id_doctor'] ?? 0, FILTER_VALIDATE_INT);
            $fecha = filter_var($_POST['fecha'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
            
            // Tu CitasC sí tiene la función ObtenerHorariosDisponiblesC, la usamos:
            $horarios = $controladorCitas->ObtenerHorariosDisponiblesC($id_doctor, $fecha);
            if (is_array($horarios)) {
                $respuesta = ['success' => true, 'horarios' => $horarios];
            } else {
                $respuesta = ['success' => false, 'error' => 'No se pudieron cargar horarios.'];
            }
            break;
    }

    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Error interno', 
        'message' => $e->getMessage()
    ]);
}