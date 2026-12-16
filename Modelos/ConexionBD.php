<?php

class ConexionBD {

    private static $instancia = null;
    private $bd;

    private function __construct() {
        try {
            // Lee las variables del archivo .env que cargamos en index.php
            // El '??' es un respaldo de seguridad, pero no debería usarse si el .env está bien configurado.
            $host = $_ENV['DB_HOST'] ?? 'localhost';
            $dbname = $_ENV['DB_NAME'] ?? '';
            $usuario = $_ENV['DB_USER'] ?? '';
            $clave = $_ENV['DB_PASS'] ?? '';
            
            $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
            
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            $this->bd = new PDO($dsn, $usuario, $clave, $opciones);
            
            $this->bd->exec("SET time_zone = '-03:00'; SET SQL_MODE = 'STRICT_ALL_TABLES,NO_AUTO_VALUE_ON_ZERO';");
            
        } catch (PDOException $e) {
            if (PHP_SAPI === 'cli') throw $e;
            error_log('Conexión no disponible: '.$e->getCode());
            http_response_code(503);
            die("Error interno del servidor. No se pudo establecer conexión con la base de datos.");
        }
    }

    public static function getInstancia() {
        if (self::$instancia === null) {
            self::$instancia = new ConexionBD();
        }
        return self::$instancia->bd;
    }

    private function __clone() {}

    public function __wakeup() {
        throw new Exception("No se permite deserializar la conexión a la base de datos.");
    }
}