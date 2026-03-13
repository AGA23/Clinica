<?php

require_once "ConexionBD.php";

class AdminM { 

    // --- MÉTODOS DE LECTURA ---
    
    public static function IngresarAdminM($tablaBD, $datosC){
        try {
            $pdo = ConexionBD::getInstancia()->prepare("SELECT * FROM $tablaBD WHERE usuario = :usuario");
            $pdo->execute([":usuario" => $datosC["usuario"]]);
            return $pdo->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en IngresarAdminM: " . $e->getMessage());
            return false;
        }
    }

    public static function VerPerfilAdminM($tablaBD, $id){
        try {
            $pdo = ConexionBD::getInstancia()->prepare("SELECT * FROM $tablaBD WHERE id = :id");
            $pdo->execute([":id" => $id]);
            return $pdo->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en VerPerfilAdminM: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerPerfilAdminM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM administradores WHERE id = :id");
            $stmt->execute([":id" => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerPerfilAdminM: " . $e->getMessage());
            return false;
        }
    }

    public static function ListarAdminsM($id_actual) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT * FROM administradores WHERE id != :id_actual ORDER BY apellido ASC, nombre ASC"
            );
            $stmt->execute([":id_actual" => $id_actual]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ListarAdminsM: " . $e->getMessage());
            return [];
        }
    }

    // --- MÉTODOS DE ESCRITURA ---
    
    public static function ActualizarPerfilAdminM($tablaBD, $datosC){
        try {
            $pdo = ConexionBD::getInstancia()->prepare("UPDATE $tablaBD SET usuario = :usuario, clave = :clave, nombre = :nombre, apellido = :apellido, foto = :foto WHERE id = :id");
            return $pdo->execute([
                ":id" => $datosC["id"],
                ":usuario" => $datosC["usuario"],
                ":clave" => $datosC["clave"],
                ":nombre" => $datosC["nombre"],
                ":apellido" => $datosC["apellido"],
                ":foto" => $datosC["foto"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en ActualizarPerfilAdminM: " . $e->getMessage());
            return false;
        }
    }

    public static function CrearAdminM($datos) {
        try {
            $sql = "INSERT INTO administradores (nombre, apellido, usuario, clave, rol) 
                    VALUES (:nombre, :apellido, :usuario, :clave, :rol)";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":nombre"   => $datos["nombre"],
                ":apellido" => $datos["apellido"],
                ":usuario"  => $datos["usuario"],
                ":clave"    => $datos["clave"],
                ":rol"      => "Administrador"
            ]);
        } catch (PDOException $e) {
            error_log("Error en CrearAdminM: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarAdminM($datos) {
        try {
            $sql = "UPDATE administradores SET nombre = :nombre, apellido = :apellido, usuario = :usuario";
            $params = [
                ":id"       => $datos["id"],
                ":nombre"   => $datos["nombre"],
                ":apellido" => $datos["apellido"],
                ":usuario"  => $datos["usuario"]
            ];
            
            if ($datos["clave"] !== null) {
                $sql .= ", clave = :clave";
                $params[":clave"] = $datos["clave"];
            }
            
            $sql .= " WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error en ActualizarAdminM: " . $e->getMessage());
            return false;
        }
    }

    public static function BorrarAdminM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM administradores WHERE id = :id");
            return $stmt->execute([":id" => $id]);
        } catch (PDOException $e) {
            error_log("Error en BorrarAdminM: " . $e->getMessage());
            return false;
        }
    }
}