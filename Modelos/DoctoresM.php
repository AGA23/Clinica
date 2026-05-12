<?php

require_once "ConexionBD.php";

class DoctoresM {

    const TABLA = 'doctores';

    // =========================================================================
    // LECTURA
    // =========================================================================

    public static function ListarDoctoresM($id_consultorio_filtro = null) {
        try {
            $sql = "SELECT d.*, co.nombre as nombre_consultorio 
                    FROM " . self::TABLA . " d 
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
            throw new Exception("Error al obtener la lista de doctores.");
        }
    }

    public static function ObtenerDoctorM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM " . self::TABLA . " WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerDoctorM: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerPerfilDoctorM($id_doctor) {
        try {
           
            $sql = "SELECT d.id, d.apellido, d.nombre, d.foto, d.usuario, d.clave, d.email, 
                           d.matricula_nacional, d.matricula_provincial, d.firma_digital, 
                           co.nombre AS nombre_consultorio 
                    FROM " . self::TABLA . " d 
                    LEFT JOIN consultorios co ON d.id_consultorio = co.id 
                    WHERE d.id = :id_doctor LIMIT 1";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_doctor' => $id_doctor]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerPerfilDoctorM: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerNombrePorIdM($id_doctor) {
        if (empty($id_doctor) || !is_numeric($id_doctor)) return 'Doctor no especificado';
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT CONCAT(nombre, ' ', apellido) FROM " . self::TABLA . " WHERE id = :id");
            $stmt->execute([':id' => $id_doctor]);
            return $stmt->fetchColumn() ?: 'Doctor Desconocido';
        } catch (PDOException $e) {
            return 'Doctor Desconocido';
        }
    }

