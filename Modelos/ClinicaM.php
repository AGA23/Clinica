<?php
require_once "ConexionBD.php";

class ClinicaM {

    // =========================================================================
    //  OBTENER DATOS DE LA CLÍNICA
    // =========================================================================
    static public function ObtenerDatosGlobalesM() {
        try {
           
            $sql = "SELECT 
                        intro AS nombre_clinica, 
                        cuit AS cuit_clinica,
                        logo AS logo_clinica,
                        correo AS correo_clinica
                    FROM inicio 
                    WHERE id = 1 
                    LIMIT 1";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$resultado) {
                return [
                    'nombre_clinica' => 'Clínica No Configurada',
                    'cuit_clinica'   => 'CUIT No Configurado',
                    'correo_clinica' => 'Correo No Configurado',
                    'logo_clinica'   => null
                ];
            }

            return $resultado;

        } catch (PDOException $e) {
            error_log("Error en ClinicaM::ObtenerDatosGlobalesM: " . $e->getMessage());
            return [
                'nombre_clinica' => 'Error al Cargar Nombre',
                'cuit_clinica'   => 'Error al Cargar CUIT',
                'correo_clinica' => 'Error al Cargar Correo',
                'logo_clinica'   => null
            ];
        }
    }

    // =========================================================================
    //  ACTUALIZAR DATOS
    // =========================================================================
    public static function ActualizarDatosGlobalesM($datos) {
        try {
            $sql = "UPDATE inicio SET 
                        intro = :intro,
                        cuit = :cuit,
                        logo = :logo,
                        correo = :correo
                    WHERE id = 1"; 
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ':intro'  => $datos["intro"],
                ':cuit'   => $datos["cuit"],
                ':logo'   => $datos["logo"],
                ':correo' => $datos["correo"]
            ]);

        } catch (PDOException $e) {
            error_log("Error en ClinicaM::ActualizarDatosGlobalesM: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    //  CRON JOB / TAREA AUTOMÁTICA (Marcar Ausentes)
    // =========================================================================
    public static function MarcarAusentesPorCierreConsultorio($id_consultorio) {
        try {
            $dia_semana = date('N');
            $hoy = date('Y-m-d');
            $ahora = date('H:i:s');
            $pdo = ConexionBD::getInstancia();

            // 1. Obtener horario de cierre
            $sql = "SELECT hora_cierre FROM horarios_consultorios WHERE id_consultorio = :id AND dia_semana = :dia";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $id_consultorio, ':dia' => $dia_semana]);

            $horario = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$horario || empty($horario['hora_cierre'])) return false;

            // 2. Si aún no cerró, salir
            if ($ahora < $horario['hora_cierre']) return false;

            // 3. Marcar ausentes
            $sql_update = "UPDATE citas SET estado = 'Ausente' 
                           WHERE fecha = :hoy AND id_consultorio = :id AND estado = 'Pendiente'";
            $stmt_update = $pdo->prepare($sql_update);
            return $stmt_update->execute([':hoy' => $hoy, ':id' => $id_consultorio]);

        } catch (PDOException $e) {
            error_log("Error en MarcarAusentesPorCierreConsultorio: " . $e->getMessage());
            return false;
        }
    }
}