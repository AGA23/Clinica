<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ====================================
// CARGAR COMPOSER Y .ENV
// ====================================

require_once __DIR__ . '/vendor/autoload.php';

try {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();
} catch (Exception $e) {
    die("Error cargando .env: " . $e->getMessage());
}

// ====================================
// CARGAR MODELOS
// ====================================

require_once "Modelos/ConexionBD.php";
require_once "Modelos/LoginM.php";

// ====================================
// CONFIGURACIÓN DE PRUEBA
// ====================================

$usuario_a_probar = 'admin';
$clave_a_probar   = 'admin123';

echo "<h1>TEST COMPLETO DE LOGIN</h1>";

echo "<hr>";

echo "<h2>1. Variables de entorno</h2>";

echo "<pre>";
var_dump([
    'DB_HOST' => $_ENV['DB_HOST'] ?? null,
    'DB_NAME' => $_ENV['DB_NAME'] ?? null,
    'DB_USER' => $_ENV['DB_USER'] ?? null,
]);
echo "</pre>";

echo "<hr>";

// ====================================
// TEST CONEXIÓN
// ====================================

echo "<h2>2. Prueba de conexión</h2>";

try {

    $db = ConexionBD::getInstancia();

    echo "<span style='color:green;font-weight:bold'>";
    echo "✓ Conexión OK";
    echo "</span>";

    $stmt = $db->query("SELECT DATABASE() AS bd");

    echo "<pre>";
    var_dump($stmt->fetch(PDO::FETCH_ASSOC));
    echo "</pre>";

} catch (Exception $e) {

    echo "<span style='color:red;font-weight:bold'>";
    echo "✗ Error de conexión";
    echo "</span>";

    echo "<pre>";
    echo $e->getMessage();
    echo "</pre>";

    die();
}

echo "<hr>";

// ====================================
// BUSCAR USUARIO
// ====================================

echo "<h2>3. Buscar usuario</h2>";

$datosUsuario = LoginM::ObtenerUsuarioPorUsername($usuario_a_probar);

echo "<pre>";
var_dump($datosUsuario);
echo "</pre>";

if (!$datosUsuario) {

    echo "<span style='color:red;font-weight:bold'>";
    echo "✗ Usuario NO encontrado";
    echo "</span>";

    try {

        $stmt = $db->query("
            SELECT
                id,
                usuario,
                usuario_activo,
                estado,
                eliminado_en
            FROM usuarios
        ");

        echo "<h3>Usuarios existentes:</h3>";

        echo "<pre>";
        print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
        echo "</pre>";

    } catch (Exception $e) {

        echo "<pre>";
        echo $e->getMessage();
        echo "</pre>";
    }

    die();
}

echo "<span style='color:green;font-weight:bold'>";
echo "✓ Usuario encontrado";
echo "</span>";

echo "<hr>";

// ====================================
// PASSWORD VERIFY
// ====================================

echo "<h2>4. Verificar contraseña</h2>";

echo "<p><b>Contraseña ingresada:</b> {$clave_a_probar}</p>";

echo "<p><b>Hash almacenado:</b></p>";

echo "<textarea rows='4' cols='120'>";
echo htmlspecialchars($datosUsuario['clave']);
echo "</textarea>";

echo "<br><br>";

$password_ok = password_verify(
    $clave_a_probar,
    $datosUsuario['clave']
);

echo "<pre>";
var_dump($password_ok);
echo "</pre>";

if (!$password_ok) {

    echo "<span style='color:red;font-weight:bold'>";
    echo "✗ password_verify() devolvió FALSE";
    echo "</span>";

    echo "<h3>Hash nuevo para admin123</h3>";

    $nuevo_hash = password_hash(
        $clave_a_probar,
        PASSWORD_DEFAULT
    );

    echo "<textarea rows='4' cols='120'>";
    echo htmlspecialchars($nuevo_hash);
    echo "</textarea>";

    die();
}

echo "<span style='color:green;font-weight:bold'>";
echo "✓ Contraseña correcta";
echo "</span>";

echo "<hr>";

// ====================================
// ESTADO
// ====================================

echo "<h2>5. Verificar estado</h2>";

echo "<pre>";
var_dump($datosUsuario['estado']);
echo "</pre>";

$estado_ok = (
    trim($datosUsuario['estado']) === 'Activo'
);

echo "<pre>";
var_dump($estado_ok);
echo "</pre>";

if (!$estado_ok) {

    echo "<span style='color:red;font-weight:bold'>";
    echo "✗ El estado no es 'Activo'";
    echo "</span>";

    die();
}

echo "<span style='color:green;font-weight:bold'>";
echo "✓ Estado correcto";
echo "</span>";

echo "<hr>";

// ====================================
// SIMULACIÓN EXACTA DEL LOGIN
// ====================================

echo "<h2>6. Simulación exacta del LoginC</h2>";

$login_correcto =
    $datosUsuario &&
    $datosUsuario['estado'] === 'Activo' &&
    password_verify(
        $clave_a_probar,
        $datosUsuario['clave']
    );

echo "<pre>";
var_dump($login_correcto);
echo "</pre>";

if ($login_correcto) {

    echo "<h1 style='color:green'>";
    echo "LOGIN EXITOSO";
    echo "</h1>";

} else {

    echo "<h1 style='color:red'>";
    echo "LOGIN FALLIDO";
    echo "</h1>";
}

echo "<hr>";

echo "<h2>Datos completos del usuario</h2>";

echo "<pre>";
print_r($datosUsuario);
echo "</pre>";