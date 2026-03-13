<?php
// Ajax/plantillas-documentosA.php

require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

try {
    if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
        http_response_code(403);
        echo json_encode(['data' => [], 'error' => 'Acceso no autorizado']);
        exit();
    }

    $accion = $_REQUEST['action'] ?? '';
    $controlador = new PlantillasDocumentosC();

    switch($accion){

        case 'listar':
            $plantillas = $controlador->ListarPlantillasC();
            echo json_encode(["data" => is_array($plantillas) ? $plantillas : []]);
            break;

        case 'obtener':
            // No usamos FILTER_SANITIZE_NUMBER_INT porque el ID puede ser "def_receta"
            $id = htmlspecialchars($_POST['id_plantilla'] ?? '', ENT_QUOTES, 'UTF-8');
            $plantilla = $controlador->ObtenerPlantillaPorIdC($id);
            echo json_encode($plantilla ?: []);
            break;

        case 'eliminar':
            $id = filter_input(INPUT_POST, 'id_plantilla', FILTER_SANITIZE_NUMBER_INT) ?? 0;
            $respuesta = $controlador->BorrarPlantillaC($id);
            echo json_encode($respuesta);
            break;

        case 'obtenerEjemplo':
            $tipo = filter_input(INPUT_POST, 'tipo', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '';
            $ejemplo = $controlador->ObtenerEjemploPlantillaC($tipo);
            $placeholders = $controlador->ObtenerPlaceholdersC($tipo);
            
            echo json_encode([
                'ejemplo' => $ejemplo,
                'placeholders' => $placeholders
            ]);
            break;

        default:
            echo json_encode(['data' => [], 'error' => 'Acción no válida']);
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'data' => [], 
        'error' => 'Error interno', 
        'detalle' => $e->getMessage()
    ]);
}