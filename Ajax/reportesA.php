<?php

require_once __DIR__ . '/../loader.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Administrador', 'Secretario'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acceso no permitido.']);
        exit();
    }

    $accion = $_POST['action'] ?? '';
    $controlador = new ReportesC();

    switch ($accion) {
        
        case 'obtener_perfil_paciente':
            $id_paciente = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);
            $desde = filter_input(INPUT_POST, 'desde', FILTER_SANITIZE_SPECIAL_CHARS);
            $hasta = filter_input(INPUT_POST, 'hasta', FILTER_SANITIZE_SPECIAL_CHARS);
            
            echo json_encode($controlador->ObtenerPerfilPacienteAjaxC($id_paciente, $desde, $hasta));
            break;
        
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Acción no reconocida en este endpoint.']);
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error interno del servidor.']);
}