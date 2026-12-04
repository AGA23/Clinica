<?php
/**
 * Ajax/medicamentosA.php
 * Endpoint para la gestión del inventario de Fármacos y Presentaciones.
 */

ob_start();
error_reporting(E_ALL);
// CORRECCIÓN: Apagado para evitar que warnings de PHP rompan el JSON
ini_set('display_errors', 0); 

// Loader se encarga del autoload de Composer, clases y el .env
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
            // CORRECCIÓN: Uso más seguro de captura de POST
            $id_farmaco = (int)($_POST['id_farmaco'] ?? 0);
            
            if ($id_farmaco > 0) {
                $presentaciones = MedicamentosM::ObtenerPresentacionesPorFarmacoM($id_farmaco);
                $respuesta = ['success' => true, 'presentaciones' => $presentaciones];
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de fármaco no válido.'];
            }
            break;

        case 'crear_presentacion':
            $datos = [
                'id_farmaco'    => (int)($_POST['id_farmaco'] ?? 0),
                'presentacion'  => htmlspecialchars(trim($_POST['presentacion'] ?? '')),
                'observaciones' => htmlspecialchars(trim($_POST['observaciones'] ?? '')),
                'es_cronico'    => !empty($_POST['es_cronico']) ? 1 : 0
            ];
            
            if ($datos['id_farmaco'] > 0 && !empty($datos['presentacion'])) {
                $resultado = MedicamentosM::CrearPresentacionM($datos);
                $respuesta = ['success' => $resultado, 'error' => $resultado ? '' : 'No se pudo crear.'];
            } else {
                $respuesta = ['success' => false, 'error' => 'Faltan datos obligatorios para crear la presentación.'];
            }
            break;

        case 'eliminar_presentacion':
            $id_presentacion = (int)($_POST['id_presentacion'] ?? 0);
            
            if ($id_presentacion > 0) {
                $resultado = MedicamentosM::EliminarPresentacionM($id_presentacion);
                // Si retorna false, el modelo ya aplicó el Soft-Delete si había llave foránea
                $respuesta = [
                    'success' => $resultado, 
                    'error' => $resultado ? '' : 'No se pudo eliminar. Si está en uso, ha sido desactivada lógicamente.'
                ];
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de presentación no válido.'];
            }
            break;

        case 'eliminar_farmaco':
            $id_farmaco = (int)($_POST['id_farmaco'] ?? 0);
            
            if ($id_farmaco > 0) {
                $respuesta = (new MedicamentosC())->EliminarFarmacoC($id_farmaco);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID inválido.'];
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
    error_log("Error en medicamentosA.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error'   => 'Error interno en el servidor.'
    ]);
}