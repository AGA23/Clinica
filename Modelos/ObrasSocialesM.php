<?php


require_once "ConexionBD.php";

class ObrasSocialesM {

    // =========================================================================
    // CONSULTAS BASE (OBRAS SOCIALES)
    // =========================================================================

    static public function ObtenerTodasM($tabla) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM $tabla ORDER BY id ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerTodasM ($tabla): " . $e->getMessage());
            return [];
        }
    }

    static public function ObtenerNombrePorCitaM($tablaCitas, $tablaObras, $idCita) {
        try {
            $sql = "SELECT O.nombre as nombre_obra_social
                    FROM $tablaObras O
                    INNER JOIN $tablaCitas C ON C.id_tipo_pago = O.id
                    WHERE C.id = :id_cita";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([":id_cita" => $idCita]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerNombrePorCitaM: " . $e->getMessage());
            return false;
        }
    }

    static public function CrearObraSocialM($tabla, $datos) {
        try {
            $sql = "INSERT INTO $tabla (nombre, sigla, tipo, cuit) VALUES (:nombre, :sigla, :tipo, :cuit)";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            
            return $stmt->execute([
                ":nombre" => $datos["nombre"],
                ":sigla"  => $datos["sigla"],
                ":tipo"   => $datos["tipo"],
                ":cuit"   => $datos["cuit"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en CrearObraSocialM: " . $e->getMessage());
            return false;
        }
    }

    static public function EditarObraSocialM($tabla, $datos) {
        try {
            $sql = "UPDATE $tabla SET nombre = :nombre, sigla = :sigla, tipo = :tipo, cuit = :cuit WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);

            return $stmt->execute([
                ":nombre" => $datos["nombre"],
                ":sigla"  => $datos["sigla"],
                ":tipo"   => $datos["tipo"],
                ":cuit"   => $datos["cuit"],
                ":id"     => $datos["id"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en EditarObraSocialM: " . $e->getMessage());
            return false;
        }
    }

    static public function BorrarObraSocialM($tabla, $id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM $tabla WHERE id = :id");
            return $stmt->execute([":id" => $id]);
        } catch (PDOException $e) {
            error_log("Error en BorrarObraSocialM (Foreign Key?): " . $e->getMessage());
            return false;
        }
    }
    
    // =========================================================================
    // CONSULTAS DE PLANES (DEPENDIENTES)
    // =========================================================================

    static public function VerPlanesM($id_obra_social) {
    try {
        // SQL limpio: buscamos en planes_obras donde id_obra_social coincide
        $sql = "SELECT id, nombre_plan 
                FROM planes_obras 
                WHERE id_obra_social = :id_os 
                ORDER BY nombre_plan ASC";
                
        $stmt = ConexionBD::getInstancia()->prepare($sql);
        $stmt->bindParam(":id_os", $id_obra_social, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en VerPlanesM: " . $e->getMessage());
        return [];
    }
}

    static public function CrearPlanM($datos) {
        try {
            $sql = "INSERT INTO planes_obras (id_obra_social, nombre_plan) VALUES (:id_os, :nombre)";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":id_os"   => $datos["id_obra_social"],
                ":nombre"  => $datos["nombre_plan"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en CrearPlanM: " . $e->getMessage());
            return false;
        }
    }

    static public function BorrarPlanM($id_plan) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM planes_obras WHERE id = :id");
            return $stmt->execute([":id" => $id_plan]);
        } catch (PDOException $e) {
            error_log("Error en BorrarPlanM: " . $e->getMessage());
            return false;
        }
    }
}