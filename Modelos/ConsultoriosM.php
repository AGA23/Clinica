<?php

require_once __DIR__ . '/ConexionBD.php';

class ConsultoriosM {

    public static function VerConsultoriosM($tablaBD, $columna, $valor) {
        try {
            $pdo = ConexionBD::getInstancia();
            if ($columna == null) {
                $stmt = $pdo->prepare("SELECT * FROM $tablaBD");
                $stmt->execute();
            } else {
                $stmt = $pdo->prepare("SELECT * FROM $tablaBD WHERE $columna = :valor");
                $stmt->execute([":valor" => $valor]);
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en VerConsultoriosM: " . $e->getMessage());
            return [];
        }
    }

    public static function ListarTodosLosConsultoriosM() {
        try {
            $sql = "SELECT id, nombre, direccion, telefono, email FROM consultorios ORDER BY nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ListarTodosLosConsultoriosM: " . $e->getMessage());
            return [];
        }
    }

    public static function VerConsultorioPorId($id) {
        if (empty($id) || !is_numeric($id)) return false;
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT id, nombre, direccion, telefono, email FROM consultorios WHERE id = :id");
            $stmt->execute([":id" => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function ObtenerDatosConsultorioM($id) {
        return self::VerConsultorioPorId($id); 
    }

    public static function ObtenerHorariosDeConsultorios() {
        try {
            $sql = "SELECT co.id AS id_consultorio, co.nombre AS nombre_consultorio, hc.dia_semana, hc.hora_apertura, hc.hora_cierre
                    FROM consultorios co JOIN horarios_consultorios hc ON co.id = hc.id_consultorio
                    ORDER BY co.nombre ASC, hc.dia_semana ASC";
            $pdo = ConexionBD::getInstancia()->prepare($sql);
            $pdo->execute();
            return $pdo->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function ObtenerHorariosParaEdicionM($id_consultorio) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT dia_semana, hora_apertura, hora_cierre FROM horarios_consultorios WHERE id_consultorio = :id");
            $stmt->execute([":id" => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

   public static function VerConsultoriosParaAdmin($id_consultorio_sesion = null) {
        try {
            $dia_semana_actual = date('N');
            
            /* ARQUITECTURA: Se utilizan dos parametros nombrados distintos (:dia_semana_1 y :dia_semana_2) 
               para evitar el error 'Invalid parameter number' de PDO al repetir variables en subconsultas */
            $sql = "SELECT co.id, co.nombre AS nombre_consultorio, co.direccion, co.telefono, ec.estado AS estado_manual,
                    (SELECT CONCAT(hc.hora_apertura, '|', hc.hora_cierre) 
                     FROM horarios_consultorios hc 
                     WHERE hc.id_consultorio = co.id AND hc.dia_semana = :dia_semana_1) AS horario_consultorio_hoy,
                    (SELECT GROUP_CONCAT(CONCAT_WS(':', CONCAT(d.nombre, ' ', d.apellido), CONCAT_WS('-', hd.hora_inicio, hd.hora_fin)) SEPARATOR ';')
                     FROM doctores d JOIN horarios_doctores hd ON d.id = hd.id_doctor
                     WHERE d.id_consultorio = co.id AND hd.dia_semana = :dia_semana_2) AS doctores_trabajando_hoy
                    FROM consultorios co
                    LEFT JOIN estados_consultorios ec ON co.id = ec.id_consultorio AND ec.fecha = CURDATE()";
            
            /* Mantenemos los dos puntos (:) en las claves del arreglo para garantizar compatibilidad */
            $params = [
                ':dia_semana_1' => $dia_semana_actual,
                ':dia_semana_2' => $dia_semana_actual
            ];

            /* ARQUITECTURA: Uso de !empty() para asegurar que si la sesion trae "" o 0, no intente filtrar */
            if (!empty($id_consultorio_sesion)) {
                $sql .= " WHERE co.id = :id_consultorio_sesion";
                $params[':id_consultorio_sesion'] = $id_consultorio_sesion;
            }
            
            $sql .= " GROUP BY co.id ORDER BY co.nombre ASC";
            
            $pdo = ConexionBD::getInstancia()->prepare($sql);
            $pdo->execute($params);
            
            return $pdo->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error en VerConsultoriosParaAdmin: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerDatosParaDirectorioPublico() {
        try {
            $sql = "SELECT c.id AS id_sede, c.nombre AS nombre_sede, c.direccion, c.telefono, c.email,
                    GROUP_CONCAT(DISTINCT CONCAT(hc.dia_semana, '|', hc.hora_apertura, '|', hc.hora_cierre) ORDER BY hc.dia_semana SEPARATOR ';') AS horarios_sede,
                    GROUP_CONCAT(DISTINCT CONCAT(d.id, ':', d.nombre, ' ', d.apellido, ':', hd.dia_semana, '|', hd.hora_inicio, '|', hd.hora_fin) ORDER BY d.apellido SEPARATOR ';') AS doctores_con_horarios
                    FROM consultorios AS c
                    LEFT JOIN horarios_consultorios AS hc ON c.id = hc.id_consultorio
                    LEFT JOIN doctores AS d ON c.id = d.id_consultorio
                    LEFT JOIN horarios_doctores AS hd ON d.id = hd.id_doctor
                    GROUP BY c.id ORDER BY c.nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerDatosParaDirectorioPublico: " . $e->getMessage());
            return false; 
        }
    }

    public static function ObtenerInformacionCompletaConsultorios() {
        try {
            $sql = "SELECT d.id AS id_doctor, CONCAT(d.nombre, ' ', d.apellido) AS nombre_doctor, d.foto AS foto_doctor,
                    c.id AS id_consultorio, c.nombre AS nombre_consultorio, c.direccion AS direccion_consultorio, c.telefono AS telefono_consultorio, c.email AS email_consultorio,
                    (SELECT CONCAT_WS('|', estado, motivo) FROM estados_consultorios WHERE id_consultorio = c.id AND fecha = CURDATE()) AS estado_motivo_manual_hoy,
                    (SELECT GROUP_CONCAT(CONCAT(hd.dia_semana, ';', hd.hora_inicio, ';', hd.hora_fin) SEPARATOR '|') FROM horarios_doctores hd WHERE hd.id_doctor = d.id) AS horarios_doctor,
                    (SELECT GROUP_CONCAT(t.nombre SEPARATOR ', ') FROM doctor_tratamiento dt JOIN tratamientos t ON dt.id_tratamiento = t.id WHERE dt.id_doctor = d.id) AS tratamientos_doctor
                    FROM doctores d LEFT JOIN consultorios c ON d.id_consultorio = c.id
                    WHERE d.id_consultorio IS NOT NULL ORDER BY c.nombre ASC, d.apellido ASC, d.nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerInformacionCompletaConsultorios: " . $e->getMessage());
            return false;
        }
    }

    public static function CrearConsultorioM($tablaBD, $datos) {
        try {
            $sql = "INSERT INTO $tablaBD (nombre, direccion, telefono, email) VALUES (:nombre, :direccion, :telefono, :email)";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":nombre" => $datos["nombre"],
                ":direccion" => $datos["direccion"],
                ":telefono" => $datos["telefono"],
                ":email" => $datos["email"]
            ]);
        } catch (PDOException $e) {
            error_log("Error al crear consultorio: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarConsultorioM($tablaBD, $datos) {
        try {
            $sql_parts = [];
            $params = ['id' => $datos['id']];

            if (isset($datos['nombre'])) { $sql_parts[] = "nombre = :nombre"; $params['nombre'] = $datos['nombre']; }
            if (isset($datos['direccion'])) { $sql_parts[] = "direccion = :direccion"; $params['direccion'] = $datos['direccion']; }
            if (isset($datos['telefono'])) { $sql_parts[] = "telefono = :telefono"; $params['telefono'] = $datos['telefono']; }
            if (isset($datos['email'])) { $sql_parts[] = "email = :email"; $params['email'] = $datos['email']; }

            if (empty($sql_parts)) return true; 

            $sql = "UPDATE $tablaBD SET " . implode(', ', $sql_parts) . " WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error al actualizar consultorio: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarHorariosM($id_consultorio, $horarios) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();
            
            $stmt_delete = $conexion->prepare("DELETE FROM horarios_consultorios WHERE id_consultorio = :id");
            $stmt_delete->execute([":id" => $id_consultorio]);
            
            $stmt_insert = $conexion->prepare("INSERT INTO horarios_consultorios (id_consultorio, dia_semana, hora_apertura, hora_cierre) VALUES (:id, :dia, :apertura, :cierre)");
            
            foreach ($horarios as $dia => $h) {
                if (isset($h['activo']) && !empty($h['apertura']) && !empty($h['cierre'])) {
                    $stmt_insert->execute([
                        ":id" => $id_consultorio,
                        ":dia" => $dia,
                        ":apertura" => $h['apertura'],
                        ":cierre" => $h['cierre']
                    ]);
                }
            }
            $conexion->commit();
            return true;
        } catch (Exception $e) {
            $conexion->rollBack();
            error_log("Error en transacción de horarios: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarEstadoManualM($id_consultorio, $estado, $motivo, $id_usuario) {
        try {
            $conexion = ConexionBD::getInstancia();
            $hoy = date('Y-m-d');
            
            if (empty($estado)) {
                $stmt = $conexion->prepare("DELETE FROM estados_consultorios WHERE id_consultorio = :id AND fecha = :fecha");
                return $stmt->execute([':id' => $id_consultorio, ':fecha' => $hoy]);
            }
            
            $sql = "INSERT INTO estados_consultorios (id_consultorio, fecha, estado, motivo, id_usuario)
                    VALUES (:id, :fecha, :estado, :motivo, :user)
                    ON DUPLICATE KEY UPDATE estado = VALUES(estado), motivo = VALUES(motivo), id_usuario = VALUES(id_usuario)";
            $stmt = $conexion->prepare($sql);
            return $stmt->execute([
                ':id' => $id_consultorio,
                ':fecha' => $hoy,
                ':estado' => $estado,
                ':motivo' => $motivo,
                ':user' => $id_usuario
            ]);
        } catch (PDOException $e) {
            error_log("Error al actualizar estado manual: " . $e->getMessage());
            return false;
        }
    }

    public static function BorrarConsultorioM($tablaBD, $id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM $tablaBD WHERE id = :id");
            return $stmt->execute([":id" => $id]);
        } catch (PDOException $e) {
            error_log("Error al borrar consultorio: " . $e->getMessage());
            return false;
        }
    }
}