
<?php
require_once __DIR__ . "/Modelos/ConexionBD.php";
// =============================
// Cargar Composer
// =============================
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    die("No se encontró vendor/autoload.php");
}

require_once __DIR__ . '/vendor/autoload.php';

// =============================
// Cargar .env
// =============================
try {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();
} catch (Exception $e) {
    die("Error cargando .env: " . $e->getMessage());
}

// =============================
// Cargar ConexionBD
// =============================
require_once __DIR__ . "/Modelos/ConexionBD.php";

echo "<pre>";

echo "===== VARIABLES DE ENTORNO =====\n";
echo "DB_HOST: " . ($_ENV['DB_HOST'] ?? 'NO DEFINIDA') . PHP_EOL;
echo "DB_NAME: " . ($_ENV['DB_NAME'] ?? 'NO DEFINIDA') . PHP_EOL;
echo "DB_USER: " . ($_ENV['DB_USER'] ?? 'NO DEFINIDO') . PHP_EOL;
echo "DB_PASS: " . (isset($_ENV['DB_PASS']) ? 'DEFINIDA' : 'NO DEFINIDA') . PHP_EOL;

echo "\n===== CONEXIÓN =====\n";

try {

    $conexion = ConexionBD::getInstancia();

    echo "✅ Conexión exitosa\n";

    $base = $conexion->query("SELECT DATABASE()")->fetchColumn();

    echo "Base actual: " . $base . PHP_EOL;

    echo "\n===== USUARIOS =====\n";

    $stmt = $conexion->query("SELECT usuario, estado FROM usuarios LIMIT 10");

    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

} catch (Exception $e) {

    echo "❌ Error:\n";
    echo $e->getMessage();

}


echo password_hash("123", PASSWORD_DEFAULT);

echo "</pre>";