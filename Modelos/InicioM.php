<?php

require_once "ConexionBD.php";

class InicioM { 

    public static function MostrarInicioM($tablaBD, $id) {
        try {
            // Se asume que $tablaBD está controlada desde el Controlador para evitar inyección SQL
            $sql = "SELECT id, intro, horaE, horaS, direccion, telefono, correo, logo, favicon FROM $tablaBD WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error en MostrarInicioM: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerEstadisticasAdminM() {
        $pdo = ConexionBD::getInstancia();
        $estadisticas = [];

        try {
            $estadisticas['doctores'] = $pdo->query("SELECT COUNT(*) FROM doctores")->fetchColumn();
            $estadisticas['pacientes'] = $pdo->query("SELECT COUNT(*) FROM pacientes")->fetchColumn();
            $estadisticas['secretarios'] = $pdo->query("SELECT COUNT(*) FROM secretarios")->fetchColumn();

            $stmt_citas = $pdo->prepare(
                "SELECT COUNT(*) FROM citas 
                 WHERE estado IN ('Completada', 'Pendiente', 'Confirmada') 
                 AND inicio >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
            );
            $stmt_citas->execute();
            $estadisticas['citas_semana'] = $stmt_citas->fetchColumn();

            return $estadisticas;

        } catch (PDOException $e) {
            error_log("Error en ObtenerEstadisticasAdminM: " . $e->getMessage());
            return [
                'doctores' => 0,
                'pacientes' => 0,
                'secretarios' => 0,
                'citas_semana' => 0
            ];
        }
    }
   
    public static function ActualizarInicioM($tablaBD, $datosC) {
        try {
            $sql = "UPDATE $tablaBD SET 
                        intro = :intro, direccion = :direccion, horaE = :horaE, horaS = :horaS, 
                        telefono = :telefono, correo = :correo, logo = :logo, favicon = :favicon 
                    WHERE id = :id";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            
            return $stmt->execute([
                ":id"        => $datosC["id"],
                ":intro"     => $datosC["intro"],
                ":direccion" => $datosC["direccion"],
                ":horaE"     => $datosC["horaE"],
                ":horaS"     => $datosC["horaS"],
                ":telefono"  => $datosC["telefono"],
                ":correo"    => $datosC["correo"],
                ":logo"      => $datosC["logo"],
                ":favicon"   => $datosC["favicon"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en ActualizarInicioM: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerDatosDashboardDoctor($id_doctor) {
        $pdo = ConexionBD::getInstancia();
        $datos = [];

        try {
            // 1. Obtener Citas Futuras
            $sql_citas = "SELECT id, nyaP, motivo, inicio, fin, estado 
                          FROM citas 
                          WHERE id_doctor = :id_doctor 
                            AND fin > NOW() 
                            AND estado NOT IN ('Cancelada', 'Completada')";
            
            $stmt_citas = $pdo->prepare($sql_citas);
            $stmt_citas->execute([':id_doctor' => $id_doctor]);
            $citas_futuras = $stmt_citas->fetchAll();

            // 2. Obtener Bloqueos Futuros
            $stmt_bloqueos = $pdo->prepare("SELECT id, motivo, inicio, fin 
                                          FROM bloqueos_doctor 
                                          WHERE id_doctor = :id_doctor AND fin >= NOW() 
                                          ORDER BY inicio ASC");
            $stmt_bloqueos->execute([':id_doctor' => $id_doctor]);
            $bloqueos_futuros_db = $stmt_bloqueos->fetchAll();

            // 3. Procesamiento y Clasificación de Datos
            $eventos_de_hoy = [];
            $bloqueos_futuros_lista = [];
            $citas_proximas_count = 0;
            $hoy_Ymd = date('Y-m-d');

            foreach($citas_futuras as $cita) {
                if (date('Y-m-d', strtotime($cita['inicio'])) === $hoy_Ymd) {
                    $eventos_de_hoy[] = $cita; 
                }
                $citas_proximas_count++;
            }

            foreach($bloqueos_futuros_db as $bloqueo) {
                $bloqueo_formateado = [
                    'id'     => $bloqueo['id'],
                    'nyaP'   => 'BLOQUEADO', 
                    'motivo' => $bloqueo['motivo'],
                    'inicio' => $bloqueo['inicio'],
                    'fin'    => $bloqueo['fin'],
                    'estado' => 'Bloqueado'
                ];

                $bloqueos_futuros_lista[] = $bloqueo_formateado; 

                if (date('Y-m-d', strtotime($bloqueo['inicio'])) === $hoy_Ymd) {
                    $eventos_de_hoy[] = $bloqueo_formateado;
                }
            }

            usort($eventos_de_hoy, function($a, $b) {
                return strtotime($a['inicio']) - strtotime($b['inicio']);
            });

            // 4. Datos para WIDGETS
            $datos['citas_hoy'] = 0;
            foreach ($eventos_de_hoy as $evento) {
                if ($evento['nyaP'] !== 'BLOQUEADO') $datos['citas_hoy']++;
            }
            $datos['citas_proximas'] = $citas_proximas_count; 

            // 5. Total de Pacientes Únicos Atendidos
            $stmt_pacientes = $pdo->prepare(
                "SELECT COUNT(DISTINCT id_paciente) FROM citas 
                 WHERE id_doctor = :id_doctor AND estado = 'Completada'"
            );
            $stmt_pacientes->execute([':id_doctor' => $id_doctor]);
            $datos['pacientes_atendidos'] = $stmt_pacientes->fetchColumn();

            // 6. Datos para Gráfico
            $stmt_grafico = $pdo->prepare(
                "SELECT DATE_FORMAT(inicio, '%Y-%m') as mes, COUNT(*) as total 
                 FROM citas 
                 WHERE id_doctor = :id_doctor AND estado = 'Completada' AND inicio >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                 GROUP BY mes ORDER BY mes ASC"
            );
            $stmt_grafico->execute([':id_doctor' => $id_doctor]);
            $datos['grafico_citas'] = $stmt_grafico->fetchAll();

            // 7. Asignar listas
            $datos['lista_citas_hoy'] = $eventos_de_hoy; 
            $datos['bloqueos_futuros'] = $bloqueos_futuros_lista; 

            return $datos;

        } catch (PDOException $e) {
            error_log("Error en ObtenerDatosDashboardDoctor: " . $e->getMessage());
            return [
                'citas_hoy' => 0,
                'citas_proximas' => 0,
                'pacientes_atendidos' => 0,
                'lista_citas_hoy' => [],
                'grafico_citas' => [],
                'bloqueos_futuros' => [] 
            ];
        }
    }

    public static function ObtenerDatosDashboardSecretario() {
        $pdo = ConexionBD::getInstancia();
        $datos = [];
        $hoy = date('Y-m-d');

        try {
            $stmt_citas_hoy = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE DATE(inicio) = :hoy");
            $stmt_citas_hoy->execute([':hoy' => $hoy]);
            $datos['citas_hoy'] = $stmt_citas_hoy->fetchColumn();

            $datos['total_pacientes'] = $pdo->query("SELECT COUNT(*) FROM pacientes")->fetchColumn();

            $stmt_citas_pendientes = $pdo->query("SELECT COUNT(*) FROM citas WHERE estado = 'Pendiente' AND inicio > NOW()");
            $datos['citas_pendientes'] = $stmt_citas_pendientes->fetchColumn();

            $stmt_agenda = $pdo->prepare(
                "SELECT c.id, c.inicio, c.nyaP, d.apellido as doctor, co.nombre as consultorio, c.estado
                 FROM citas c 
                 JOIN doctores d ON c.id_doctor = d.id 
                 JOIN consultorios co ON c.id_consultorio = co.id 
                 WHERE DATE(c.inicio) = :hoy 
                 ORDER BY c.inicio ASC"
            );
            $stmt_agenda->execute([':hoy' => $hoy]);
            $datos['agenda_dia'] = $stmt_agenda->fetchAll();

            return $datos;

        } catch (PDOException $e) {
            error_log("Error en ObtenerDatosDashboardSecretario: " . $e->getMessage());
            return [ 
                'citas_hoy' => 0, 
                'total_pacientes' => 0, 
                'citas_pendientes' => 0, 
                'agenda_dia' => [] 
            ];
        }
    }
}