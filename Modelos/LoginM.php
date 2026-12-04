<?php


require_once "ConexionBD.php";

class LoginM
{
    /**
     * Obtiene los datos de un usuario y su perfil asociado usando el nombre de usuario.
     * La autenticación se realiza contra la tabla 'usuarios' y los datos del
     * perfil se obtienen mediante LEFT JOINs.
     *
     * @param string $usuario El nombre de usuario a buscar.
     * @return array|false Un array con los datos del usuario si se encuentra y está activo, o false en caso contrario.
     */
    public static function ObtenerUsuarioPorUsername(string $usuario)
    {
        try {
            $conexion = ConexionBD::getInstancia();

            
            
            $sql = "
               SELECT 
                    u.id, 
                    u.usuario, 
                    u.clave, 
                    u.rol, 
                    u.estado,
                    COALESCE(a.nombre, d.nombre, s.nombre, p.nombre) AS nombre,
                    COALESCE(a.apellido, d.apellido, s.apellido, p.apellido) AS apellido,
                    COALESCE(a.foto, d.foto, s.foto, p.foto) AS foto,
                    s.id_consultorio AS id_consultorio -- Simplificado para obtenerlo solo de secretarios
                FROM usuarios u
                LEFT JOIN administradores a ON u.id = a.id_usuario AND a.eliminado_en IS NULL
                LEFT JOIN doctores d ON u.id = d.id_usuario AND d.eliminado_en IS NULL
                LEFT JOIN secretarios s ON u.id = s.id_usuario AND s.eliminado_en IS NULL
                LEFT JOIN pacientes p ON u.id = p.id_usuario AND p.eliminado_en IS NULL
                WHERE 
                    u.usuario_activo = :usuario -- <-- LÍNEA CRÍTICA CORREGIDA
                LIMIT 1
            ";

            $stmt = $conexion->prepare($sql);
            $stmt->execute([':usuario' => $usuario]);
            
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            // Si se encontró un usuario, lo devolvemos. Si no, fetch() devuelve false automáticamente.
            return $resultado;

        } catch (PDOException $e) {
            // Un error a este nivel es grave, debe ser registrado.
            error_log("Error fatal en el login: " . $e->getMessage());
            return false;
        }
    }
}