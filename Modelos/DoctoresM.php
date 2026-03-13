<?php

require_once "ConexionBD.php";

class DoctoresM {

    public static function ListarDoctoresM($id_consultorio_filtro = null) {
        try {
            $sql = "SELECT d.*, co.nombre as nombre_consultorio 
                    FROM doctores d 
                    LEFT JOIN consultorios co ON d.id_consultorio = co.id";
            $params = [];
            
            if ($id_consultorio_filtro !== null) {
                $sql .= " WHERE d.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio_filtro;
            }
            $sql .= " ORDER BY d.apellido, d.nombre";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ListarDoctoresM: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerDoctorM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM doctores WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function ObtenerPerfilDoctorM($id_doctor) {
        try {
            $sql = "SELECT d.id, d.apellido, d.nombre, d.foto, d.usuario, d.clave, d.email, 
                           d.matricula_nacional, d.matricula_provincial, d.firma_digital, 
                           co.nombre AS nombre_consultorio 
                    FROM doctores d 
                    LEFT JOIN consultorios co ON d.id_consultorio = co.id 
                    WHERE d.id = :id_doctor LIMIT 1";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_doctor' => $id_doctor]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function ObtenerNombrePorIdM($id_doctor) {
        if (empty($id_doctor) || !is_numeric($id_doctor)) {
            return 'Doctor no especificado';
        }
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT CONCAT(nombre, ' ', apellido) as nombre_completo FROM doctores WHERE id = :id");
            $stmt->execute([':id' => $id_doctor]);
            return $stmt->fetchColumn() ?: 'Doctor Desconocido';
        } catch (PDOException $e) {
            return 'Doctor Desconocido';
        }
    }

    public static function ListarDoctoresPorConsultorioM($id_consultorio) {
        try {
            $sql = "SELECT id, nombre, apellido FROM doctores WHERE id_consultorio = :id_consultorio ORDER BY apellido ASC, nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_consultorio' => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function ObtenerConsultorioDeDoctor($id_doctor) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT id_consultorio FROM doctores WHERE id = :id_doctor");
            $stmt->execute([':id_doctor' => $id_doctor]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function CrearDoctorM($datos) {
        try {
            $sql = "INSERT INTO doctores (nombre, apellido, email, sexo, usuario, clave, id_consultorio, rol, matricula_nacional, matricula_provincial) 
                    VALUES (:nombre, :apellido, :email, :sexo, :usuario, :clave, :id_consultorio, :rol, :matricula_nacional, :matricula_provincial)";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":nombre"               => $datos["nombre"],
                ":apellido"             => $datos["apellido"],
                ":email"                => $datos["email"],
                ":sexo"                 => $datos["sexo"],
                ":usuario"              => $datos["usuario"],
                ":clave"                => $datos["clave"],
                ":id_consultorio"       => $datos["id_consultorio"],
                ":rol"                  => $datos["rol"],
                ":matricula_nacional"   => $datos["matricula_nacional"],
                ":matricula_provincial" => $datos["matricula_provincial"]
            ]);
            
        } catch (PDOException $e) {
            error_log("Error en CrearDoctorM: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarDoctorM($datos) {
        try {
            $sql = "UPDATE doctores SET 
                        nombre = :nombre, 
                        apellido = :apellido, 
                        email = :email, 
                        sexo = :sexo, 
                        usuario = :usuario, 
                        id_consultorio = :id_consultorio,
                        matricula_nacional = :matricula_nacional,
                        matricula_provincial = :matricula_provincial
                    ";
                    
            $params = [
                ":id"                   => $datos["id"], 
                ":nombre"               => $datos["nombre"], 
                ":apellido"             => $datos["apellido"], 
                ":email"                => $datos["email"], 
                ":sexo"                 => $datos["sexo"], 
                ":usuario"              => $datos["usuario"], 
                ":id_consultorio"       => $datos["id_consultorio"],
                ":matricula_nacional"   => $datos["matricula_nacional"],
                ":matricula_provincial" => $datos["matricula_provincial"]
            ];

            if ($datos["clave"] !== null) {
                $sql .= ", clave = :clave";
                $params[':clave'] = $datos['clave'];
            }
            
            $sql .= " WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute($params);

        } catch (PDOException $e) {
            error_log("Error en ActualizarDoctorM: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarPerfilM($datos) {
        try {
            $sql = "UPDATE doctores SET 
                        nombre = :nombre, 
                        apellido = :apellido, 
                        email = :email, 
                        clave = :clave, 
                        foto = :foto,
                        firma_digital = :firma_digital 
                    WHERE id = :id";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":id"            => $datos["id"],
                ":nombre"        => $datos["nombre"],
                ":apellido"      => $datos["apellido"],
                ":email"         => $datos["email"],
                ":clave"         => $datos["clave"],
                ":foto"          => $datos["foto"],
                ":firma_digital" => $datos["firma_digital"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en ActualizarPerfilM: " . $e->getMessage());
            return false;
        }
    }

    public static function BorrarDoctorM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM doctores WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error al borrar doctor: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerHorariosDoctorM($idDoctor) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM horarios_doctores WHERE id_doctor = :id_doctor ORDER BY dia_semana, hora_inicio");
            $stmt->execute([':id_doctor' => $idDoctor]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

   public static function GuardarHorariosDoctorM($idDoctor, $horarios) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();
            $stmt_delete = $conexion->prepare("DELETE FROM horarios_doctores WHERE id_doctor = :id");
            $stmt_delete->execute([':id' => $idDoctor]);
            
            $stmt_insert = $conexion->prepare("INSERT INTO horarios_doctores (id_doctor, dia_semana, hora_inicio, hora_fin) VALUES (:id, :dia, :inicio, :fin)");
            
            // Aseguramos que $horarios sea un array válido antes de iterar
            if (is_array($horarios)) {
                foreach ($horarios as $h) {
                    if (!empty($h['hora_inicio']) && !empty($h['hora_fin'])) {
                        $stmt_insert->execute([
                            ':id' => $idDoctor, 
                            ':dia' => $h['dia_semana'], 
                            ':inicio' => $h['hora_inicio'], 
                            ':fin' => $h['hora_fin']
                        ]);
                    }
                }
            }
            $conexion->commit();
            return true;
        } catch (Throwable $e) { // Usamos Throwable para atrapar cualquier error crítico de PHP 8+ o PDO
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            error_log("Error BD Horarios: " . $e->getMessage());
            return $e->getMessage(); // Devolvemos el string exacto de la base de datos
        }
    }

    public static function ObtenerTratamientosPorDoctorM($id_doctor) {
        try {
            $sql = "SELECT t.id, t.nombre FROM tratamientos t INNER JOIN doctor_tratamiento dt ON t.id = dt.id_tratamiento WHERE dt.id_doctor = :id_doctor ORDER BY t.nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_doctor' => $id_doctor]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function ObtenerTratamientosAsignadosM($id_doctor) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT id_tratamiento FROM doctor_tratamiento WHERE id_doctor = :id");
            $stmt->execute([':id' => $id_doctor]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        } catch (PDOException $e) {
            return [];
        }
    }
    
    public static function GuardarTratamientosAsignadosM($id_doctor, $ids_tratamientos) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();
            
            $stmt_delete = $conexion->prepare("DELETE FROM doctor_tratamiento WHERE id_doctor = :id");
            $stmt_delete->execute([':id' => $id_doctor]);
            
            if (!empty($ids_tratamientos)) {
                $stmt_insert = $conexion->prepare("INSERT INTO doctor_tratamiento (id_doctor, id_tratamiento) VALUES (:id_doctor, :id_tratamiento)");
                foreach ($ids_tratamientos as $id_trat) {
                    $stmt_insert->execute([':id_doctor' => $id_doctor, ':id_tratamiento' => $id_trat]);
                }
            }
            
            $conexion->commit();
            return true;
        } catch (Exception $e) {
            $conexion->rollBack();
            error_log("Error en transacción de tratamientos de doctor: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerHorarioDoctorPorDiaM($id_doctor, $dia_semana) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT hora_inicio, hora_fin FROM horarios_doctores WHERE id_doctor = :id_doctor AND dia_semana = :dia_semana");
            $stmt->execute([
                ':id_doctor' => $id_doctor, 
                ':dia_semana' => $dia_semana
            ]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerHorarioDoctorPorDiaM: " . $e->getMessage());
            return false;
        }
    }
}