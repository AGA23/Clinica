<?php

require_once "ConexionBD.php";

class DoctoresM {

    const TABLA = 'doctores';

    // =========================================================================
    // 1. LECTURA Y PERFILES
    // =========================================================================

    public static function ListarDoctoresM($id_consultorio_filtro = null) {
        try {
            $pdo = ConexionBD::getInstancia();
            $sql = "SELECT d.id, d.nombre, d.apellido, d.matricula_nacional, d.matricula_provincial, 
                           u.usuario, u.email, u.estado,
                           GROUP_CONCAT(c.nombre SEPARATOR ' - ') AS nombre_consultorio
                    FROM " . self::TABLA . " d
                    JOIN usuarios u ON d.id_usuario = u.id
                    LEFT JOIN doctor_consultorio dc ON d.id = dc.id_doctor AND dc.estado = 'Activo'
                    LEFT JOIN consultorios c ON dc.id_consultorio = c.id
                    WHERE d.eliminado_en IS NULL";
            
            $params = [];
            
            if ($id_consultorio_filtro !== null) {
                $sql .= " AND d.id IN (SELECT id_doctor FROM doctor_consultorio WHERE id_consultorio = :id_consultorio AND estado = 'Activo')";
                $params[':id_consultorio'] = $id_consultorio_filtro;
            }
            
            $sql .= " GROUP BY d.id ORDER BY d.apellido, d.nombre";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ListarDoctoresM: " . $e->getMessage());
            throw new Exception("Error al obtener la lista de doctores.");
        }
    }

    public static function ObtenerDoctorM($id) {
        return self::ObtenerPerfilDoctorM($id);
    }

