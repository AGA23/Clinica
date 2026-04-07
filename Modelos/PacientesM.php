<?php

require_once "ConexionBD.php";

class PacientesM {

    // =========================================================================
    // GESTIÓN ADMINISTRATIVA (SECRETARÍA/ADMIN)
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
            $sql = "UPDATE pacientes SET 
                        nombre = :nombre, apellido = :apellido, tipo_documento = :tipo_documento, 
                        numero_documento = :numero_documento, usuario = :usuario, correo = :correo,
                        telefono = :telefono, direccion = :direccion, foto = :foto,
                        id_obra_social = :id_obra_social, plan = :plan, numero_afiliado = :numero_afiliado";

            $params = [
                ":id" => $datos["id"], ":nombre" => $datos["nombre"], ":apellido" => $datos["apellido"],
                ":tipo_documento" => $datos["tipo_documento"], ":numero_documento" => $datos["numero_documento"],
                ":usuario" => $datos["usuario"], ":correo" => $datos["correo"], ":telefono" => $datos["telefono"],
                ":direccion" => $datos["direccion"], ":foto" => $datos["foto"],
                ":id_obra_social" => $datos["id_obra_social"], ":plan" => $datos["plan"],
                ":numero_afiliado" => $datos["numero_afiliado"]
            ];

