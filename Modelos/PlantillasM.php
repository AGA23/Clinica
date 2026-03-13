<?php

require_once 'ConexionBD.php';

class PlantillasM {

    /**
     * Obtiene todas las plantillas de un tipo específico (ej. 'receta' o 'certificado').
     */
    public static function ObtenerPlantillasPorTipoM($tipo) {
        try {
            $sql = "SELECT id, titulo FROM plantillas_documentos WHERE tipo = :tipo ORDER BY titulo ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':tipo' => $tipo]);
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            error_log("Error en ObtenerPlantillasPorTipoM: " . $e->getMessage());
            return []; // Devuelve un array vacío para no romper los <select> de la vista
        }
    }

    /**
     * Obtiene el contenido de una plantilla específica por su ID.
     */
    public static function ObtenerContenidoPlantillaM($id) {
        try {
            $sql = "SELECT contenido FROM plantillas_documentos WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            return $stmt->fetch();
            
        } catch (PDOException $e) {
            error_log("Error en ObtenerContenidoPlantillaM: " . $e->getMessage());
            return false; // Devuelve false para que el Controlador/AJAX sepa que falló
        }
    }
}