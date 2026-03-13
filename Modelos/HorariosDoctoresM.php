<?php

require_once "ConexionBD.php";

class HorariosDoctoresM {

    public static function ObtenerHorariosPorDoctor($id_doctor) {
        try {
            $sql = "SELECT 
                        id_doctor,
                        id_consultorio, 
                        dia_semana, 
                        hora_inicio, 
                        hora_fin 
                    FROM horarios_doctores 
                    WHERE id_doctor = :id_doctor";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_doctor' => $id_doctor]);

            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en ObtenerHorariosPorDoctor: " . $e->getMessage());
            return [];
        }
    }
}