    public static function ObtenerPerfilDoctorM($id_doctor) {
        try {
            $sql = "SELECT d.id, d.id_usuario, d.apellido, d.nombre, d.foto, d.matricula_nacional, 
                           d.matricula_provincial, d.firma_digital, d.sexo,
                           u.usuario, u.email, u.estado 
                    FROM " . self::TABLA . " d 
                    JOIN usuarios u ON d.id_usuario = u.id
                    WHERE d.id = :id_doctor AND d.eliminado_en IS NULL LIMIT 1";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_doctor' => $id_doctor]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerPerfilDoctorM: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerPerfilDoctorPorUsuarioIdM(int $id_usuario) {
        try {
            $sql = "SELECT d.*, u.usuario, u.email, u.estado 
                    FROM " . self::TABLA . " d 
                    JOIN usuarios u ON d.id_usuario = u.id
                    WHERE d.id_usuario = :id_usuario AND d.eliminado_en IS NULL LIMIT 1";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerPerfilDoctorPorUsuarioIdM: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerNombrePorIdM($id_doctor) {
        if (empty($id_doctor) || !is_numeric($id_doctor)) return 'Doctor no especificado';
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT CONCAT(nombre, ' ', apellido) FROM " . self::TABLA . " WHERE id = :id AND eliminado_en IS NULL");
            $stmt->execute([':id' => $id_doctor]);
            return $stmt->fetchColumn() ?: 'Doctor Desconocido';
        } catch (PDOException $e) {
            return 'Doctor Desconocido';
        }
    }

    public static function ListarDoctoresPorConsultorioM($id_consultorio) {
        try {
            $sql = "SELECT d.id, d.nombre, d.apellido 
                    FROM " . self::TABLA . " d 
                    JOIN doctor_consultorio dc ON d.id = dc.id_doctor
                    WHERE dc.id_consultorio = :id AND dc.estado = 'Activo' AND d.eliminado_en IS NULL 
                    ORDER BY d.apellido ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id' => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // =========================================================================
    // 2. HORARIOS Y SEDES (CONSULTORIOS MÚLTIPLES)
    // =========================================================================

    public static function ObtenerConsultoriosPorDoctorM($id_doctor) {
        try {
            $sql = "SELECT c.id AS id_consultorio, c.nombre AS nombre_consultorio 
                    FROM consultorios c
                    JOIN doctor_consultorio dc ON c.id = dc.id_consultorio
                    WHERE dc.id_doctor = :id_doctor AND dc.estado = 'Activo'";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_doctor' => $id_doctor]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerConsultoriosPorDoctorM: " . $e->getMessage());
            return [];
        }
    }

    private static function GuardarConsultoriosAsignadosM(int $id_doctor, array $ids_consultorios) {
        $pdo = ConexionBD::getInstancia();
        try {

            
            // 1. Validar que el doctor exista
            $stmtDoc = $pdo->prepare("SELECT id FROM doctores WHERE id = :id_doctor AND eliminado_en IS NULL");
            $stmtDoc->execute([':id_doctor' => $id_doctor]);
            if (!$stmtDoc->fetchColumn()) {
                throw new Exception("El doctor no existe o fue eliminado.");
            }

            // 2. Limpiar IDs inválidos
            $ids_nuevos = [];
            foreach ($ids_consultorios as $id_con) {
                $id_con = (int)$id_con;
                if ($id_con > 0) {
                    $ids_nuevos[] = $id_con;
                }
            }

            // 3. Obtener las sedes actuales del doctor
            $stmtActuales = $pdo->prepare("SELECT id_consultorio FROM doctor_consultorio WHERE id_doctor = :id_doctor");
            $stmtActuales->execute([':id_doctor' => $id_doctor]);
            $ids_actuales = $stmtActuales->fetchAll(PDO::FETCH_COLUMN, 0);

            // 4. Calcular diferencias
            $a_insertar = array_diff($ids_nuevos, $ids_actuales);
            $a_eliminar = array_diff($ids_actuales, $ids_nuevos);

            // 5. Borrar solo las sedes que se quitaron
            if (!empty($a_eliminar)) {
                $stmt_del = $pdo->prepare("DELETE FROM doctor_consultorio WHERE id_doctor = :id_doctor AND id_consultorio = :id_con");
                foreach ($a_eliminar as $id_con) {
                    try {
                        $stmt_del->execute([':id_doctor' => $id_doctor, ':id_con' => $id_con]);
                    } catch (PDOException $e) {
                        if ($e->getCode() == '23000') {
                            // Error 1451: La sede tiene citas asignadas
                            throw new Exception("No se puede quitar la sede (ID $id_con) porque tiene citas agendadas para este doctor. Cancele las citas primero.");
                        }
                        throw $e;
                    }
                }
            }

            // 6. Insertar solo las sedes nuevas
            if (!empty($a_insertar)) {
                $stmt_ins = $pdo->prepare("INSERT INTO doctor_consultorio (id_doctor, id_consultorio, estado) VALUES (:id_doctor, :id_con, 'Activo')");
                foreach ($a_insertar as $id_con) {
                    $stmt_ins->execute([':id_doctor' => $id_doctor, ':id_con' => $id_con]);
                }
            }


            return true;
            
        } catch (Exception $e) {

            error_log("Error en GuardarConsultoriosAsignadosM: " . $e->getMessage());
            throw $e;
        }
    }

    public static function ObtenerHorariosCompletosDoctorM($id_doctor) {
        try {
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

   public static function GuardarHorariosDoctorM($idDoctor, $idConsultorio, $horarios) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();
            
            $stmt_delete = $conexion->prepare("DELETE FROM horarios_doctores WHERE id_doctor = :id AND id_consultorio = :id_con");
            $stmt_delete->execute([':id' => $idDoctor, ':id_con' => $idConsultorio]);
            
            if (is_array($horarios)) {
                $stmt_insert = $conexion->prepare("INSERT INTO horarios_doctores (id_doctor, dia_semana, hora_inicio, hora_fin, id_consultorio) VALUES (:id, :dia, :inicio, :fin, :con)");
                foreach ($horarios as $h) {
                    if (!empty($h['hora_inicio']) && !empty($h['hora_fin'])) {
                        $stmt_insert->execute([
                            ':id'     => $idDoctor, 
                            ':dia'    => $h['dia_semana'], 
                            ':inicio' => $h['hora_inicio'], 
                            ':fin'    => $h['hora_fin'],
                            ':con'    => $idConsultorio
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
    // 3. ESCRITURA (TRANSACCIONAL Y CON SOFT-DELETE)
    // =========================================================================

    public static function CrearDoctorM(array $datos_usuario, array $datos_perfil, array $sedes) {
        $pdo = ConexionBD::getInstancia();
        $pdo->beginTransaction();
        try {
            $sql_user = "INSERT INTO usuarios (usuario, clave, email, rol) VALUES (:usuario, :clave, :email, 'Doctor')";
            $stmt_user = $pdo->prepare($sql_user);
            $stmt_user->execute($datos_usuario);
            $id_usuario = $pdo->lastInsertId();

            $datos_perfil['id_usuario'] = $id_usuario;
            $sql_doctor = "INSERT INTO " . self::TABLA . " (id_usuario, nombre, apellido, sexo, matricula_nacional, matricula_provincial) 
                           VALUES (:id_usuario, :nombre, :apellido, :sexo, :matricula_nacional, :matricula_provincial)";
            $stmt_doctor = $pdo->prepare($sql_doctor);
            $stmt_doctor->execute($datos_perfil);
            $id_doctor = $pdo->lastInsertId();

            self::GuardarConsultoriosAsignadosM((int)$id_doctor, $sedes);
            $pdo->commit();
            return $id_doctor;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Error en CrearDoctorM: " . $e->getMessage());
            if ($e->getCode() == '23000') throw new Exception("No se pudo registrar. El usuario o las matrículas ya existen.");
            throw new Exception("Error interno al registrar el doctor.");
        }
    }

    public static function ActualizarDoctorM(int $id_doctor, array $datos_usuario, array $datos_perfil, array $sedes) {
        $pdo = ConexionBD::getInstancia();
        $pdo->beginTransaction();
        try {
            $id_usuario = $pdo->query("SELECT id_usuario FROM " . self::TABLA . " WHERE id = $id_doctor")->fetchColumn();
            if (!$id_usuario) throw new Exception("Doctor no encontrado.");

            $sql_doctor = "UPDATE " . self::TABLA . " SET nombre = :nombre, apellido = :apellido, sexo = :sexo, 
                           matricula_nacional = :matricula_nacional, matricula_provincial = :matricula_provincial 
                           WHERE id = :id_doctor";
            $datos_perfil['id_doctor'] = $id_doctor;
            $stmt_doctor = $pdo->prepare($sql_doctor);
            $stmt_doctor->execute($datos_perfil);

            $sql_user_parts = ["usuario = :usuario", "email = :email"];
            $params_user = [":usuario" => $datos_usuario["usuario"], ":email" => $datos_usuario["email"], ":id_usuario" => $id_usuario];
            if ($datos_usuario["clave"] !== null) {
                $sql_user_parts[] = "clave = :clave";
                $params_user[":clave"] = $datos_usuario["clave"];
            }
            $sql_user = "UPDATE usuarios SET " . implode(', ', $sql_user_parts) . " WHERE id = :id_usuario";
            $stmt_user = $pdo->prepare($sql_user);
            $stmt_user->execute($params_user);

            self::GuardarConsultoriosAsignadosM((int)$id_doctor, $sedes);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Error en ActualizarDoctorM: " . $e->getMessage());
            if ($e->getCode() == '23000') throw new Exception("No se pudo actualizar. El usuario o las matrículas ya están en uso.");
            throw new Exception("Error al actualizar los datos del doctor.");
        }
    }

    public static function ActualizarPerfilPropioM(int $id_doctor, array $datos_usuario, array $datos_perfil) {
        $pdo = ConexionBD::getInstancia();
        $pdo->beginTransaction();
        try {
            $id_usuario = $pdo->query("SELECT id_usuario FROM " . self::TABLA . " WHERE id = $id_doctor")->fetchColumn();
            if (!$id_usuario) throw new Exception("Doctor no encontrado.");

            $sql_doctor = "UPDATE " . self::TABLA . " SET nombre = :nombre, apellido = :apellido, 
                           foto = :foto, firma_digital = :firma_digital WHERE id = :id_doctor";
            $datos_perfil['id_doctor'] = $id_doctor;
            $pdo->prepare($sql_doctor)->execute($datos_perfil);

            $sql_user_parts = ["email = :email"];
            $params_user = [":email" => $datos_usuario["email"], ":id_usuario" => $id_usuario];
            if ($datos_usuario["clave"] !== null) {
                $sql_user_parts[] = "clave = :clave";
                $params_user[":clave"] = $datos_usuario["clave"];
            }
            $sql_user = "UPDATE usuarios SET " . implode(', ', $sql_user_parts) . " WHERE id = :id_usuario";
            $pdo->prepare($sql_user)->execute($params_user);

            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Error en ActualizarPerfilPropioM: " . $e->getMessage());
            throw new Exception("Error al actualizar los datos de tu perfil.");
        }
    }

    public static function BorrarDoctorM($id_doctor, $id_usuario_que_borra) {
        $pdo = ConexionBD::getInstancia();
        $pdo->beginTransaction();
        try {
            $id_usuario_a_borrar = $pdo->query("SELECT id_usuario FROM " . self::TABLA . " WHERE id = $id_doctor")->fetchColumn();
            if (!$id_usuario_a_borrar) throw new Exception("Doctor no encontrado.");

            $now = date('Y-m-d H:i:s');
            $params = [':now' => $now, ':eliminado_por' => $id_usuario_que_borra];

            $pdo->prepare("UPDATE " . self::TABLA . " SET eliminado_en = :now, eliminado_por = :eliminado_por WHERE id = $id_doctor")->execute($params);
            $pdo->prepare("UPDATE usuarios SET eliminado_en = :now, eliminado_por = :eliminado_por, estado = 'Inactivo' WHERE id = $id_usuario_a_borrar")->execute($params);

            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Error en BorrarDoctorM: " . $e->getMessage());
            throw new Exception("No se pudo eliminar el doctor. Verifique dependencias.");
        }
    }

    // =========================================================================
    // 4. RELACIONES (TRATAMIENTOS)
    // =========================================================================

    public static function ObtenerTratamientosAsignadosM($id_doctor) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT dt.id_tratamiento FROM doctor_tratamiento dt JOIN tratamientos t ON t.id=dt.id_tratamiento WHERE dt.id_doctor = :id AND t.activo=1");
            $stmt->execute([':id' => $id_doctor]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientosAsignadosM: " . $e->getMessage());
            // FIX CRÍTICO: Lanzar excepción para evitar que el JS asuma "0 tratamientos" y borre los datos.
            throw new Exception("Error al leer los tratamientos asignados del doctor.");
        }
    }

    public static function ObtenerTratamientosPorDoctorM($id_doctor) {
        try {
            $sql = "SELECT t.id, t.nombre FROM tratamientos t 
                    INNER JOIN doctor_tratamiento dt ON t.id = dt.id_tratamiento 
                    WHERE dt.id_doctor = :id AND t.activo = 1 ORDER BY t.nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id' => $id_doctor]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function GuardarTratamientosAsignadosM($id_doctor, $ids_tratamientos, array $esperados) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();
            $doctor = $conexion->prepare("SELECT id FROM doctores WHERE id = ? AND eliminado_en IS NULL FOR UPDATE");
            $doctor->execute([$id_doctor]);
            if (!$doctor->fetchColumn()) throw new DomainException('El profesional no existe.');
            $ids = array_values(array_unique(array_map('intval', $ids_tratamientos)));
            $actual = $conexion->prepare("SELECT dt.id_tratamiento, t.activo FROM doctor_tratamiento dt
                JOIN tratamientos t ON t.id=dt.id_tratamiento WHERE dt.id_doctor=? FOR UPDATE");
            $actual->execute([$id_doctor]);
            $previos = $actual->fetchAll(PDO::FETCH_KEY_PAIR);
            $activosPrevios = array_map('intval',array_keys(array_filter($previos,static fn($activo)=>(int)$activo===1)));
            sort($activosPrevios); sort($esperados);
            if ($activosPrevios !== $esperados) throw new DomainException('La asignación cambió. Volvé a abrir el formulario.');
            $validar = $conexion->prepare("SELECT id FROM tratamientos WHERE id=? AND activo=1 FOR UPDATE");
            foreach ($ids as $id) {
                $validar->execute([$id]);
                if (!$validar->fetchColumn()) throw new DomainException('Un tratamiento no existe o está inactivo.');
            }
            $borrar = $conexion->prepare("DELETE FROM doctor_tratamiento WHERE id_doctor=? AND id_tratamiento=?");
            foreach ($previos as $id => $activo) {
                // Conservar asignaciones inactivas que el formulario no muestra.
                if ((int)$activo === 1 && !in_array((int)$id, $ids, true)) $borrar->execute([$id_doctor,$id]);
            }
            $insertar = $conexion->prepare("INSERT INTO doctor_tratamiento(id_doctor,id_tratamiento) VALUES(?,?)");
            foreach ($ids as $id) {
                if (!array_key_exists($id, $previos)) $insertar->execute([$id_doctor,$id]);
            }
            (new \Clinica\Db($conexion))->auditar('Asignación de tratamientos','doctor',(int)$id_doctor);
            $conexion->commit();
            return true;
        } catch (Exception $e) {
            if ($conexion->inTransaction()) $conexion->rollBack();
            error_log("Error en GuardarTratamientosAsignadosM: " . $e->getMessage());
            if ($e instanceof DomainException) throw $e;
            throw new Exception("Error al actualizar los tratamientos asignados.");
        }
    }
}