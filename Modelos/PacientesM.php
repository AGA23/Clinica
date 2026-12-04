<?php
declare(strict_types=1);

require_once "ConexionBD.php";

// =====================================================================
//  EXCEPCIONES DE DOMINIO
// =====================================================================

class PacienteException extends RuntimeException {}
final class PacienteNoEncontradoException extends PacienteException {}
final class PacienteDuplicadoException   extends PacienteException {}
final class PacienteDatosInvalidosException extends PacienteException {}
final class PacientePersistenciaException   extends PacienteException {}


class PacientesM {

    // =========================================================================
    // GESTIÓN ADMINISTRATIVA (SECRETARÍA/ADMIN)
    // =========================================================================

    public static function ListarPacientesM(): array {
        try {
            $sql = "SELECT p.*, u.usuario, u.email as correo, os.nombre AS nombre_obra_social 
                    FROM pacientes p
                    JOIN usuarios u ON p.id_usuario = u.id
                    LEFT JOIN paciente_cobertura pc ON p.id = pc.id_paciente AND pc.activa = 1
                    LEFT JOIN obras_sociales os ON pc.id_obra_social = os.id
                    WHERE p.eliminado_en IS NULL
                    ORDER BY p.apellido ASC, p.nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error en ListarPacientesM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al listar pacientes.', 0, $e);
        }
    }

