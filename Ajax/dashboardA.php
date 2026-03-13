<?php

require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

try {
    if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
        exit();
    }

    $accion = $_GET['action'] ?? '';
    $rol_sesion = $_SESSION['rol'];
    
    
    $consultoriosControlador = new ConsultoriosC();

    switch ($accion) {
        
        case 'obtenerTratamientosParaAsignar':
            $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            echo json_encode($consultoriosControlador->ObtenerTratamientosParaAsignarAjaxC($id_consultorio, $rol_sesion));
            break;

        case 'guardarTratamientosAsignados':
            $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            $ids_tratamientos = json_decode($_POST['ids_tratamientos'] ?? '[]', true);
            echo json_encode($consultoriosControlador->GuardarTratamientosAsignadosAjaxC($id_consultorio, $ids_tratamientos, $rol_sesion));
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Acción no reconocida en el dashboard.']);
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error'   => 'Error interno del servidor.'
    ]);
}