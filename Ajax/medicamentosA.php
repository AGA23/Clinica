<?php
/**
 * Ajax/medicamentosA.php
 * Endpoint para la gestión del inventario de Fármacos y Presentaciones.
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'Acceso no autorizado.']));
}

try {
    $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';
    $respuesta = ['success' => false, 'error' => 'Acción no definida.'];

    switch ($accion) {
        
        case 'obtener_presentaciones':
            $id_farmaco = filter_input(INPUT_POST, 'id_farmaco', FILTER_VALIDATE_INT);
            if ($id_farmaco && class_exists('MedicamentosM')) {
                $presentaciones = MedicamentosM::ObtenerPresentacionesPorFarmacoM($id_farmaco);
                $respuesta = ['success' => true, 'presentaciones' => $presentaciones];
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de fármaco no válido o modelo faltante.'];
            }
            break;

        case 'crear_presentacion':
            $datos = [
                'id_farmaco'    => filter_input(INPUT_POST, 'id_farmaco', FILTER_VALIDATE_INT),
                'presentacion'  => trim($_POST['presentacion'] ?? ''),
                'observaciones' => trim($_POST['observaciones'] ?? ''),
                'es_cronico'    => filter_input(INPUT_POST, 'es_cronico', FILTER_VALIDATE_INT) ? 1 : 0
            ];
            
            if ($datos['id_farmaco'] && !empty($datos['presentacion']) && class_exists('MedicamentosM')) {
                $resultado = MedicamentosM::CrearPresentacionM($datos);
                $respuesta = ['success' => $resultado, 'error' => $resultado ? '' : 'No se pudo crear.'];
            } else {
                $respuesta = ['success' => false, 'error' => 'Faltan datos para crear la presentación.'];
            }
            break;

        case 'eliminar_presentacion':
            $id_presentacion = filter_input(INPUT_POST, 'id_presentacion', FILTER_VALIDATE_INT);
            if ($id_presentacion && class_exists('MedicamentosM')) {
                $resultado = MedicamentosM::EliminarPresentacionM($id_presentacion);
                $respuesta = ['success' => $resultado, 'error' => $resultado ? '' : 'No se pudo eliminar.'];
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de presentación no válido.'];
            }
            break;

        case 'eliminar_farmaco':
            $id_farmaco = filter_input(INPUT_POST, 'id_farmaco', FILTER_VALIDATE_INT);
            if ($id_farmaco && class_exists('MedicamentosC')) {
                $respuesta = (new MedicamentosC())->EliminarFarmacoC($id_farmaco);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID inválido o Controlador no encontrado.'];
            }
            break;

        default:
            http_response_code(400); 
            $respuesta = ['success' => false, 'error' => 'Acción no reconocida: ' . htmlspecialchars($accion)];
            break;
    }

    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Error interno en el servidor al procesar medicamentos.',
        'message' => $e->getMessage(),
        'file'    => basename($e->getFile()),
        'line'    => $e->getLine()
    ]);
}