    public static function CrearPacienteM(array $datos): int {
        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();

            // 1. Insertar en tabla usuarios
            $sql_user = "INSERT INTO usuarios (usuario, clave, email, rol, estado) VALUES (:usuario, :clave, :correo, 'Paciente', 'Activo')";
            $stmt_user = $pdo->prepare($sql_user);
            $stmt_user->execute([
                ":usuario" => $datos["usuario"],
                ":clave"   => $datos["clave"],
                ":correo"  => $datos["correo"]
            ]);
            $id_usuario = (int) $pdo->lastInsertId();

            // 2. Insertar en tabla pacientes
            $sql_pac = "INSERT INTO pacientes (id_usuario, nombre, apellido, tipo_documento, numero_documento) 
                        VALUES (:id_usuario, :nombre, :apellido, :tipo_documento, :numero_documento)";
            $stmt_pac = $pdo->prepare($sql_pac);
            $stmt_pac->execute([
                ":id_usuario"       => $id_usuario,
                ":nombre"           => $datos["nombre"],
                ":apellido"         => $datos["apellido"],
                ":tipo_documento"   => $datos["tipo_documento"],
                ":numero_documento" => $datos["numero_documento"]
            ]);
            $id_paciente = (int) $pdo->lastInsertId();

            // 3. Insertar cobertura si existe
            if (!empty($datos["id_obra_social"])) {
                $sql_cob = "INSERT INTO paciente_cobertura (id_paciente, id_obra_social, id_plan, numero_afiliado, activa) 
                            VALUES (:id_paciente, :id_os, :id_plan, :num_afiliado, 1)";
                $stmt_cob = $pdo->prepare($sql_cob);
                $stmt_cob->execute([
                    ":id_paciente"  => $id_paciente,
                    ":id_os"        => $datos["id_obra_social"],
                    ":id_plan"      => !empty($datos["plan"]) ? $datos["plan"] : null,
                    ":num_afiliado" => $datos["numero_afiliado"]
                ]);
            }

            $pdo->commit();
            return $id_paciente;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Error en CrearPacienteM: " . $e->getMessage());
            if ((string)$e->getCode() === '23000') {
                throw new PacienteDuplicadoException('El DNI, Email o nombre de usuario ya existen.', 0, $e);
            }
            throw new PacientePersistenciaException('Error al crear el paciente.', 0, $e);
        }
    }

    public static function ActualizarPacienteM(array $datos): void {
        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id_usuario FROM pacientes WHERE id = :id AND eliminado_en IS NULL LIMIT 1");
            $stmt->execute([':id' => $datos['id']]);
            $id_usuario = $stmt->fetchColumn();
            if (!$id_usuario) throw new PacienteNoEncontradoException("Paciente no encontrado.");

            // 1. Actualizar pacientes
            $sql_pac = "UPDATE pacientes SET 
                        nombre = :nombre, apellido = :apellido, tipo_documento = :tipo_documento, 
                        numero_documento = :numero_documento, telefono = :telefono, 
                        direccion = :direccion, foto = :foto
                        WHERE id = :id";
            $stmt_pac = $pdo->prepare($sql_pac);
            $stmt_pac->execute([
                ":id" => $datos["id"], ":nombre" => $datos["nombre"], ":apellido" => $datos["apellido"],
                ":tipo_documento" => $datos["tipo_documento"], ":numero_documento" => $datos["numero_documento"],
                ":telefono" => $datos["telefono"], ":direccion" => $datos["direccion"], ":foto" => $datos["foto"]
            ]);

            // 2. Actualizar usuarios
            $sql_user_parts = ["usuario = :usuario", "email = :correo"];
            $params_user = [":usuario" => $datos["usuario"], ":correo" => $datos["correo"], ":id_user" => $id_usuario];
            if (!empty($datos["clave"])) {
                $sql_user_parts[] = "clave = :clave";
                $params_user[":clave"] = $datos["clave"];
            }
            $sql_user = "UPDATE usuarios SET " . implode(', ', $sql_user_parts) . " WHERE id = :id_user AND eliminado_en IS NULL";
            $pdo->prepare($sql_user)->execute($params_user);

            // 3. Actualizar cobertura
            $pdo->prepare("UPDATE paciente_cobertura SET activa = 0 WHERE id_paciente = :id")->execute([':id' => $datos["id"]]);
            
            if (!empty($datos["id_obra_social"])) {
                $sql_cob = "INSERT INTO paciente_cobertura (id_paciente, id_obra_social, id_plan, numero_afiliado, activa) 
                            VALUES (:id_p, :id_os, :id_plan, :num_afi, 1)";
                $pdo->prepare($sql_cob)->execute([
                    ":id_p" => $datos["id"], ":id_os" => $datos["id_obra_social"],
                    ":id_plan" => !empty($datos["plan"]) ? $datos["plan"] : null, ":num_afi" => $datos["numero_afiliado"]
                ]);
            }

            $pdo->commit();
        } catch (PacienteException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Error en ActualizarPacienteM: " . $e->getMessage());
            if ((string)$e->getCode() === '23000') {
                throw new PacienteDuplicadoException('El DNI, Email o nombre de usuario ya están en uso.', 0, $e);
            }
            throw new PacientePersistenciaException('Error al actualizar el paciente.', 0, $e);
        }
    }

    public static function BorrarPacienteM(int $id): void {
        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("SELECT id_usuario FROM pacientes WHERE id = :id AND eliminado_en IS NULL LIMIT 1");
            $stmt->execute([':id' => $id]);
            $id_usuario_a_borrar = $stmt->fetchColumn();
            
            if (!$id_usuario_a_borrar) throw new PacienteNoEncontradoException("Paciente no encontrado.");
            
            $now = date('Y-m-d H:i:s');
            $id_sesion = $_SESSION['id'] ?? null;

            // Soft delete paciente
            $pdo->prepare("UPDATE pacientes SET eliminado_en = :now, eliminado_por = :admin WHERE id = :id")
                ->execute([':now' => $now, ':admin' => $id_sesion, ':id' => $id]);

            // Soft delete usuario
            $pdo->prepare("UPDATE usuarios SET eliminado_en = :now, eliminado_por = :admin, estado = 'Inactivo' WHERE id = :id_user")
                ->execute([':now' => $now, ':admin' => $id_sesion, ':id_user' => $id_usuario_a_borrar]);
            
            // Inactivar coberturas
            $pdo->prepare("UPDATE paciente_cobertura SET activa = 0 WHERE id_paciente = :id")->execute([':id' => $id]);

            $pdo->commit();
        } catch (PacienteException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Error en BorrarPacienteM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al eliminar el paciente.', 0, $e);
        }
    }

    // =========================================================================
    // LÓGICA CLÍNICA Y VALIDACIÓN
    // =========================================================================

    public static function ObtenerCondicionesClinicasM(int $id_paciente, string $tipo): array {
        try {
            $sql = "SELECT pc.id_condicion, pc.id_paciente, pc.fecha_verificacion, pc.verificado_por, cc.nombre
                    FROM paciente_condicion pc
                    INNER JOIN condiciones_clinicas cc ON pc.id_condicion = cc.id
                    WHERE pc.id_paciente = :id_paciente AND cc.tipo = :tipo
                    ORDER BY cc.nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_paciente' => $id_paciente, ':tipo' => $tipo]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error ObtenerCondicionesClinicasM: ".$e->getMessage());
            throw new PacientePersistenciaException('Error al obtener condiciones clínicas.', 0, $e);
        }
    }

    public static function ValidarCondicionClinicaM(int $id_condicion, int $id_doctor, ?int $id_paciente = null): void {
        try {
            $sql = "UPDATE paciente_condicion SET verificado_por = :doctor, fecha_verificacion = NOW() WHERE id_condicion = :id";
            $params = [':doctor' => $id_doctor, ':id' => $id_condicion];
            
            if ($id_paciente) {
                $sql .= " AND id_paciente = :id_paciente";
                $params[':id_paciente'] = $id_paciente;
            }

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error ValidarCondicionClinicaM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al validar la condición clínica.', 0, $e);
        }
    }

    public static function EliminarCondicionRelacionM(int $id_condicion, ?int $id_paciente = null): void {
        try {
            $sql = "DELETE FROM paciente_condicion WHERE id_condicion = :id";
            $params = [':id' => $id_condicion];
            
            if ($id_paciente) {
                $sql .= " AND id_paciente = :id_paciente";
                $params[':id_paciente'] = $id_paciente;
            }

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error EliminarCondicionRelacionM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al eliminar la condición clínica.', 0, $e);
        }
    }

    public static function ActualizarCondicionesClinicasM(int $id_paciente, array $nuevas_condiciones, string $tipo): void {
        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();
            $sql_delete = "DELETE pc FROM paciente_condicion pc JOIN condiciones_clinicas cc ON pc.id_condicion = cc.id 
                           WHERE pc.id_paciente = :id_p AND cc.tipo = :t AND pc.fecha_verificacion IS NULL";
            $pdo->prepare($sql_delete)->execute([':id_p' => $id_paciente, ':t' => $tipo]);
            
            $stmt_find = $pdo->prepare("SELECT id FROM condiciones_clinicas WHERE nombre = :n AND tipo = :t");
            $stmt_create = $pdo->prepare("INSERT INTO condiciones_clinicas (nombre, tipo) VALUES (:n, :t)");
            $stmt_link = $pdo->prepare("INSERT IGNORE INTO paciente_condicion (id_paciente, id_condicion) VALUES (:id_p, :id_c)");

            foreach ($nuevas_condiciones as $nombre) {
                $nombre = trim($nombre); 
                if (empty($nombre)) continue;
                $stmt_find->execute([':n' => $nombre, ':t' => $tipo]);
                $id_c = $stmt_find->fetchColumn();
                if (!$id_c) { 
                    $stmt_create->execute([':n' => $nombre, ':t' => $tipo]); 
                    $id_c = $pdo->lastInsertId(); 
                }
                $stmt_link->execute([':id_p' => $id_paciente, ':id_c' => $id_c]);
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Error en ActualizarCondicionesClinicasM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al actualizar condiciones clínicas.', 0, $e);
        }
    }

    // =========================================================================
    // PERFIL Y APOYO
    // =========================================================================

    public static function ActualizarPerfilPacienteM(array $datosC): void {
        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT id_usuario FROM pacientes WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $datosC['id']]);
            $id_usuario = $stmt->fetchColumn();
            if (!$id_usuario) throw new PacienteNoEncontradoException("Paciente no encontrado.");
            
            $sql_pac = "UPDATE pacientes SET nombre = :nombre, apellido = :apellido, foto = :foto, 
                        telefono = :telefono, direccion = :direccion WHERE id = :id";
            $pdo->prepare($sql_pac)->execute([
                ":id" => $datosC["id"], ":nombre" => $datosC["nombre"], ":apellido" => $datosC["apellido"],
                ":foto" => $datosC["foto"], ":telefono" => $datosC["telefono"], ":direccion" => $datosC["direccion"]
            ]);

            $sql_user_parts = ["usuario = :usuario", "email = :correo"];
            $params_user = [":usuario" => $datosC["usuario"], ":correo" => $datosC["correo"], ":id_user" => $id_usuario];
            if (!empty($datosC["clave"])) {
                $sql_user_parts[] = "clave = :clave";
                $params_user[":clave"] = $datosC["clave"];
            }
            $sql_user = "UPDATE usuarios SET " . implode(', ', $sql_user_parts) . " WHERE id = :id_user";
            $pdo->prepare($sql_user)->execute($params_user);

            $pdo->commit();
        } catch (PacienteException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Error en ActualizarPerfilPacienteM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al actualizar el perfil.', 0, $e);
        }
    }

    public static function ObtenerPacienteM(int $id): array {
        try {
            $sql = "SELECT p.*, u.usuario, u.email as correo, u.estado, 
                           pc.id_obra_social, pc.id_plan as plan, pc.numero_afiliado,
                           os.nombre AS nombre_obra_social 
                    FROM pacientes p 
                    JOIN usuarios u ON p.id_usuario = u.id
                    LEFT JOIN paciente_cobertura pc ON p.id = pc.id_paciente AND pc.activa = 1
                    LEFT JOIN obras_sociales os ON pc.id_obra_social = os.id
                    WHERE p.id = :id AND p.eliminado_en IS NULL LIMIT 1";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row === false) throw new PacienteNoEncontradoException("Paciente no encontrado.");
            return $row;
        } catch (PDOException $e) {
            error_log("Error ObtenerPacienteM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al obtener el paciente.', 0, $e);
        }
    }

    public static function ListarPacientesPorDoctorM(int $id_doctor): array {
        try {
            $sql = "SELECT DISTINCT 
                        p.id, p.nombre, p.apellido, p.numero_documento, p.foto, 
                        os.nombre AS cobertura 
                    FROM pacientes p 
                    INNER JOIN citas c ON p.id = c.id_paciente
                    LEFT JOIN paciente_cobertura pc ON p.id = pc.id_paciente AND pc.activa = 1
                    LEFT JOIN obras_sociales os ON pc.id_obra_social = os.id
                    WHERE c.id_doctor = :id_doctor AND p.eliminado_en IS NULL AND c.eliminado_en IS NULL
                    ORDER BY p.apellido ASC, p.nombre ASC";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([":id_doctor" => $id_doctor]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) { 
            error_log("Error en ListarPacientesPorDoctorM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al listar pacientes del doctor.', 0, $e);
        }
    }

    public static function VerificarUsuarioM(string $usuario): bool {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT 1 FROM usuarios WHERE usuario_activo = :usuario LIMIT 1");
            $stmt->execute([':usuario' => $usuario]);
            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            error_log("Error VerificarUsuarioM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al verificar usuario.', 0, $e);
        }
    }

    public static function ListarPacientesSimpleM(): array {
        try {
            $sql = "SELECT id, nombre, apellido, tipo_documento, numero_documento 
                    FROM pacientes 
                    WHERE eliminado_en IS NULL 
                    ORDER BY apellido ASC, nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error ListarPacientesSimpleM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al listar pacientes.', 0, $e);
        }
    }

    public static function GuardarSugerenciaM(int $id_p, string $campo, string $sug): void {
        try {
            $sql = "INSERT INTO sugerencias_cambios_paciente (id_paciente, campo, sugerencia_texto, fecha_sugerencia) VALUES (:id_p, :c, :s, NOW())";
            ConexionBD::getInstancia()->prepare($sql)->execute([':id_p' => $id_p, ':c' => $campo, ':s' => $sug]);
        } catch (PDOException $e) {
            error_log("Error GuardarSugerenciaM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al guardar la sugerencia.', 0, $e);
        }
    }

    public static function ObtenerAfiliacionesPacienteM(int $id_p): array {
        try {
            $sql = "SELECT 
                        pc.id_obra_social AS id, 
                        os.nombre AS nombre, 
                        pc.id_plan as plan, 
                        pc.numero_afiliado 
                    FROM paciente_cobertura pc 
                    INNER JOIN obras_sociales os ON pc.id_obra_social = os.id
                    WHERE pc.id_paciente = :id_p AND pc.id_obra_social > 0 AND pc.activa = 1";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_p' => $id_p]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error en ObtenerAfiliacionesPacienteM: " . $e->getMessage());
            throw new PacientePersistenciaException('Error al obtener afiliaciones.', 0, $e);
        }
    }
}