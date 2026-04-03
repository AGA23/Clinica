<?php

class ConexionBD {

    private static $instancia = null;
    private $bd;

    private function __construct() {
        try {
            // Variables de configuración obtenidas de forma segura desde el archivo .env
            // Se incluye un fallback (respaldo) por si la variable de entorno no existe
            $host = $_ENV['DB_HOST'] ?? 'db';
            $dbname = $_ENV['DB_NAME'] ?? 'clinica_db';
            $usuario = $_ENV['DB_USER'] ?? 'root';
            $clave = $_ENV['DB_PASS'] ?? 'root';
            
            // utf8mb4 es el estándar moderno, soporta una gama más amplia de caracteres
            $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
            
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // Previene inyecciones SQL más avanzadas
            ];

            $this->bd = new PDO($dsn, $usuario, $clave, $opciones);
            $this->bd->exec("SET time_zone = '-03:00';");
        } catch (PDOException $e) {
            // Se registra el error real en el log del servidor, pero no se expone al usuario final
            error_log("Error crítico de conexión a la base de datos: " . $e->getMessage());
            die("Error interno del servidor. No se pudo establecer conexión con la base de datos.");
        }
    }

    public static function getInstancia() {
        if (self::$instancia === null) {
            self::$instancia = new ConexionBD();
        }
        return self::$instancia->bd;
    }

    // Previene la clonación de la instancia (Refuerzo del patrón Singleton)
    private function __clone() {}

    // Previene la deserialización de la instancia
    public function __wakeup() {
        throw new Exception("No se permite deserializar la conexión a la base de datos.");
    }
}