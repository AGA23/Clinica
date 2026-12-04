<?php
// =============================
// index.php - FRONT CONTROLLER
// =============================

/**
 * 1. AUTOLOADER DE COMPOSER (Punto Crítico de Arquitectura)
 */
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    die("Error de Arquitectura: No se encontró 'vendor/autoload.php'. Ejecute 'composer install' en el contenedor.");
}

// CONFIGURACIÓN REGIONAL
date_default_timezone_set('America/Argentina/Buenos_Aires');

/**
 * 2. CARGA DE VARIABLES DE ENTORNO (.env)
 */
try {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();
} catch (Exception $e) {
    die("Error de Configuración: No se pudo cargar el archivo .env. " . $e->getMessage());
}

/**
 * 3. CARGAR LOADER Y DEPENDENCIAS DEL PROYECTO
 */
require_once __DIR__ . '/loader.php';

/**
 * 4. MANEJO DE SESIÓN (ENDURECIDA)
 *
 * Debe iniciarse ACÁ con parámetros seguros porque los endpoints AJAX
 * usan `if (session_status() === PHP_SESSION_NONE) { ... }` y, si la
 * sesión ya está abierta por este archivo, ellos nunca aplicarían sus
 * propios parámetros. Resultado: la cookie quedaría con los defaults
 * de PHP (sin HttpOnly, sin SameSite, sin Secure).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,                        // expira al cerrar el navegador
        'path'     => '/',
        'domain'   => '',
        'secure'   => !empty($_SERVER['HTTPS']), // solo HTTPS en prod; en local queda false
        'httponly' => true,                     // no accesible desde JS (mitiga robo de cookie vía XSS)
        'samesite' => 'Lax',                    // mitiga CSRF vía links cruzados
    ]);
    session_start();
}

// Enrutamiento base
$url = $_GET['url'] ?? 'inicio';
if ($url === '') $url = 'inicio';

// Whitelist de caracteres permitidos para la ruta (defensa contra path traversal)
if (!is_string($url) || !preg_match('/^[a-z0-9\-]+$/', $url)) {
    $url = 'inicio';
}

// =====================================================================
// 5. INTERCEPCIÓN DE RUTAS SIN VISTA (APIs y Descargas)
// =====================================================================
if ($url === 'exportar-reportes' && ($_GET['action'] ?? '') === 'exportar_excel') {
    require_once __DIR__ . '/Controladores/ReportesC.php';
    (new ReportesC())->manejarExportarExcelGET();
    exit();
}

// =====================================================================
// 6. PROCESAMIENTO DE ACCESOS (LOGIN)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuario-Ing'])) {
    (new LoginC())->procesarLogin();
}

if (!isset($_SESSION['Ingresar']) || $_SESSION['Ingresar'] !== true) {
    require_once __DIR__ . '/Vistas/login.php';
    exit();
}

// =====================================================================
// 7. DELEGACIÓN A LA PLANTILLA PRINCIPAL (Núcleo MVC)
// =====================================================================
require_once __DIR__ . '/Controladores/PlantillasC.php';

try {
    $plantilla = new PlantillaControlador();
    $plantilla->LlamarPlantilla();
} catch (Exception $e) {
    error_log('[index.php] ' . $e->getMessage());
    http_response_code(500);
    $isDev = in_array($_ENV['APP_ENV'] ?? 'production', ['development', 'dev', 'local'], true);
    die($isDev
        ? "Error crítico del sistema: " . $e->getMessage()
        : "Error crítico del sistema. Contacte a soporte."
    );
}