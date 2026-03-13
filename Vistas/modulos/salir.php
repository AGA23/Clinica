<?php


// 1. CARGA DE RESCATE: Si el archivo se accede directamente, necesita conocer BASE_URL
require_once __DIR__ . '/../../config.php';

// 2. SESIÓN DE RESCATE: Iniciar la sesión solo si no estaba iniciada previamente
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Limpiar el array de la sesión
$_SESSION = [];

// 4. Destruir la cookie del navegador (Seguridad extrema)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000, 
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

// 5. Destruir la sesión físicamente en el servidor
session_destroy();

// 6. Redirección segura de vuelta al Login
echo '<script>window.location = "' . BASE_URL . '";</script>';
exit();