<?php
/**
 * Ajax/plantillas-documentosA.php
 * Endpoint para la gestión de Plantillas de Documentos Médicos (Certificados/Recetas).
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

// --- SEGURIDAD GLOBAL: Permitimos Admin, Secretario y Doctor ---
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Administrador', 'Secretario', 'Doctor'])) {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    exit(json_encode(['data' => [], 'error' => 'Acceso no autorizado']));
}

try {
    $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';
    
    if (!class_exists('PlantillasDocumentosC')) {
        throw new Exception("El controlador PlantillasDocumentosC no está disponible.");
    }
    
    $controlador = new PlantillasDocumentosC();

    switch($accion){
        case 'listar':
            $plantillas = $controlador->ListarPlantillasC();
            $respuesta = ["data" => is_array($plantillas) ? $plantillas : []];
            break;

        case 'obtener':
            $id = htmlspecialchars($_POST['id_plantilla'] ?? '', ENT_QUOTES, 'UTF-8');
            if ($id !== '') {
                $plantilla = $controlador->ObtenerPlantillaPorIdC($id);
                $respuesta = $plantilla ?: [];
            } else {
                $respuesta = ['error' => 'ID de plantilla no válido.'];
            }
            break;

        case 'eliminar':
            // --- SEGURIDAD ESTRICTA: Solo el Admin puede borrar ---
            if ($_SESSION['rol'] !== 'Administrador') {
                $respuesta = ['success' => false, 'error' => 'Solo el administrador puede eliminar plantillas.'];
                break;
            }

            $id = filter_input(INPUT_POST, 'id_plantilla', FILTER_SANITIZE_NUMBER_INT) ?? 0;
            if ($id > 0) {
                $respuesta = $controlador->BorrarPlantillaC($id);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de plantilla no válido.'];
            }
            break;

        case 'obtenerEjemplo':
            $tipo = filter_input(INPUT_POST, 'tipo', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '';
            if ($tipo !== '') {
                $ejemplo = $controlador->ObtenerEjemploPlantillaC($tipo);
                $placeholders = $controlador->ObtenerPlaceholdersC($tipo);
                $respuesta = [
                    'ejemplo' => $ejemplo,
                    'placeholders' => $placeholders
                ];
            } else {
                $respuesta = ['error' => 'Tipo de plantilla no especificado.'];
            }
            break;

        default:
            http_response_code(400);
            $respuesta = ['data' => [], 'error' => 'Acción no válida: ' . htmlspecialchars($accion)];
            break;
    }

    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode([
        'data' => [], 
        'error' => 'Error interno en el servidor.', 
        'detalle' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}
?>