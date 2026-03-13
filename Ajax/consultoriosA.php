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
        echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
        exit();
    }

    $accion = $_REQUEST['action'] ?? '';
    $controlador = new ConsultoriosC();

    $rol_sesion = $_SESSION['rol'];
    $id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;
    $id_usuario = $_SESSION['id'] ?? 0;

    switch ($accion) {
        
        case 'obtenerParaEditar':
            $id = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            echo json_encode($controlador->ObtenerParaEditarAjaxC($id, $rol_sesion, $id_consultorio_sesion));
            break;

        case 'eliminar':
            $id = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            echo json_encode($controlador->BorrarConsultorioAjaxC($id, $rol_sesion));
            break;

        case 'cambiarEstado':
            $id = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            $estado = filter_input(INPUT_POST, 'estado', FILTER_SANITIZE_SPECIAL_CHARS);
            $motivo = filter_input(INPUT_POST, 'motivo', FILTER_SANITIZE_SPECIAL_CHARS);
            echo json_encode($controlador->CambiarEstadoAjaxC($id, $estado, $motivo, $rol_sesion, $id_usuario));
            break;

        case 'obtenerTratamientosParaAsignar':
            $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            echo json_encode($controlador->ObtenerTratamientosParaAsignarAjaxC($id_consultorio, $rol_sesion));
            break;

        case 'guardarTratamientosAsignados':
            $id_consultorio = filter_input(INPUT_POST, 'id_consultorio', FILTER_VALIDATE_INT);
            $ids_tratamientos = json_decode($_POST['ids_tratamientos'] ?? '[]', true);
            echo json_encode($controlador->GuardarTratamientosAsignadosAjaxC($id_consultorio, $ids_tratamientos, $rol_sesion));
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Acción no reconocida.']);
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Error fatal en el servidor.'
    ]);
}