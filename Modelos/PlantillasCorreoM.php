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
            $sql = "INSERT INTO plantillas_correo(identificador,asunto,cuerpo_html,tiempo_envio_horas)
                    VALUES(:identificador,:asunto,:cuerpo_html,:tiempo_envio_horas) ON DUPLICATE KEY UPDATE
                    asunto=VALUES(asunto), cuerpo_html=VALUES(cuerpo_html), tiempo_envio_horas=VALUES(tiempo_envio_horas)";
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