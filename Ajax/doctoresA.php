<?php

require_once __DIR__ . '/../loader.php';

/* ARQUITECTURA DEFENSIVA: Limpieza de Buffer 
   Garantiza que ningun espacio en blanco de loader.php rompa el string JSON */
if (ob_get_length()) {
    ob_clean();
}

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    /* CORRECCION ARQUITECTONICA: Cohesion Cliente-Servidor
       Buscamos 'accion' en POST (para AJAX moderno) y 'action' en GET (legado) */
    $accion = $_POST['accion'] ?? $_GET['action'] ?? '';

    // 1. Seguridad de roles dinamica
    $rolesPermitidos = ['Secretario', 'Administrador'];
    
    // Permitimos que Doctores y Pacientes consulten horarios para agendar citas
    if ($accion === 'obtenerHorarioPorFecha') {
        $rolesPermitidos[] = 'Doctor';
        $rolesPermitidos[] = 'Paciente';
    }

    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos)) {
        http_response_code(403); 
        echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
        exit();
    }

    $controlador = new DoctoresC();
    $rol_sesion = $_SESSION['rol'];
    $id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;

    // 2. Enrutador
    switch ($accion) {
        
        case 'obtener':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            echo json_encode($controlador->ObtenerDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion));
            break;

        case 'eliminar':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            echo json_encode($controlador->BorrarDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion));
            break;

        case 'obtenerHorarios':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            // Si el backend no tiene horarios, devolvemos un array vacio puro para evitar null
            $respuesta = $controlador->ObtenerHorariosDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion);
            echo json_encode($respuesta ?: []);
            break;

        case 'guardarHorarios':
            $id = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $horarios = json_decode($_POST['horarios'] ?? '[]', true);
            echo json_encode($controlador->GuardarHorariosDoctorAjaxC($id, $horarios, $rol_sesion, $id_consultorio_sesion));
            break;

        case 'obtenerTratamientosParaAsignar':
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            echo json_encode($controlador->ObtenerTratamientosParaAsignarAjaxC($id_doctor, $rol_sesion, $id_consultorio_sesion));
            break;

        case 'guardarTratamientosAsignados':
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT);
            $ids_tratamientos = json_decode($_POST['ids_tratamientos'] ?? '[]', true);
            echo json_encode($controlador->GuardarTratamientosAsignadosAjaxC($id_doctor, $ids_tratamientos, $rol_sesion, $id_consultorio_sesion));
            break;

        // --- ACCION INTEGRADA ---
        case 'obtenerHorarioPorFecha':
            // Toma el ID por POST si es Admin/Secretario/Paciente, o usa el de la sesion si es el propio Doctor
            $id_doctor = filter_input(INPUT_POST, 'id_doctor', FILTER_VALIDATE_INT) ?: ($_SESSION['id'] ?? 0);
            $fecha = filter_input(INPUT_POST, 'fecha', FILTER_SANITIZE_SPECIAL_CHARS);
            
            echo json_encode($controlador->ObtenerHorarioDoctorPorFechaAjaxC($id_doctor, $fecha));
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Accion no reconocida.']);
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    // Registro de auditoria en el log del servidor para depuracion interna
    error_log("Error critico en API doctoresA: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error fatal en el servidor.']);
}