<?php


require_once "ConexionBD.php";

class LoginM
{
    // =========================================================================
    //  BUSCAR USUARIO EN TODAS LAS TABLAS
    // =========================================================================
    public static function ObtenerUsuarioPorUsername(string $usuario)
    {
        $conexion = ConexionBD::getInstancia();
        
        // Orden de prioridad lógico (primero personal interno, luego pacientes)
        $tablas_roles = ['administradores', 'doctores', 'secretarios', 'pacientes'];
        
        foreach ($tablas_roles as $tabla) {
            try {
                // Secretarios y Doctores tienen la columna id_consultorio. Los demás no.
                if (in_array($tabla, ['secretarios', 'doctores'])) {
                    $sql = "SELECT id, usuario, clave, rol, nombre, apellido, foto, id_consultorio 
                            FROM $tabla WHERE usuario = :usuario LIMIT 1";
                } else {
                    $sql = "SELECT id, usuario, clave, rol, nombre, apellido, foto 
                            FROM $tabla WHERE usuario = :usuario LIMIT 1";
                }
                
                $stmt = $conexion->prepare($sql);
                $stmt->execute([':usuario' => $usuario]); 
                
                $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($resultado) {
                    return $resultado;
                }

            } catch (PDOException $e) {
                // Si una tabla falla (ej. fue borrada), no rompe el login,
                // solo lo anota en el log y sigue buscando en las demás.
                error_log("Error buscando usuario en la tabla '$tabla': " . $e->getMessage());
            }
        }
        
        return false;
    }
}