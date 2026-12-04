<?php

date_default_timezone_set('America/Argentina/Buenos_Aires');

// --- PASO 1: AUTOLOADER DE COMPOSER ---
$autoloaderPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloaderPath)) {
    require_once $autoloaderPath;
    
    // --> INICIO DEL CÓDIGO AÑADIDO PARA LA BASE DE DATOS <--
    // Cargar las variables de entorno desde el archivo .env para TODA la aplicación
    try {
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
        $dotenv->safeLoad();
    } catch (Exception $e) {
        // Si no hay archivo .env (ej. en producción), fallará silenciosamente
    }
    // --> FIN DEL CÓDIGO AÑADIDO <--

} else {
    die("Error crítico: No se encontró vendor/autoload.php");
}

// --- PASO 2: CONFIGURACION GLOBAL ---
require_once __DIR__ . '/config.php';

// --- PASO 3: INICIALIZACION DE SESION ---
// Previene el error de 'Headers already sent'
if (!headers_sent() && session_status() === PHP_SESSION_NONE) {
    if (PHP_SAPI !== 'cli') {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https !== '' && $https !== 'off' && $https !== '0',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// --- PASO 4: AUTOLOADER MVC Y HELPERS ---
// ARQUITECTURA: Reemplaza completamente las cargas explicitas.
// Condicion estricta: El nombre del archivo DEBE coincidir con el nombre de la clase.
spl_autoload_register(function ($nombreClase) {
    $paths = [
        __DIR__ . "/Modelos/$nombreClase.php",
        __DIR__ . "/Controladores/$nombreClase.php",
        __DIR__ . "/Helpers/$nombreClase.php" 
    ];

    foreach ($paths as $archivo) {
        if (file_exists($archivo)) {
            require_once $archivo;
            return;
        }
    }
});

// --- DETECCION DE ENTORNO (Capa de protección API) ---
// Identifica si la petición actual es AJAX (XMLHttpRequest) o espera JSON
$esPeticionAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') || 
                  (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
                  (strpos($_SERVER['REQUEST_URI'] ?? '', 'Ajax/') !== false);

// --- PASO 5: SEGURIDAD Y TAREAS PROGRAMADAS ---
// ARQUITECTURA: Solo ejecutamos redirecciones y procesos pesados si NO es una peticion AJAX.
// Las peticiones AJAX manejan su propia seguridad y respuestas de error (HTTP 403).
if (!$esPeticionAjax && !empty($_SESSION['Ingresar']) && $_SESSION['Ingresar'] === true) {

    // Validacion de roles del sistema
    $rolesPermitidos = ['Administrador', 'Doctor', 'Paciente', 'Secretario'];

    if (empty($_SESSION['rol']) || !in_array($_SESSION['rol'], $rolesPermitidos)) {
        session_destroy();
        header("Location: " . BASE_URL . "index.php?error=3");
        exit();
    }

    // Tarea en segundo plano: Marcar Citas Ausentes (cada 5 min)
    if (!isset($_SESSION['last_run_ausentes']) || time() - $_SESSION['last_run_ausentes'] > 300) {
        
        // Verificamos que la clase exista a traves del autoloader antes de llamarla
        if (class_exists('ControladorGlobal')) {
            ControladorGlobal::MarcarCitasAusentesAutomatico();
        }
        
        $_SESSION['last_run_ausentes'] = time();
    }
}