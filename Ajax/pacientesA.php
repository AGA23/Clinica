<?php

require_once __DIR__ . '/../loader.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    if (!isset($_SESSION['rol'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
        exit();
    }

    $accion = $_REQUEST['action'] ?? '';
    $controlador = new PacientesC();

    switch ($accion) {
        
        case 'obtener':
            $id = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);
            echo json_encode($controlador->ObtenerPacienteAjaxC($id));
            break;

        case 'eliminar':
            if (!in_array($_SESSION['rol'], ['Administrador', 'Secretario'])) {
                echo json_encode(['success' => false, 'error' => 'Permiso denegado.']);
                exit;
            }
            $id = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);
            echo json_encode($controlador->BorrarPacienteAjaxC($id));
            break;

        case 'verificarUsuario':
            $usuario = filter_input(INPUT_POST, 'usuario', FILTER_SANITIZE_SPECIAL_CHARS);
            echo json_encode($controlador->VerificarUsuarioAjaxC($usuario));
            break;

        case 'obtenerPlanes':
            $id_obra_social = filter_input(INPUT_POST, 'id_obra_social', FILTER_VALIDATE_INT);
            echo json_encode($controlador->ObtenerPlanesAjaxC($id_obra_social));
            break;

        case 'sugerirCambio':
            $id_paciente = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);
            $campo = filter_input(INPUT_POST, 'campo', FILTER_SANITIZE_SPECIAL_CHARS);
            $sugerencia = filter_input(INPUT_POST, 'sugerencia', FILTER_SANITIZE_SPECIAL_CHARS);
            echo json_encode($controlador->GuardarSugerenciaCambioAjaxC($id_paciente, $campo, $sugerencia));
            break;

        case 'validarCondicionDoctor':
            if ($_SESSION['rol'] !== 'Doctor') {
                echo json_encode(['success' => false, 'error' => 'Permiso denegado.']);
                exit;
            }
            $id_paciente = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);
            $id_condicion = filter_input(INPUT_POST, 'id_condicion', FILTER_VALIDATE_INT);
            $id_doctor = $_SESSION['id'];
            echo json_encode($controlador->ValidarCondicionClinicaDoctorAjaxC($id_paciente, $id_condicion, $id_doctor));
            break;
            
        default: 
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Acción desconocida.']); 
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error interno del servidor.']);
}