<?php
declare(strict_types=1);

use Clinica\Sesion;

ini_set('display_errors', '0');
date_default_timezone_set('America/Argentina/Buenos_Aires');
require_once __DIR__ . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();

foreach (['DB_HOST','DB_NAME','DB_USER','DB_PASS','APP_HTTPS'] as $key) {
    $_ENV[$key] ??= getenv($key) ?: '';
}
if (is_file(__DIR__.'/config.php')) {
    require_once __DIR__.'/config.php';
}
defined('BASE_URL') || define('BASE_URL', '/clinica/');
defined('ROOT_PATH') || define('ROOT_PATH', __DIR__.'/');
defined('VIEWS_PATH') || define('VIEWS_PATH', ROOT_PATH.'Vistas/');

spl_autoload_register(static function (string $name): void {
    if (!preg_match('/^[A-Za-z_][A-Za-z_0-9]*$/D', $name)) return;
    foreach (['Modelos','Controladores','Helpers'] as $dir) {
        $file = __DIR__."/$dir/$name.php";
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

if (PHP_SAPI !== 'cli') {
    ob_start();
    set_exception_handler(static function (Throwable $error): void {
        error_log(sprintf('Clínica %s (%s) %s:%d', get_class($error), $error->getCode(), basename($error->getFile()), $error->getLine()));
        while (ob_get_level()) ob_end_clean();
        http_response_code(500);
        echo 'No se pudo completar la operación. Volvé a intentarlo o contactá al administrador.';
    });
    Sesion::iniciar();
}