    public static function ListarDoctoresPorConsultorioM($id_consultorio) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT id, nombre, apellido FROM " . self::TABLA . " WHERE id_consultorio = :id ORDER BY apellido ASC");
            $stmt->execute([':id' => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // =========================================================================
    // HORARIOS Y SEDES
    // =========================================================================

    public static function ObtenerConsultorioDeDoctor($id_doctor) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT id_consultorio FROM " . self::TABLA . " WHERE id = :id");
            $stmt->execute([':id' => $id_doctor]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Obtiene todos los horarios del doctor incluyendo el nombre de la sede.
     * Crucial para la grilla multisede del perfil.
     */
   public static function ObtenerHorariosCompletosDoctorM($id_doctor) {
    try {
        // Traemos el nombre del consultorio vinculado a CADA horario
        $sql = "SELECT h.dia_semana, h.hora_inicio, h.hora_fin, h.id_consultorio,
                       COALESCE(c.nombre, 'Sede no especificada') AS nombre_consultorio
                FROM horarios_doctores h
                LEFT JOIN consultorios c ON h.id_consultorio = c.id
                WHERE h.id_doctor = :id_doctor
                ORDER BY h.id_consultorio ASC, h.dia_semana ASC, h.hora_inicio ASC";
        
        $stmt = ConexionBD::getInstancia()->prepare($sql);
        $stmt->bindParam(":id_doctor", $id_doctor, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en ObtenerHorariosCompletosDoctorM: " . $e->getMessage());
        return [];
    }
}

    public static function ObtenerHorariosDoctorM($idDoctor) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM horarios_doctores WHERE id_doctor = :id ORDER BY dia_semana, hora_inicio");
            $stmt->execute([':id' => $idDoctor]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function ObtenerHorarioDoctorPorDiaM($id_doctor, $dia_semana) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT hora_inicio, hora_fin FROM horarios_doctores WHERE id_doctor = :id AND dia_semana = :dia");
            $stmt->execute([':id' => $id_doctor, ':dia' => $dia_semana]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    // =========================================================================
    // ESCRITURA
    // =========================================================================

    public static function CrearDoctorM($datos) {
        try {
            $sql = "INSERT INTO " . self::TABLA . " (nombre, apellido, email, sexo, usuario, clave, id_consultorio, rol, matricula_nacional, matricula_provincial) 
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
                ":rol"                  => "Doctor",
                ":matricula_nacional"   => $datos["matricula_nacional"],
                ":matricula_provincial" => $datos["matricula_provincial"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en CrearDoctorM: " . $e->getMessage());
            throw new Exception("No se pudo registrar el doctor. Verifique si el usuario o las matrículas ya existen.");
        }
    }

    public static function ActualizarDoctorM($datos) {
        try {
            $sql = "UPDATE " . self::TABLA . " SET 
                        nombre = :nombre, apellido = :apellido, email = :email, sexo = :sexo, 
                        usuario = :usuario, id_consultorio = :id_consultorio,
                        matricula_nacional = :matricula_nacional, matricula_provincial = :matricula_provincial";
            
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

            if (!empty($datos["clave"])) {
                $sql .= ", clave = :clave";
                $params[':clave'] = $datos['clave'];
            }
            
            $sql .= " WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error en ActualizarDoctorM: " . $e->getMessage());
            throw new Exception("Error al actualizar los datos del doctor.");
        }
    }

    public static function ActualizarPerfilM($datos) {
        try {
            $sql = "UPDATE " . self::TABLA . " SET 
                        nombre = :nombre, apellido = :apellido, email = :email, 
                        clave = :clave, foto = :foto, firma_digital = :firma_digital 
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
            throw new Exception("Error al actualizar los datos de tu perfil.");
        }
    }

    public static function BorrarDoctorM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM " . self::TABLA . " WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error al borrar doctor: " . $e->getMessage());
            throw new Exception("No se pudo eliminar el doctor. Verifique si tiene citas u horarios asociados.");
        }
    }
 
public static function ObtenerTratamientosAsignadosM($id_doctor) {
    try {
        // Obtenemos solo la columna id_tratamiento para facilitar la comparación en el JS
        $stmt = ConexionBD::getInstancia()->prepare("SELECT id_tratamiento FROM doctor_tratamiento WHERE id_doctor = :id");
        $stmt->execute([':id' => $id_doctor]);
        
        // Retornamos un array simple de IDs: [1, 5, 12...]
        return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    } catch (PDOException $e) {
        error_log("Error en ObtenerTratamientosAsignadosM: " . $e->getMessage());
        return [];
    }
}

    public static function GuardarHorariosDoctorM($idDoctor, $horarios) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();
            $stmt_delete = $conexion->prepare("DELETE FROM horarios_doctores WHERE id_doctor = :id");
            $stmt_delete->execute([':id' => $idDoctor]);
            
            if (is_array($horarios)) {
                $stmt_insert = $conexion->prepare("INSERT INTO horarios_doctores (id_doctor, dia_semana, hora_inicio, hora_fin, id_consultorio) VALUES (:id, :dia, :inicio, :fin, :con)");
                foreach ($horarios as $h) {
                    if (!empty($h['hora_inicio']) && !empty($h['hora_fin'])) {
                        $stmt_insert->execute([
                            ':id'     => $idDoctor, 
                            ':dia'    => $h['dia_semana'], 
                            ':inicio' => $h['hora_inicio'], 
                            ':fin'    => $h['hora_fin'],
                            ':con'    => $h['id_consultorio']
                        ]);
                    }
                }
            }
            $conexion->commit();
            return true;
        } catch (Exception $e) {
            if ($conexion->inTransaction()) $conexion->rollBack();
            error_log("Error en GuardarHorariosDoctorM: " . $e->getMessage());
            throw new Exception("Error al guardar la grilla de horarios.");
        }
    }

    // =========================================================================
    // RELACIONES (TRATAMIENTOS)
    // =========================================================================

    public static function ObtenerTratamientosPorDoctorM($id_doctor) {
        try {
            $sql = "SELECT t.id, t.nombre FROM tratamientos t 
                    INNER JOIN doctor_tratamiento dt ON t.id = dt.id_tratamiento 
                    WHERE dt.id_doctor = :id ORDER BY t.nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id' => $id_doctor]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            if ($conexion->inTransaction()) $conexion->rollBack();
            error_log("Error en GuardarTratamientosAsignadosM: " . $e->getMessage());
            throw new Exception("Error al actualizar los tratamientos asignados.");
        }
    }
}