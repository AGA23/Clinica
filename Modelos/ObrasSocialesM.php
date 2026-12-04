<?php

require_once "ConexionBD.php";

class ObrasSocialesM {

    // =========================================================================
    // CONSULTAS BASE (OBRAS SOCIALES)
    // =========================================================================

    static public function ObtenerTodasM() {
        try {
            // ADAPTADO: Las listamos todas en el panel de admin, pero ordenamos las inactivas al final.
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM obras_sociales ORDER BY activo DESC, nombre ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerTodasM: " . $e->getMessage());
            return [];
        }
    }

    // NUEVO MÉTODO: Para usar en los <select> de pacientes y citas.
    // Solo debe devolver las que están activas.
    static public function ObtenerObrasSocialesActivasM() {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT id, nombre FROM obras_sociales WHERE activo = 1 ORDER BY nombre ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerObrasSocialesActivasM: " . $e->getMessage());
            return [];
        }
    }

    static public function CrearObraSocialM($datos) {
        try {
            // ADAPTADO: Se inserta con activo = 1 por defecto
            $sql = "INSERT INTO obras_sociales (nombre, sigla, tipo, cuit, activo) VALUES (:nombre, :sigla, :tipo, :cuit, 1)";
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

    static public function EditarObraSocialM($datos) {
        try {
            // Nota: Aquí podrías añadir la actualización del campo 'activo' si lo pusieras en un formulario,
            // por ahora lo dejamos como está para mantener la compatibilidad con tu vista.
            $sql = "UPDATE obras_sociales SET nombre = :nombre, sigla = :sigla, tipo = :tipo, cuit = :cuit WHERE id = :id";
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

    static public function BorrarObraSocialM($id) {
        $pdo = ConexionBD::getInstancia();
        try {
            // Intentamos eliminación física
            $stmt = $pdo->prepare("DELETE FROM obras_sociales WHERE id = :id");
            return $stmt->execute([":id" => $id]);
        } catch (PDOException $e) {
            // ADAPTACIÓN: Soft-Delete Fallback.
            // Si falla por Foreign Key (está vinculada a la tabla paciente_cobertura)
            if ($e->getCode() == '23000') {
                error_log("Obra Social en uso. Desactivando lógicamente ID: " . $id);
                // 1. Desactivamos la obra social
                $pdo->prepare("UPDATE obras_sociales SET activo = 0 WHERE id = :id")->execute([':id' => $id]);
                // 2. Desactivamos también todos sus planes para mantener consistencia
                $pdo->prepare("UPDATE planes_obras SET activo = 0 WHERE id_obra_social = :id")->execute([':id' => $id]);
                return true; // Retornamos true porque la acción "borrar de la lista activa" tuvo éxito.
            }
            error_log("Error en BorrarObraSocialM: " . $e->getMessage());
            return false;
        }
    }
    
    // =========================================================================
    // CONSULTAS DE PLANES (DEPENDIENTES)
    // =========================================================================

    static public function VerPlanesM($id_obra_social) {
        try {
            // ADAPTADO: Ordenamos los activos primero
            $sql = "SELECT id, nombre_plan, activo 
                    FROM planes_obras 
                    WHERE id_obra_social = :id_os 
                    ORDER BY activo DESC, nombre_plan ASC";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->bindParam(":id_os", $id_obra_social, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en VerPlanesM: " . $e->getMessage());
            return [];
        }
    }

    // NUEVO MÉTODO: Solo devuelve planes activos para los dropdowns.
    static public function ObtenerPlanesActivosPorOSM($id_obra_social) {
        try {
            $sql = "SELECT id, nombre_plan FROM planes_obras WHERE id_obra_social = :id_os AND activo = 1 ORDER BY nombre_plan ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([":id_os" => $id_obra_social]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    static public function CrearPlanM($datos) {
        try {
            // ADAPTADO: Se inserta como activo = 1
            $sql = "INSERT INTO planes_obras (id_obra_social, nombre_plan, activo) VALUES (:id_os, :nombre, 1)";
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
        $pdo = ConexionBD::getInstancia();
        try {
            $stmt = $pdo->prepare("DELETE FROM planes_obras WHERE id = :id");
            return $stmt->execute([":id" => $id_plan]);
        } catch (PDOException $e) {
            // ADAPTACIÓN: Soft-Delete Fallback para Planes
            if ($e->getCode() == '23000') {
                error_log("Plan en uso. Desactivando lógicamente ID: " . $id_plan);
                $stmt = $pdo->prepare("UPDATE planes_obras SET activo = 0 WHERE id = :id");
                return $stmt->execute([':id' => $id_plan]);
            }
            error_log("Error en BorrarPlanM: " . $e->getMessage());
            return false;
        }
    }
}