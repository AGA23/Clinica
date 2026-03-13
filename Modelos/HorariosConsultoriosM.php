<?php

require_once "ConexionBD.php";

class HorariosConsultoriosM {

    public static function ObtenerHorariosPorConsultorio($id_consultorio) {
        try {
            $sql = "SELECT 
                        id_consultorio, 
                        dia_semana, 
                        hora_apertura AS hora_inicio, 
                        hora_cierre AS hora_fin 
                    FROM horarios_consultorios 
                    WHERE id_consultorio = :id_consultorio";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_consultorio' => $id_consultorio]); 

            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en ObtenerHorariosPorConsultorio: " . $e->getMessage());
            return [];
        }
    }
}