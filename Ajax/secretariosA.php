<?php

require_once __DIR__ . '/../loader.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
        exit();
    }

    $accion = $_POST['accion'] ?? '';
    $controlador = new SecretariosC();

    switch ($accion) {
        
        case 'verSecretario':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            echo json_encode($controlador->ObtenerSecretarioAjaxC($id));
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Acción no reconocida.']);
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error interno del servidor.']);
}