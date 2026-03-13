<?php

require_once __DIR__ . '/../loader.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $rolesPermitidos = ['Administrador', 'Secretario'];
    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
        exit();
    }

    $rol_sesion = $_SESSION['rol'];
    $controlador = new CitasC();
    
    $resultado = $controlador->EjecutarEnvioRecordatoriosAjaxC($rol_sesion);
    
    if (!$resultado['success'] && isset($resultado['error']) && strpos($resultado['error'], 'ejecutable') === false) {
        http_response_code(500);
    }
    
    echo json_encode($resultado);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Error interno del servidor al procesar la solicitud.'
    ]);
}