<?php
// =============================
// index.php - FRONT CONTROLLER
// =============================

/**
 * 1. AUTOLOADER DE COMPOSER (Punto Crítico de Arquitectura)
 * Este archivo registra todas las librerías de la carpeta /vendor.
 * Debe cargarse ANTES que cualquier otra dependencia que use namespaces.
 */
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    // Error preventivo si la carpeta vendor no existe
    die("Error de Arquitectura: No se encontró 'vendor/autoload.php'. Ejecute 'composer install' en el contenedor.");
}

// CONFIGURACIÓN REGIONAL
date_default_timezone_set('America/Argentina/Buenos_Aires');

/**
 * 2. CARGA DE VARIABLES DE ENTORNO (.env)
 * Ahora que el autoloader está listo, podemos inicializar Dotenv.
 */
try {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();
} catch (Exception $e) {
    // Si el archivo .env falta, el sistema no debería arrancar en este punto
    die("Error de Configuración: No se pudo cargar el archivo .env. " . $e->getMessage());
}

/**
 * 3. CARGAR LOADER Y DEPENDENCIAS DEL PROYECTO
 * Ahora cargamos tu lógica interna una vez que el entorno está listo.
 */
require_once __DIR__ . '/loader.php';

// Manejo de Sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enrutamiento base
$url = $_GET['url'] ?? 'inicio';
if ($url === '') $url = 'inicio';

// =====================================================================
// 4. INTERCEPCIÓN DE RUTAS SIN VISTA (APIs y Descargas)
// =====================================================================
if ($url === 'exportar-reportes' && ($_GET['action'] ?? '') === 'exportar_excel') {
    require_once __DIR__ . '/Controladores/ReportesC.php';
    (new ReportesC())->manejarExportarExcelGET();
    exit();
}

// =====================================================================
// 5. PROCESAMIENTO DE ACCESOS (LOGIN)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuario-Ing'])) {
    (new LoginC())->procesarLogin();
}

if (!isset($_SESSION['Ingresar']) || $_SESSION['Ingresar'] !== true) {
    require_once __DIR__ . '/Vistas/login.php';
    exit();
}

// =====================================================================
// 6. DELEGACIÓN A LA PLANTILLA PRINCIPAL (Núcleo MVC)
// =====================================================================
require_once __DIR__ . '/Controladores/PlantillasC.php';

try {
    $plantilla = new PlantillaControlador();
    $plantilla->LlamarPlantilla();
} catch (Exception $e) {
    http_response_code(500);
    die("Error crítico del sistema: " . $e->getMessage());
}