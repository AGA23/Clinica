<?php

require_once "ConexionBD.php";

class PacientesM {

    // =========================================================================
    // GESTIÓN (SECRETARÍA/ADMIN)
    // =========================================================================

    public static function ListarPacientesM() {
        try {
            $sql = "SELECT p.*, os.nombre AS nombre_obra_social 
                    FROM pacientes p
                    LEFT JOIN obras_sociales os ON p.id_obra_social = os.id
                    ORDER BY p.apellido ASC, p.nombre ASC";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ListarPacientesM: " . $e->getMessage());
            return [];
        }
    }

    public static function CrearPacienteM($datos) {
        try {
            $sql = "INSERT INTO pacientes (nombre, apellido, tipo_documento, numero_documento, usuario, clave, rol, correo, id_obra_social, plan, numero_afiliado) 
                    VALUES (:nombre, :apellido, :tipo_documento, :numero_documento, :usuario, :clave, :rol, :correo, :id_obra_social, :plan, :numero_afiliado)";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":nombre" => $datos["nombre"],
                ":apellido" => $datos["apellido"],
                ":tipo_documento" => $datos["tipo_documento"],
                ":numero_documento" => $datos["numero_documento"],
                ":usuario" => $datos["usuario"],
                ":clave" => $datos["clave"],
                ":rol" => $datos["rol"],
                ":correo" => $datos["correo"],
                ":id_obra_social" => $datos["id_obra_social"],
                ":plan" => $datos["plan"],
                ":numero_afiliado" => $datos["numero_afiliado"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en CrearPacienteM: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarPacienteM($datos) {
        try {
            // Construcción dinámica para evitar sobreescribir la clave si viene null
            $sql = "UPDATE pacientes SET 
                        nombre = :nombre, 
                        apellido = :apellido, 
                        tipo_documento = :tipo_documento, 
                        numero_documento = :numero_documento, 
                        usuario = :usuario, 
                        correo = :correo,
                        id_obra_social = :id_obra_social,
                        plan = :plan,
                        numero_afiliado = :numero_afiliado";

            $params = [
                ":id" => $datos["id"],
                ":nombre" => $datos["nombre"],
                ":apellido" => $datos["apellido"],
                ":tipo_documento" => $datos["tipo_documento"],
                ":numero_documento" => $datos["numero_documento"],
                ":usuario" => $datos["usuario"],
                ":correo" => $datos["correo"],
                ":id_obra_social" => $datos["id_obra_social"],
                ":plan" => $datos["plan"],
                ":numero_afiliado" => $datos["numero_afiliado"]
            ];

            if (isset($datos["clave"]) && $datos["clave"] !== null) {
                $sql .= ", clave = :clave";
                $params[":clave"] = $datos["clave"];
            }

            $sql .= " WHERE id = :id";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error en ActualizarPacienteM: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerNombrePacienteM($id) {
        try {
            $sql = "SELECT nombre, apellido FROM pacientes WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id' => $id]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($resultado) {
                return $resultado['nombre'] . ' ' . $resultado['apellido'];
            }
            return "Paciente no encontrado";
        } catch (PDOException $e) {
            error_log("Error en ObtenerNombrePacienteM: " . $e->getMessage());
            return "Error al obtener nombre";
        }
    }
    
    public static function BorrarPacienteM($id) {
    $pdo = ConexionBD::getInstancia();
    try {
        $pdo->beginTransaction();

        // 1. Borrar antecedentes médicos asociados
        $stmt1 = $pdo->prepare("DELETE FROM paciente_condicion WHERE id_paciente = :id");
        $stmt1->execute([':id' => $id]);

        // 2. Borrar sugerencias de cambios asociadas
        $stmt2 = $pdo->prepare("DELETE FROM sugerencias_cambios_paciente WHERE id_paciente = :id");
        $stmt2->execute([':id' => $id]);

        // 3. Finalmente borrar al paciente
        $stmt3 = $pdo->prepare("DELETE FROM pacientes WHERE id = :id");
        $stmt3->execute([':id' => $id]);

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        $pdo->rollBack();
        // Si el error sigue siendo 23000, es porque REALMENTE tiene una cita agendada
        if ($e->getCode() == '23000') { 
            error_log("Fallo total: El paciente tiene una Cita real vinculada.");
            return false; 
        }
        return false;
    }
}

    // =========================================================================
    // PERFIL DEL PACIENTE
    // =========================================================================

    public static function ActualizarPerfilPacienteM($datosC) {
        try {
            $sql = "UPDATE pacientes SET 
                    nombre = :nombre, apellido = :apellido, usuario = :usuario, clave = :clave, 
                    foto = :foto, correo = :correo, telefono = :telefono, direccion = :direccion
                    WHERE id = :id";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":id" => $datosC["id"],
                ":nombre" => $datosC["nombre"],
                ":apellido" => $datosC["apellido"],
                ":usuario" => $datosC["usuario"],
                ":clave" => $datosC["clave"],
                ":foto" => $datosC["foto"],
                ":correo" => $datosC["correo"],
                ":telefono" => $datosC["telefono"],
                ":direccion" => $datosC["direccion"]
            ]);
        } catch (PDOException $e) {
            error_log("Error en ActualizarPerfilPacienteM: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    // MÉTODOS DE APOYO Y AJAX
    // =========================================================================

    public static function ObtenerPacienteM($id) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM pacientes WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function VerificarUsuarioM($usuario) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT usuario FROM pacientes WHERE usuario = :usuario LIMIT 1");
            $stmt->execute([':usuario' => $usuario]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function ListarPacientesSimpleM() {
        try {
            $sql = "SELECT id, nombre, apellido FROM pacientes ORDER BY apellido ASC, nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function GuardarSugerenciaM($id_paciente, $campo, $sugerencia) {
        try {
            $sql = "INSERT INTO sugerencias_cambios_paciente (id_paciente, campo, sugerencia_texto, fecha_sugerencia) 
                    VALUES (:id_paciente, :campo, :sugerencia, NOW())";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ':id_paciente' => $id_paciente,
                ':campo' => $campo,
                ':sugerencia' => $sugerencia
            ]);
        } catch (PDOException $e) {
            error_log("Error en GuardarSugerenciaM: " . $e->getMessage());
            return false;
        }
    }

    public static function ActualizarCondicionesClinicasM($id_paciente, $nuevas_condiciones, $tipo) {
        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();
            
            // 1. Limpiar condiciones previas no verificadas por un doctor
            $sql_delete = "DELETE pc FROM paciente_condicion pc
                           JOIN condiciones_clinicas cc ON pc.id_condicion = cc.id
                           WHERE pc.id_paciente = :id_paciente 
                             AND cc.tipo = :tipo 
                             AND pc.fecha_verificacion IS NULL";
            $stmt_delete = $pdo->prepare($sql_delete);
            $stmt_delete->execute([':id_paciente' => $id_paciente, ':tipo' => $tipo]);

            // 2. Preparar inserciones
            $stmt_find = $pdo->prepare("SELECT id FROM condiciones_clinicas WHERE nombre = :nombre AND tipo = :tipo");
            $stmt_create = $pdo->prepare("INSERT INTO condiciones_clinicas (nombre, tipo) VALUES (:nombre, :tipo)");
            $stmt_link = $pdo->prepare("INSERT IGNORE INTO paciente_condicion (id_paciente, id_condicion) VALUES (:id_paciente, :id_condicion)");

            foreach ($nuevas_condiciones as $nombre_condicion) {
                $nombre_condicion = trim($nombre_condicion);
                if (empty($nombre_condicion)) continue;

                $stmt_find->execute([':nombre' => $nombre_condicion, ':tipo' => $tipo]);
                $id_condicion = $stmt_find->fetchColumn();

                if (!$id_condicion) {
                    $stmt_create->execute([':nombre' => $nombre_condicion, ':tipo' => $tipo]);
                    $id_condicion = $pdo->lastInsertId();
                }

                $stmt_link->execute([':id_paciente' => $id_paciente, ':id_condicion' => $id_condicion]);
            }
            
            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Error en ActualizarCondicionesClinicasM: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerAfiliacionesPacienteM($id_paciente) {
        try {
            $sql = "SELECT p.id, p.id_obra_social, p.plan, p.numero_afiliado, os.nombre as nombre_os 
                    FROM pacientes p
                    INNER JOIN obras_sociales os ON p.id_obra_social = os.id
                    WHERE p.id = :id_paciente AND p.id_obra_social > 0";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_paciente' => $id_paciente]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en ObtenerAfiliacionesPacienteM: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerCondicionesClinicasM($id_paciente, $tipo) {
        try {
            $sql = "SELECT cc.id, cc.nombre, pc.fecha_verificacion 
                    FROM paciente_condicion pc
                    JOIN condiciones_clinicas cc ON pc.id_condicion = cc.id
                    WHERE pc.id_paciente = :id_paciente AND cc.tipo = :tipo
                    ORDER BY cc.nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_paciente' => $id_paciente, ':tipo' => $tipo]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerCondicionesClinicasM: " . $e->getMessage());
            return [];
        }
    }
}