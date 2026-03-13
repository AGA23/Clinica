<?php

require_once __DIR__ . '/../loader.php';

// Limpieza de buffer para evitar que espacios en blanco rompan el JSON
ob_start();

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // Seguridad: Administradores, Secretarios y Doctores pueden gestionar pacientes.
    $rolesPermitidos = ['Administrador', 'Secretario', 'Doctor'];
    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos)) {
        ob_clean();
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acceso no autorizado.']);
        exit();
    }

    $controlador = new PacientesC();
    $respuesta = null;

    // =========================================================================
    // 1. ELIMINACIÓN SEGURA (POST)
    // =========================================================================
    if (isset($_POST["idEliminar"])) {
        $id = filter_var($_POST["idEliminar"], FILTER_VALIDATE_INT);
        $rutaFoto = $_POST["rutaFotoEliminar"] ?? '';
        $respuesta = $controlador->BorrarPacienteAjaxC($id, $rutaFoto);
    }

    // =========================================================================
    // 2. OBTENER DATOS PARA EDICIÓN (Carga de Modal)
    // =========================================================================
    else if (isset($_POST["Pid"])) {
        $id = filter_var($_POST["Pid"], FILTER_VALIDATE_INT);
        // El controlador devuelve directamente el array del paciente
        $respuesta = $controlador->ObtenerPacienteC($id);
    }

    // =========================================================================
    // 3. VALIDAR USUARIO NO REPETIDO
    // =========================================================================
    else if (isset($_POST["Norepetir"])) {
        $usuario = trim($_POST["Norepetir"]);
        // El controlador devuelve true/false o un array con 'existe'
        $respuesta = $controlador->VerificarUsuarioAjaxC($usuario);
    }

    // =========================================================================
    // 4. RESPUESTA FINAL
    // =========================================================================
    ob_clean();
    if ($respuesta !== null) {
        echo json_encode($respuesta);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Petición no reconocida.']);
    }

} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Error interno en el servidor.',
        'message' => $e->getMessage()
    ]);
}

ob_end_flush();