<?php
// =============================
// index.php - FRONT CONTROLLER
// =============================

require_once __DIR__ . '/loader.php';

// Enrutamiento base
$url = $_GET['url'] ?? 'inicio';
if ($url === '') $url = 'inicio';

// Whitelist de caracteres permitidos para la ruta (defensa contra path traversal)
if (!is_string($url) || !preg_match('/^[a-zA-Z0-9\-]+$/', $url)) {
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
require_once __DIR__ . '/Controladores/PlantillaControlador.php';

try {
    $plantilla = new PlantillaControlador();
    $plantilla->LlamarPlantilla();
} catch (Throwable $e) {
    error_log('[index.php] ' . $e->getMessage());
    http_response_code(500);
    $isDev = in_array($_ENV['APP_ENV'] ?? 'production', ['development', 'dev', 'local'], true);
    die("Error crítico del sistema. Contacte a soporte.");
}