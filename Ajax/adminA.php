<?php
/**
 * Ajax/adminA.php
 * Endpoint AJAX para la gestión de Administradores.
 * Optimizado para Docker y Arquitectura MVC.
 */

// 1. [CRÍTICO] Iniciar buffer para evitar corrupción del JSON
ob_start();

// 2. Control de errores detallado (Ideal para desarrollo en Docker)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 3. Carga segura de dependencias
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}
require_once __DIR__ . '/../loader.php';

// 4. Iniciar sesión de forma segura
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 5. Configurar respuesta estrictamente como JSON
header('Content-Type: application/json; charset=utf-8');

// 6. Seguridad y Validación de Rol
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    if (ob_get_length()) ob_clean();
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
    exit();
}

try {
    $accion = $_REQUEST['action'] ?? '';
    
    // 7. Validación de existencia del Controlador
    if (!class_exists('AdminC')) {
        throw new Exception("El controlador AdminC no está disponible.");
    }
    
    $controlador = new AdminC();
    $respuesta = ['success' => false, 'error' => 'Acción no definida.'];

    // 8. Enrutador de acciones
    switch ($accion) {
        
        case 'obtener':
            $id_admin = filter_input(INPUT_POST, 'id_admin', FILTER_VALIDATE_INT);
            if ($id_admin) {
                $respuesta = $controlador->ObtenerAdminAjaxC($id_admin);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de administrador inválido.'];
            }
            break;

        case 'eliminar':
            $id_admin = filter_input(INPUT_POST, 'id_admin', FILTER_VALIDATE_INT);
            $id_sesion = $_SESSION['id'] ?? 0;
            if ($id_admin) {
                $respuesta = $controlador->BorrarAdminAjaxC($id_admin, $id_sesion);
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de administrador inválido.'];
            }
            break;

        case 'verificarUsuario':
            $usuario = filter_input(INPUT_POST, 'usuario', FILTER_SANITIZE_SPECIAL_CHARS);
            if (!empty($usuario)) {
                $respuesta = $controlador->VerificarUsuarioAjaxC($usuario);
            } else {
                $respuesta = ['success' => false, 'error' => 'Usuario no proporcionado.'];
            }
            break;

        default:
            http_response_code(400);
            $respuesta = ['success' => false, 'error' => 'Acción no reconocida: ' . htmlspecialchars($accion)];
            break;
    }

    // 9. Salida impecable
    if (ob_get_length()) ob_clean();
    echo json_encode($respuesta);

} catch (Throwable $e) {
    // 10. Manejo de Errores con rastreo para Docker
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Error interno del servidor.',
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}