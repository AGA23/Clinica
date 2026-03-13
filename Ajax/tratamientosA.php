<?php


require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

try {
    // 1. Seguridad de capa de red
    $rolesPermitidos = ['Secretario', 'Administrador'];
    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
        exit();
    }

    $accion = $_GET['action'] ?? '';
    $id = filter_input(INPUT_POST, 'id_tratamiento', FILTER_VALIDATE_INT);
    
    // 2. Instanciamos el Controlador
    $controlador = new TratamientosC();

    // 3. Enrutamiento hacia el Controlador
    switch ($accion) {
        
        case 'obtener':
            $respuesta = $controlador->ObtenerTratamientoAjaxC($id);
            echo json_encode($respuesta);
            break;

        case 'eliminar':
            $respuesta = $controlador->BorrarTratamientoAjaxC($id);
            echo json_encode($respuesta);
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