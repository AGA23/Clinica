<?php

require_once "ConexionBD.php";

class PlantillasCorreoM {

    // =========================================================================
    // LECTURA DE PLANTILLA
    // =========================================================================
    public static function ObtenerPlantillaPorIdentificador($identificador) {
        try {
            $sql = "SELECT * FROM plantillas_correo WHERE identificador = :identificador LIMIT 1";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([":identificador" => $identificador]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Error en PlantillasCorreoM::ObtenerPlantillaPorIdentificador: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    // ACTUALIZACIÓN DE PLANTILLA
    // =========================================================================
    public static function ActualizarPlantillaM($datos) {
        try {
            $sql = "UPDATE plantillas_correo SET 
                        asunto = :asunto, 
                        cuerpo_html = :cuerpo_html, 
                        tiempo_envio_horas = :tiempo_envio_horas 
                    WHERE identificador = :identificador";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            
            return $stmt->execute([
                ":identificador"      => $datos["identificador"],
                ":asunto"             => $datos["asunto"],
                ":cuerpo_html"        => $datos["cuerpo_html"],
                ":tiempo_envio_horas" => $datos["tiempo_envio_horas"]
            ]);

        } catch (PDOException $e) {
            error_log("Error en PlantillasCorreoM::ActualizarPlantillaM: " . $e->getMessage());
            return false;
        }
    }
}