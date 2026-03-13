<?php


// 1. Cargar el entorno global (sesión, autoloader, config).
// Igual que en citasA.php, el loader hace todo el trabajo pesado.
require_once __DIR__ . '/../loader.php';

// 2. Cabecera JSON
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

// 3. Seguridad de roles: Solo Administradores
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
    exit();
}

// 4. Determinar la acción solicitada
$accion = $_POST['action'] ?? '';
$respuesta = [];

try {
    switch ($accion) {
        
        // =========================================================================
        //  PRESENTACIONES (Dentro del Modal)
        // =========================================================================

        case 'obtener_presentaciones':
            $id_farmaco = filter_input(INPUT_POST, 'id_farmaco', FILTER_VALIDATE_INT);
            if ($id_farmaco) {
                $presentaciones = MedicamentosM::ObtenerPresentacionesPorFarmacoM($id_farmaco);
                $respuesta = ['success' => true, 'presentaciones' => $presentaciones];
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de fármaco no válido.'];
            }
            break;

        case 'crear_presentacion':
            $datos = [
                'id_farmaco'    => filter_input(INPUT_POST, 'id_farmaco', FILTER_VALIDATE_INT),
                'presentacion'  => trim($_POST['presentacion'] ?? ''),
                'observaciones' => trim($_POST['observaciones'] ?? ''),
                'es_cronico'    => filter_input(INPUT_POST, 'es_cronico', FILTER_VALIDATE_INT) ? 1 : 0
            ];
            
            if ($datos['id_farmaco'] && !empty($datos['presentacion'])) {
                $resultado = MedicamentosM::CrearPresentacionM($datos);
                $respuesta = ['success' => $resultado, 'error' => $resultado ? '' : 'No se pudo crear.'];
            } else {
                $respuesta = ['success' => false, 'error' => 'Faltan datos para crear la presentación.'];
            }
            break;

        case 'eliminar_presentacion':
            $id_presentacion = filter_input(INPUT_POST, 'id_presentacion', FILTER_VALIDATE_INT);
            if ($id_presentacion) {
                $resultado = MedicamentosM::EliminarPresentacionM($id_presentacion);
                $respuesta = ['success' => $resultado, 'error' => $resultado ? '' : 'No se pudo eliminar.'];
            } else {
                $respuesta = ['success' => false, 'error' => 'ID de presentación no válido.'];
            }
            break;


        // =========================================================================
        //  FÁRMACOS GENÉRICOS (En la Tabla Principal)
        // =========================================================================
        
        // ¡NUEVA RUTA! Reemplaza a rechazar_farmaco
        case 'eliminar_farmaco':
            $id_farmaco = filter_input(INPUT_POST, 'id_farmaco', FILTER_VALIDATE_INT);
            // Llamamos al nuevo método del Controlador
            $respuesta = (new MedicamentosC())->EliminarFarmacoC($id_farmaco);
            break;


        // =========================================================================
        //  CASO POR DEFECTO
        // =========================================================================
        default:
            http_response_code(400); 
            $respuesta = ['success' => false, 'error' => 'Acción no reconocida: ' . htmlspecialchars($accion)];
            break;
    }

} catch (Exception $e) {
    // Si la base de datos explota, el usuario recibe un JSON ordenado con el error
    http_response_code(500);
    $respuesta = [
        'success' => false,
        'error'   => 'Error interno en el servidor al procesar los medicamentos.',
        'message' => $e->getMessage()
    ];
}

// 5. Imprimir la respuesta final
echo json_encode($respuesta);