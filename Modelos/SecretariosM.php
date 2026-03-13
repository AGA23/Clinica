<?php

require_once "ConexionBD.php";

class SecretariosM {

    public static function ObtenerPerfilSecretarioM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM secretarios WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerPerfilSecretarioM: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarPerfilSecretarioM($datos) {
        try {
            $sql = "UPDATE secretarios SET 
                        nombre = :nombre, 
                        apellido = :apellido, 
                        usuario = :usuario, 
                        clave = :clave, 
                        foto = :foto 
                    WHERE id = :id";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":id"       => $datos["id"],
                ":nombre"   => $datos["nombre"],
                ":apellido" => $datos["apellido"],
                ":usuario"  => $datos["usuario"],
                ":clave"    => $datos["clave"],
                ":foto"     => $datos["foto"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en ActualizarPerfilSecretarioM: " . $e->getMessage());
            return false;
        }
    }

    public static function IngresarSecretarioM($usuario) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM secretarios WHERE usuario = :usuario");
            $stmt->execute([':usuario' => $usuario]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en IngresarSecretarioM: " . $e->getMessage());
            return false;
        }
    }

    public static function VerSecretariosM() {
        try {
            $sql = "SELECT S.*, C.nombre AS nombre_consultorio 
                    FROM secretarios AS S
                    LEFT JOIN consultorios AS C ON S.id_consultorio = C.id
                    ORDER BY S.apellido, S.nombre";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en VerSecretariosM: " . $e->getMessage());
            return [];
        }
    }

    public static function VerUnSecretarioM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM secretarios WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en VerUnSecretarioM: " . $e->getMessage());
            return false;
        }
    }

    public static function CrearSecretarioM($datosC) {
        try {
            $sql = "INSERT INTO secretarios (nombre, apellido, usuario, clave, rol) 
                    VALUES (:nombre, :apellido, :usuario, :clave, :rol)";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":nombre"   => $datosC["nombre"],
                ":apellido" => $datosC["apellido"],
                ":usuario"  => $datosC["usuario"],
                ":clave"    => $datosC["clave"],
                ":rol"      => $datosC["rol"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en CrearSecretarioM: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarSecretarioAdminM($datosC) {
        try {
            $sql = "UPDATE secretarios SET 
                        apellido = :apellido, 
                        nombre = :nombre, 
                        usuario = :usuario, 
                        id_consultorio = :id_consultorio";
            
            $params = [
                ":id"             => $datosC["id"],
                ":apellido"       => $datosC["apellido"],
                ":nombre"         => $datosC["nombre"],
                ":usuario"        => $datosC["usuario"],
                ":id_consultorio" => $datosC["id_consultorio"]
            ];

            if (!empty($datosC["clave"])) {
                $sql .= ", clave = :clave";
                $params[":clave"] = $datosC["clave"];
            }
            
            $sql .= " WHERE id = :id";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error en ActualizarSecretarioAdminM: " . $e->getMessage());
            return false;
        }
    }

    public static function BorrarSecretarioM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM secretarios WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error en BorrarSecretarioM: " . $e->getMessage());
            return false;
        }
    }
}