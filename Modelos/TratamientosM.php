<?php

require_once "ConexionBD.php";

class TratamientosM {

    // --- MÉTODOS PARA LA GESTIÓN (CRUD) DE LA LISTA MAESTRA ---

    public static function ListarTratamientosM($id_consultorio_secretario = null) {
        try {
            $sql = "SELECT * FROM tratamientos";
            $params = [];

            if ($id_consultorio_secretario !== null) {
                $sql = "SELECT t.* FROM tratamientos t
                        INNER JOIN consultorio_tratamiento ct ON t.id = ct.id_tratamiento
                        WHERE ct.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio_secretario;
            }
            
            $sql .= " ORDER BY nombre ASC";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ListarTratamientosM: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerTratamientoM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM tratamientos WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientoM: " . $e->getMessage());
            return false;
        }
    }

    public static function CrearTratamientoM($nombre, $id_consultorio_secretario = null) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();

            $stmt_insert = $conexion->prepare("INSERT INTO tratamientos (nombre) VALUES (:nombre)");
            $stmt_insert->execute([':nombre' => $nombre]);
            
            $id_nuevo_tratamiento = $conexion->lastInsertId();

            if ($id_consultorio_secretario !== null) {
                $stmt_assign = $conexion->prepare(
                    "INSERT INTO consultorio_tratamiento (id_consultorio, id_tratamiento) 
                     VALUES (:id_consultorio, :id_tratamiento)"
                );
                $stmt_assign->execute([
                    ':id_consultorio' => $id_consultorio_secretario,
                    ':id_tratamiento' => $id_nuevo_tratamiento
                ]);
            }
            
            $conexion->commit();
            return true;
        } catch (PDOException $e) {
            $conexion->rollBack();
            if ($e->getCode() == '1062') {
                error_log("Intento de crear tratamiento duplicado: " . $nombre);
            } else {
                error_log("Error en CrearTratamientoM: " . $e->getMessage());
            }
            return false;
        }
    }

    public static function VerificarPertenenciaTratamientoM($id_tratamiento, $rol, $id_consultorio = null) {
        if ($rol === 'Administrador') {
            return true; 
        }
        
        if ($rol === 'Secretario' && $id_consultorio !== null) {
            try {
                $stmt = ConexionBD::getInstancia()->prepare(
                    "SELECT COUNT(*) FROM consultorio_tratamiento 
                     WHERE id_consultorio = :id_consultorio AND id_tratamiento = :id_tratamiento"
                );
                $stmt->execute([
                    ':id_consultorio' => $id_consultorio,
                    ':id_tratamiento' => $id_tratamiento
                ]);
                return $stmt->fetchColumn() > 0;
            } catch (PDOException $e) {
                error_log("Error en VerificarPertenenciaTratamientoM: " . $e->getMessage());
                return false;
            }
        }
        return false;
    }

    public static function ActualizarTratamientoM($id, $nombre) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("UPDATE tratamientos SET nombre = :nombre WHERE id = :id");
            return $stmt->execute([':nombre' => $nombre, ':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error en ActualizarTratamientoM: " . $e->getMessage());
            return false;
        }
    }

    public static function BorrarTratamientoM($id) {
        try { 
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM tratamientos WHERE id = :id");
            return $stmt->execute([':id' => $id]); 
        } catch (PDOException $e) { 
            // Falla si el tratamiento está asignado a un doctor o en una cita por llaves foráneas
            error_log("Fallo al borrar tratamiento (posible llave foránea): " . $e->getMessage());
            return false; 
        }
    }

    public static function ObtenerTratamientosPorConsultorioM($id_consultorio) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT t.* FROM tratamientos t
                 INNER JOIN consultorio_tratamiento ct ON t.id = ct.id_tratamiento
                 WHERE ct.id_consultorio = :id_consultorio
                 ORDER BY t.nombre ASC"
            );
            $stmt->execute([':id_consultorio' => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientosPorConsultorioM: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerNombreTratamientoM($id_tratamiento) {
        if (empty($id_tratamiento)) return 'Consulta General';
        
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT nombre FROM tratamientos WHERE id = :id");
            $stmt->execute([':id' => $id_tratamiento]);
            return $stmt->fetchColumn() ?: 'Consulta General';
        } catch (PDOException $e) {
            error_log("Error en ObtenerNombreTratamientoM: " . $e->getMessage());
            return 'Consulta General';
        }
    }

    public static function ObtenerTratamientosAsignadosAConsultorioM($id_consultorio) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT id_tratamiento FROM consultorio_tratamiento WHERE id_consultorio = :id");
            $stmt->execute([':id' => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientosAsignadosAConsultorioM: " . $e->getMessage());
            return [];
        }
    }

    public static function GuardarAsignacionConsultorioM($id_consultorio, $ids_tratamientos) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();
            
            $stmt_delete = $conexion->prepare("DELETE FROM consultorio_tratamiento WHERE id_consultorio = :id");
            $stmt_delete->execute([':id' => $id_consultorio]);
            
            if (!empty($ids_tratamientos)) {
                $stmt_insert = $conexion->prepare("INSERT INTO consultorio_tratamiento (id_consultorio, id_tratamiento) VALUES (:id_consultorio, :id_tratamiento)");
                foreach ($ids_tratamientos as $id_trat) {
                    $stmt_insert->execute([':id_consultorio' => $id_consultorio, ':id_tratamiento' => $id_trat]);
                }
            }
            
            $conexion->commit();
            return true;
        } catch (Exception $e) {
            $conexion->rollBack();
            error_log("Error en transacción de asignación de tratamientos: " . $e->getMessage());
            return false;
        }
    }

   static public function ListarTratamientosPorDoctorM($id_doctor) {
    try {
        // Relacionamos tratamientos con la tabla doctor_tratamiento que me pasaste
        $sql = "SELECT t.id, t.nombre 
                FROM tratamientos t
                INNER JOIN doctor_tratamiento dt ON t.id = dt.id_tratamiento
                WHERE dt.id_doctor = :id_doctor 
                ORDER BY t.nombre ASC";
                
        $stmt = ConexionBD::getInstancia()->prepare($sql);
        $stmt->bindParam(":id_doctor", $id_doctor, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}
}