            if (!empty($datos["clave"])) {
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
            return $resultado ? $resultado['nombre'] . ' ' . $resultado['apellido'] : "Paciente no encontrado";
        } catch (PDOException $e) { return "Error"; }
    }
    
    public static function BorrarPacienteM($id) {
        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM paciente_condicion WHERE id_paciente = :id")->execute([':id' => $id]);
            $pdo->prepare("DELETE FROM sugerencias_cambios_paciente WHERE id_paciente = :id")->execute([':id' => $id]);
            $pdo->prepare("DELETE FROM pacientes WHERE id = :id")->execute([':id' => $id]);
            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            return false;
        }
    }

    // =========================================================================
    // LÓGICA CLÍNICA Y VALIDACIÓN (ALERGIAS/AFECCIONES)
    // =========================================================================

   public static function ObtenerCondicionesClinicasM($id_paciente, $tipo) {

    try {

        $sql = "SELECT 
                    pc.id_condicion,
                    pc.id_paciente,
                    pc.fecha_verificacion,
                    pc.verificado_por,
                    cc.nombre
                FROM paciente_condicion pc
                INNER JOIN condiciones_clinicas cc 
                    ON pc.id_condicion = cc.id
                WHERE pc.id_paciente = :id_paciente
                AND cc.tipo = :tipo
                ORDER BY cc.nombre ASC";

        $stmt = ConexionBD::getInstancia()->prepare($sql);

        $stmt->execute([
            ':id_paciente' => $id_paciente,
            ':tipo' => $tipo
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {

        error_log("Error ObtenerCondicionesClinicasM: ".$e->getMessage());
        return [];

    }

}
   public static function ValidarCondicionClinicaM($id_relacion, $id_doctor) {

    try {

        $sql = "UPDATE paciente_condicion 
                SET 
                    verificado_por = :doctor,
                    fecha_verificacion = NOW()
                WHERE id_condicion = :id";

        $stmt = ConexionBD::getInstancia()->prepare($sql);

        return $stmt->execute([
            ':doctor' => $id_doctor,
            ':id' => $id_relacion
        ]);

    } catch (PDOException $e) {

        error_log("Error ValidarCondicionClinicaM: " . $e->getMessage());
        return false;

    }

}

    public static function EliminarCondicionRelacionM($id_relacion) {

    try {

        $sql = "DELETE FROM paciente_condicion WHERE id_condicion = :id";

        $stmt = ConexionBD::getInstancia()->prepare($sql);

        return $stmt->execute([
            ':id' => $id_relacion
        ]);

    } catch (PDOException $e) {

        error_log("Error EliminarCondicionRelacionM: " . $e->getMessage());
        return false;

    }

}

    public static function ActualizarCondicionesClinicasM($id_paciente, $nuevas_condiciones, $tipo) {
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
                $nombre = trim($nombre); if (empty($nombre)) continue;
                $stmt_find->execute([':n' => $nombre, ':t' => $tipo]);
                $id_c = $stmt_find->fetchColumn();
                if (!$id_c) { $stmt_create->execute([':n' => $nombre, ':t' => $tipo]); $id_c = $pdo->lastInsertId(); }
                $stmt_link->execute([':id_p' => $id_paciente, ':id_c' => $id_c]);
            }
            $pdo->commit(); return true;
        } catch (Exception $e) { $pdo->rollBack(); return false; }
    }

    // =========================================================================
    // PERFIL DEL PACIENTE Y APOYO
    // =========================================================================

    public static function ActualizarPerfilPacienteM($datosC) {
        try {
            $sql = "UPDATE pacientes SET nombre = :nombre, apellido = :apellido, usuario = :usuario, clave = :clave, 
                    foto = :foto, correo = :correo, telefono = :telefono, direccion = :direccion WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":id" => $datosC["id"], ":nombre" => $datosC["nombre"], ":apellido" => $datosC["apellido"],
                ":usuario" => $datosC["usuario"], ":clave" => $datosC["clave"], ":foto" => $datosC["foto"],
                ":correo" => $datosC["correo"], ":telefono" => $datosC["telefono"], ":direccion" => $datosC["direccion"]
            ]);
        } catch (PDOException $e) { return false; }
    }

    public static function ObtenerPacienteM($id) {
        try {
            $sql = "SELECT p.*, os.nombre AS nombre_obra_social 
                    FROM pacientes p LEFT JOIN obras_sociales os ON p.id_obra_social = os.id
                    WHERE p.id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { return false; }
    }

   public static function ListarPacientesPorDoctorM($id_doctor) {
        try {
            $sql = "SELECT DISTINCT 
                        p.id, p.nombre, p.apellido, p.numero_documento, p.foto, 
                        os.nombre AS cobertura 
                    FROM pacientes p 
                    INNER JOIN citas c ON p.id = c.id_paciente
                    LEFT JOIN obras_sociales os ON p.id_obra_social = os.id
                    WHERE c.id_doctor = :id_doctor 
                    ORDER BY p.apellido ASC, p.nombre ASC";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([":id_doctor" => $id_doctor]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { 
            error_log("Error en ListarPacientesPorDoctorM: " . $e->getMessage());
            return []; 
        }
    }

    public static function VerificarUsuarioM($usuario) {
        $stmt = ConexionBD::getInstancia()->prepare("SELECT usuario FROM pacientes WHERE usuario = :usuario LIMIT 1");
        $stmt->execute([':usuario' => $usuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function ListarPacientesSimpleM() {
        $sql = "SELECT id, nombre, apellido, tipo_documento, numero_documento FROM pacientes ORDER BY apellido ASC, nombre ASC";
        $stmt = ConexionBD::getInstancia()->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function GuardarSugerenciaM($id_p, $campo, $sug) {
        $sql = "INSERT INTO sugerencias_cambios_paciente (id_paciente, campo, sugerencia_texto, fecha_sugerencia) VALUES (:id_p, :c, :s, NOW())";
        return ConexionBD::getInstancia()->prepare($sql)->execute([':id_p' => $id_p, ':c' => $campo, ':s' => $sug]);
    }

   public static function ObtenerAfiliacionesPacienteM($id_p) {
        try {
            // El JS espera: af.id (id de la obra social), af.nombre, af.plan, af.numero_afiliado
            $sql = "SELECT 
                        p.id_obra_social AS id, 
                        os.nombre AS nombre, 
                        p.plan, 
                        p.numero_afiliado 
                    FROM pacientes p 
                    INNER JOIN obras_sociales os ON p.id_obra_social = os.id
                    WHERE p.id = :id_p AND p.id_obra_social > 0";
                    
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_p' => $id_p]);
            $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $resultado ?: []; // Retornar array vacío si no hay resultados en vez de false
        } catch (PDOException $e) {
            error_log("Error en ObtenerAfiliacionesPacienteM: " . $e->getMessage());
            return [];
        }
    }
}