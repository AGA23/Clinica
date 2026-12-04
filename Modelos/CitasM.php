<?php

require_once "ConexionBD.php";

class CitasM {
    private $pdo;
    
    // ARQUITECTURA: El modelo conoce su propia tabla principal
    const TABLA = 'citas';

    public function __construct() {
        $this->pdo = ConexionBD::getInstancia();
    }

    // =========================================================================
    // HELPERS PRIVADOS
    // =========================================================================

    /**
     * Convierte "" / "0" / false a null para columnas nullable de BD.
     */
    private function nullify($valor): mixed {
        return ($valor === '' || $valor === '0' || $valor === false) ? null : $valor;
    }

    // =========================================================================
    // LECTURA BÁSICA Y LISTADOS
    // =========================================================================

    public static function VerTodasLasCitasM(?int $id_consultorio_secretario = null): array {
        // ADAPTADO: Limpieza de joins viejos. Uso del filtro de soft-delete.
        $sql = "SELECT 
                   c.id, c.inicio, c.fin, c.estado, c.motivo, c.id_doctor,
                   c.id_paciente, c.id_consultorio,
                   CONCAT(p.nombre, ' ', p.apellido) AS nyaP,
                   d.nombre  AS doctor_nombre,
                   d.apellido AS doctor_apellido,
                   co.nombre AS nombre_consultorio
             FROM " . self::TABLA . " c
             LEFT JOIN pacientes     p  ON p.id  = c.id_paciente AND p.eliminado_en IS NULL
             LEFT JOIN doctores      d  ON d.id  = c.id_doctor AND d.eliminado_en IS NULL
             LEFT JOIN consultorios  co ON co.id = c.id_consultorio";

        $params = [];
        if ($id_consultorio_secretario !== null) {
            $sql .= " WHERE c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio_secretario;
        }
        $sql .= " ORDER BY c.inicio DESC";

        $stmt = ConexionBD::getInstancia()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function VerCitasPacienteM(int $id_paciente): array {
        try {
            // ADAPTADO: Los tratamientos ahora se sacan cruzando con atenciones_medicas
            $sql = "SELECT c.*,
                           CONCAT(d.nombre, ' ', d.apellido) AS nombre_doctor,
                           co.nombre    AS nombre_consultorio,
                           co.direccion AS direccion_consultorio,
                           (SELECT GROUP_CONCAT(t.nombre SEPARATOR ', ')
                            FROM atenciones_medicas am
                            JOIN atencion_tratamiento atrat ON am.id = atrat.id_atencion
                            JOIN tratamientos t ON atrat.id_tratamiento = t.id
                            WHERE am.id_cita = c.id) AS tratamientos
                    FROM " . self::TABLA . " c
                    LEFT JOIN doctores     d  ON d.id  = c.id_doctor
                    LEFT JOIN consultorios co ON co.id = c.id_consultorio
                    WHERE c.id_paciente = :id_paciente
                    ORDER BY c.inicio DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id_paciente', $id_paciente, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en VerCitasPacienteM: " . $e->getMessage());
            return [];
        }
    }
    
    // ADAPTADO: Este método (usado por el paciente) debe buscar por ID DE USUARIO, no ID de paciente.
    public static function ObtenerProximasCitasPacientePorUsuarioId(int $id_usuario_paciente, int $limite = 5): array {
        try {
            $sql = "SELECT c.id, c.inicio, c.motivo, c.estado,
                           CONCAT(d.nombre, ' ', d.apellido) AS nombre_doctor,
                           co.nombre AS nombre_consultorio,
                           co.direccion AS direccion_consultorio
                    FROM " . self::TABLA . " c
                    JOIN pacientes p ON c.id_paciente = p.id
                    LEFT JOIN doctores d ON d.id = c.id_doctor
                    LEFT JOIN consultorios co ON co.id = c.id_consultorio
                    WHERE p.id_usuario = :id_usuario 
                      AND c.inicio >= NOW()
                      AND c.estado NOT IN ('Cancelada', 'Ausente')
                    ORDER BY c.inicio ASC 
                    LIMIT :limite";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->bindParam(':id_usuario', $id_usuario_paciente, PDO::PARAM_INT);
            $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerProximasCitasPacientePorUsuarioId: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerCitasParaAdminM(array $filtros): array {
        try {
            // ADAPTADO: Eliminados los joins viejos. Filtro de soft-delete agregado.
            $sql = "SELECT c.id, c.inicio, c.fin,
                           COALESCE(NULLIF(c.estado, ''), 'Pendiente') AS estado,
                           CONCAT(p.nombre, ' ', p.apellido)          AS nyaP,
                           c.motivo, c.id_doctor, c.id_paciente, c.id_consultorio,
                           d.nombre  AS doctor_nombre,
                           d.apellido AS doctor_apellido,
                           co.nombre AS nombre_consultorio
                    FROM " . self::TABLA . " c
                    LEFT JOIN pacientes     p  ON p.id  = c.id_paciente AND p.eliminado_en IS NULL
                    LEFT JOIN doctores      d  ON d.id  = c.id_doctor AND d.eliminado_en IS NULL
                    LEFT JOIN consultorios  co ON co.id = c.id_consultorio
                    WHERE c.inicio BETWEEN :start AND :end";

            $params = [':start' => $filtros['start'], ':end' => $filtros['end']];

            if (!empty($filtros['id_consultorio'])) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = (int)$filtros['id_consultorio'];
            }
            if (!empty($filtros['id_doctor'])) {
                $sql .= " AND c.id_doctor = :id_doctor";
                $params[':id_doctor'] = (int)$filtros['id_doctor'];
            }

            $sql .= " ORDER BY c.inicio ASC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerCitasParaAdminM: " . $e->getMessage());
            return [];
        }
    }

    public function ObtenerCitaM(int $id_cita): array|false {
        try {
            // ADAPTADO: Limpieza de joins. Se traen datos de contacto extra del paciente que siempre son útiles.
            $sql = "SELECT c.*,
                           CONCAT(d.nombre, ' ', d.apellido)   AS nombre_doctor,
                           co.nombre                           AS nombre_consultorio,
                           co.direccion                        AS direccion_consultorio,
                           CONCAT(p.nombre, ' ', p.apellido)   AS nombre_completo_paciente,
                           p.numero_documento, p.telefono, p.correo
                    FROM " . self::TABLA . " c
                    LEFT JOIN doctores     d  ON d.id  = c.id_doctor
                    LEFT JOIN consultorios co ON co.id = c.id_consultorio
                    LEFT JOIN pacientes    p  ON p.id  = c.id_paciente
                    WHERE c.id = :id
                    LIMIT 1";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id', $id_cita, PDO::PARAM_INT);
            if (!$stmt->execute()) return false;

            $cita = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$cita) return false;

            $cita['inicio_formateado'] = date('d/m/Y H:i', strtotime($cita['inicio']));
            $cita['fin_formateado'] = $cita['fin']
                ? date('d/m/Y H:i', strtotime($cita['fin']))
                : null;

            return $cita;
        } catch (PDOException $e) {
            error_log("Error en ObtenerCitaM: " . $e->getMessage());
            return false;
        }
    }

   // =========================================================================
    // ESCRITURA Y ESTADOS (PROTEGIDOS POR TRIGGERS DE MYSQL)
    // =========================================================================

    public function CrearCitaM(array $datosC): bool {
        try {
            // Calculamos la hora de fin (necesaria para el Trigger de solapamiento)
            $fin = $datosC['fin'] ?? date('Y-m-d H:i:s', strtotime($datosC['inicio']) + (30 * 60));

            $sql = "INSERT INTO " . self::TABLA . "
                        (id_doctor, id_consultorio, id_paciente, motivo,
                         inicio, fin, estado, id_cobertura_aplicada)
                    VALUES
                        (:id_doctor, :id_consultorio, :id_paciente, :motivo,
                         :inicio, :fin, :estado, :id_cobertura)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id_doctor'      => (int)$datosC['id_doctor'],
                ':id_consultorio' => (int)$datosC['id_consultorio'],
                ':id_paciente'    => (int)$datosC['id_paciente'],
                ':motivo'         => $datosC['motivo'] ?? '',
                ':inicio'         => $datosC['inicio'],
                ':fin'            => $fin, 
                ':estado'         => $datosC['estado'] ?? 'Pendiente',
                ':id_cobertura'   => $this->nullify($datosC['id_cobertura_aplicada'] ?? null)
            ]);
            return true;
        } catch (PDOException $e) {
            // El Trigger validar_cita_insert hace todas las validaciones de horario, bloqueos y disponibilidad.
            if ($e->getCode() == '45000') {
                preg_match("/MESSAGE_TEXT = '(.*?)'/", $e->getMessage(), $matches);
                throw new Exception($matches[1] ?? "Error de validación en la agenda.");
            }
            error_log("Error en CrearCitaM: " . $e->getMessage());
            throw new Exception("Error interno al guardar la cita.");
        }
    }

    public function ActualizarCitaM(array $datosC): bool {
        try {
            $fin = $datosC['fin'] ?? date('Y-m-d H:i:s', strtotime($datosC['inicio']) + (30 * 60));

            $sql = "UPDATE " . self::TABLA . " SET
                        id_doctor = :id_doctor, 
                        id_consultorio = :id_consultorio, 
                        id_paciente = :id_paciente,
                        motivo = :motivo, 
                        inicio = :inicio, 
                        fin = :fin, 
                        id_cobertura_aplicada = :id_cobertura
                    WHERE id = :id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id_doctor'      => (int)$datosC['id_doctor'],
                ':id_consultorio' => (int)$datosC['id_consultorio'],
                ':id_paciente'    => (int)$datosC['id_paciente'],
                ':motivo'         => $datosC['motivo'] ?? '',
                ':inicio'         => $datosC['inicio'],
                ':fin'            => $fin,
                ':id_cobertura'   => $this->nullify($datosC['id_cobertura_aplicada'] ?? null),
                ':id'             => (int)$datosC['id']
            ]);
            return true;
        } catch (PDOException $e) {
            // El Trigger validar_cita_update vigila los cambios de fecha/hora
            if ($e->getCode() == '45000') {
                preg_match("/MESSAGE_TEXT = '(.*?)'/", $e->getMessage(), $matches);
                throw new Exception($matches[1] ?? "Error de validación al reprogramar.");
            }
            error_log("Error en ActualizarCitaM: " . $e->getMessage());
            throw new Exception("Error de base de datos al actualizar la cita.");
        }
    }

    public function ActualizarEstadoCitaM(int $id_cita, string $estado, int $id_usuario = 1): bool {
        try {
            // Pasamos modificado_por para que el trigger trg_citas_audit_after_update lo registre
            $stmt = $this->pdo->prepare("UPDATE " . self::TABLA . " SET estado = :estado, modificado_por = :usuario WHERE id = :id");
            $stmt->execute([
                ':estado' => $estado,
                ':usuario' => $id_usuario,
                ':id' => $id_cita
            ]);
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() == '45000') {
                error_log("Trigger bloqueó cambio de estado: " . $e->getMessage());
            } else {
                error_log("Error en ActualizarEstadoCitaM: " . $e->getMessage());
            }
            return false;
        }
    }

    public function CancelarCitaM(int $id_cita, string $motivo_cancelacion, int $id_usuario): bool {
        try {
            // CORRECCIÓN: Añadido modificado_por = :usuario para auditoría correcta
            $upd = $this->pdo->prepare(
                "UPDATE " . self::TABLA . " 
                 SET estado = 'Cancelada', 
                     motivo_cancelacion = :motivo, 
                     modificado_por = :usuario 
                 WHERE id = :id AND estado NOT IN ('Completada', 'Cancelada', 'Ausente')"
            );
            $upd->execute([
                ':motivo'  => "Cancelada por usuario ID {$id_usuario}: " . $motivo_cancelacion,
                ':usuario' => $id_usuario,
                ':id'      => $id_cita,
            ]);

            if ($upd->rowCount() === 0) {
                throw new Exception('La cita no existe o ya no puede ser cancelada en su estado actual.');
            }
            return true;
        } catch (PDOException $e) {
            // El trigger también vigila cancelaciones ilegales (ej. citas en curso)
            if ($e->getCode() == '45000') {
                preg_match("/MESSAGE_TEXT = '(.*?)'/", $e->getMessage(), $matches);
                throw new Exception($matches[1] ?? "Acción no permitida por el sistema.");
            }
            error_log("Error en CancelarCitaM: " . $e->getMessage());
            throw new Exception("Error interno al procesar la cancelación.");
        }
    }
    // =========================================================================
    // FINALIZACIÓN DE CITA (FLUJO COMPLETO: CLÍNICA + SELLO LEGAL)
    // =========================================================================

    public function FinalizarCitaM(array $datos, array $receta_items = [], array $tratamientos = []): bool {
        try {
            $this->pdo->beginTransaction();
            $id_cita = (int)$datos['id'];

            // 1. Obtener o Crear el registro base de Atención Médica
            $stmtAtencion = $this->pdo->prepare("SELECT id FROM atenciones_medicas WHERE id_cita = :id_cita");
            $stmtAtencion->execute([':id_cita' => $id_cita]);
            $id_atencion = $stmtAtencion->fetchColumn();

            if (!$id_atencion) {
                // Si no existía, lo creamos ahora
                $this->pdo->prepare("INSERT INTO atenciones_medicas (id_cita) VALUES (:id_cita)")->execute([':id_cita' => $id_cita]);
                $id_atencion = $this->pdo->lastInsertId();
            }

            // 2. Guardar Datos Clínicos (Peso, Presión, Observaciones)
            $sqlClinico = "UPDATE atenciones_medicas SET 
                            peso = :peso, 
                            presion_arterial = :presion_arterial, 
                            observaciones = :observaciones 
                           WHERE id = :id_atencion";
            $this->pdo->prepare($sqlClinico)->execute([
                ':peso'             => $this->nullify($datos['peso'] ?? null),
                ':presion_arterial' => $this->nullify($datos['presion_arterial'] ?? null),
                ':observaciones'    => $datos['observaciones'] ?? '',
                ':id_atencion'      => $id_atencion
            ]);

            // 3. Asociar Tratamientos
            if (!empty($tratamientos)) {
                $this->pdo->prepare("DELETE FROM atencion_tratamiento WHERE id_atencion = :id")->execute([':id' => $id_atencion]);
                $insTrat = $this->pdo->prepare("INSERT IGNORE INTO atencion_tratamiento (id_atencion, id_tratamiento) VALUES (:id_atencion, :id_trat)");
                foreach ($tratamientos as $id_trat) {
                    if ((int)$id_trat > 0) $insTrat->execute([':id_atencion' => $id_atencion, ':id_trat' => (int)$id_trat]);
                }
            }

            // 4. Asociar Medicamentos (Receta)
            if (!empty($receta_items)) {
                $this->pdo->prepare("DELETE FROM atencion_medicamento WHERE id_atencion = :id")->execute([':id' => $id_atencion]);
                $insMed = $this->pdo->prepare("INSERT INTO atencion_medicamento (id_atencion, id_presentacion, nombre_manual, dosis, frecuencia, instrucciones) VALUES (:id_atencion, :id_pres, :nombre_manual, :dosis, :freq, :instr)");
                foreach ($receta_items as $item) {
                    $insMed->execute([
                        ':id_atencion'   => $id_atencion,
                        ':id_pres'       => $this->nullify($item['id_presentacion'] ?? null),
                        ':nombre_manual' => $this->nullify($item['nombre_manual'] ?? null),
                        ':dosis'         => $item['dosis'] ?? '',
                        ':freq'          => $item['frecuencia'] ?? '',
                        ':instr'         => $item['instrucciones'] ?? ''
                    ]);
                }
            }

            // 5. Guardar Documentos Legales (Si se generaron durante este proceso)
            if (!empty($datos['certificado_texto_final']) && !empty($datos['certificado_uuid'])) {
                $this->pdo->prepare("INSERT IGNORE INTO atencion_certificado (id_atencion, texto_final, uuid) VALUES (:id_atencion, :texto, :uuid)")
                     ->execute([':id_atencion' => $id_atencion, ':texto' => $datos['certificado_texto_final'], ':uuid' => $datos['certificado_uuid']]);
            }
            if (!empty($datos['orden_texto_final']) && !empty($datos['orden_uuid'])) {
                $this->pdo->prepare("INSERT IGNORE INTO atencion_orden (id_atencion, texto_final, uuid) VALUES (:id_atencion, :texto, :uuid)")
                     ->execute([':id_atencion' => $id_atencion, ':texto' => $datos['orden_texto_final'], ':uuid' => $datos['orden_uuid']]);
            }
            if (!empty($datos['receta_texto_final']) && !empty($datos['receta_uuid'])) {
                // Notar que también guarda el receta_json por si necesitas regenerar la vista
                $this->pdo->prepare("INSERT IGNORE INTO atencion_receta (id_atencion, texto_final, receta_json, uuid) VALUES (:id_atencion, :texto, :json, :uuid)")
                     ->execute([':id_atencion' => $id_atencion, ':texto' => $datos['receta_texto_final'], ':json' => $datos['receta_json'] ?? '[]', ':uuid' => $datos['receta_uuid']]);
            }

            // 6. Finalmente, sellar la Cita (Cambiar estado y tiempos)
            // El trigger 'validar_cita_update' de la BD exige hora_fin_real.
            // La BD también gestiona 'hora_atencion' si pasamos por 'En Curso', pero por si no se hizo, lo ajustamos.
            $sqlCita = "UPDATE " . self::TABLA . " SET
                            estado        = 'Completada',
                            fin           = NOW(),
                            hora_fin_real = NOW(),
                            inicio        = CASE 
                                              WHEN hora_atencion IS NOT NULL THEN hora_atencion 
                                              WHEN inicio > NOW() THEN DATE_SUB(NOW(), INTERVAL 15 MINUTE) 
                                              ELSE inicio 
                                            END,
                            motivo        = :motivo
                        WHERE id = :id_cita";

            $stmtCita = $this->pdo->prepare($sqlCita);
            $ok = $stmtCita->execute([
                ':id_cita' => $id_cita,
                ':motivo'  => $datos['motivo']
            ]);
            
            if (!$ok) throw new Exception("Fallo al actualizar el estado de la cita.");

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            // Capturamos las reglas de la base de datos
            if ($e->getCode() == '45000') {
                preg_match("/MESSAGE_TEXT = '(.*?)'/", $e->getMessage(), $matches);
                throw new Exception($matches[1] ?? "Error de validación al finalizar la cita.");
            }
            error_log("Error en FinalizarCitaM: " . $e->getMessage());
            throw new Exception("Error de base de datos al finalizar el encuentro médico.");
        }
    }

    // =========================================================================
    // SEMÁFORO
    // =========================================================================

    public function ActualizarTiemposCitaM(int $id_cita, string $nuevo_estado, int $id_usuario, string $rol_usuario): array {
        try {
            // Obtenemos el estado anterior para validaciones de negocio en PHP
            $prev = $this->pdo->prepare("SELECT estado FROM " . self::TABLA . " WHERE id = :id");
            $prev->execute([':id' => $id_cita]);
            $estado_anterior = $prev->fetchColumn();

            if (!$estado_anterior) {
                return ['success' => false, 'error' => 'Cita no encontrada.'];
            }

            // 🔒 REGLAS DE SEGURIDAD POR ROL (La BD no sabe de roles, lo validamos aquí)
            if ($rol_usuario === 'Secretario' && $nuevo_estado !== 'En Espera') {
                return ['success' => false, 'error' => 'Seguridad: El secretario solo puede pasar pacientes a "En Espera".'];
            } elseif ($rol_usuario === 'Doctor' && $estado_anterior !== 'En Espera' && $nuevo_estado === 'En Curso') {
                return ['success' => false, 'error' => 'Seguridad: El paciente debe estar "En Espera" para poder iniciar la atención.'];
            }

            // Preparamos las columnas de tiempo obligatorias para los Triggers
            $col_tiempo = "";
            if ($nuevo_estado === 'En Espera') {
                $col_tiempo = ", hora_llegada = NOW()";
            } elseif ($nuevo_estado === 'En Curso') {
                $col_tiempo = ", hora_atencion = NOW()";
            }

            // Actualizamos la cita. 
            // IMPORTANTE: Enviamos 'modificado_por' para que el Trigger de auditoría sepa quién lo hizo.
            $sql = "UPDATE " . self::TABLA . " 
                    SET estado = :estado, modificado_por = :usuario {$col_tiempo} 
                    WHERE id = :id";
            
            $upd = $this->pdo->prepare($sql);
            $upd->execute([
                ':estado' => $nuevo_estado,
                ':usuario' => $id_usuario,
                ':id' => $id_cita
            ]);

            return ['success' => true];

        } catch (PDOException $e) {
            // Los triggers capturan saltos de estado inválidos (ej. pasar a completada sin atención)
            if ($e->getCode() == '45000') {
                preg_match("/MESSAGE_TEXT = '(.*?)'/", $e->getMessage(), $matches);
                return ['success' => false, 'error' => $matches[1] ?? 'Transición de estado rechazada por el sistema.'];
            }
            error_log("Error en ActualizarTiemposCitaM: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno de base de datos al cambiar estado.'];
        }
    }
// =========================================================================
    // HISTORIAL
    // =========================================================================
 public function BuscarEnHistorialM(array $filtros, ?string $rol, ?int $id_usuario, ?int $id_consultorio_sesion): array {
        try {
            $sql = "SELECT c.id, c.inicio, c.fin, c.estado, c.motivo, c.id_paciente, c.ruta_hoja_firmada,
                           CONCAT(p.apellido, ', ', p.nombre) AS nyaP, p.numero_documento,
                           CONCAT(d.nombre, ' ', d.apellido) AS doctor_atendio,
                           co.nombre AS nombre_consultorio,
                           am.observaciones,
                           (SELECT GROUP_CONCAT(t.nombre SEPARATOR ', ') FROM atencion_tratamiento at JOIN tratamientos t ON at.id_tratamiento = t.id WHERE at.id_atencion = am.id) AS tratamientos_aplicados,
                           cert.uuid AS certificado_uuid, rec.uuid AS receta_uuid, ord.uuid AS orden_uuid
                    FROM " . self::TABLA . " c
                    LEFT JOIN pacientes p ON p.id = c.id_paciente
                    LEFT JOIN doctores d ON d.id = c.id_doctor
                    LEFT JOIN consultorios co ON co.id = c.id_consultorio
                    LEFT JOIN atenciones_medicas am ON c.id = am.id_cita
                    LEFT JOIN atencion_certificado cert ON am.id = cert.id_atencion
                    LEFT JOIN atencion_receta rec ON am.id = rec.id_atencion
                    LEFT JOIN atencion_orden ord ON am.id = ord.id_atencion
                    WHERE c.eliminado_en IS NULL ";
            $params = [];

            // Reglas de visibilidad por rol
            if ($rol === 'Secretario' && $id_consultorio_sesion) {
                $sql .= " AND c.id_consultorio = :id_con"; $params[':id_con'] = $id_consultorio_sesion;
            }
            if ($rol === 'Doctor' && $id_usuario) {
                // Traducir id_usuario a id_doctor
                $id_doctor = $this->pdo->query("SELECT id FROM doctores WHERE id_usuario = " . (int)$id_usuario)->fetchColumn();
                if($id_doctor) {
                    $sql .= " AND c.id_doctor = :id_doc"; $params[':id_doc'] = $id_doctor;
                }
            }

            // Filtros de búsqueda dinámica
            if (!empty($filtros['palabra_clave'])) {
                $sql .= " AND (p.numero_documento LIKE :busq OR p.nombre LIKE :busq OR p.apellido LIKE :busq)";
                $params[':busq'] = '%' . trim($filtros['palabra_clave']) . '%';
            }
            if (!empty($filtros['estado'])) { $sql .= " AND c.estado = :estado"; $params[':estado'] = $filtros['estado']; }
            if (!empty($filtros['start']))  { $sql .= " AND DATE(c.inicio) >= :start"; $params[':start'] = $filtros['start']; }
            if (!empty($filtros['end']))    { $sql .= " AND DATE(c.inicio) <= :end"; $params[':end'] = $filtros['end']; }

            $sql .= " ORDER BY c.inicio DESC LIMIT 500";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) { 
            error_log("Error en BuscarEnHistorialM: " . $e->getMessage());
            return []; 
        }
    }


    // =========================================================================
    // CALENDARIO
    // =========================================================================

    public function ListarCitasCalendarioM(array $filtros): array {
        try {
             
            $sql = "SELECT
                        c.id, c.inicio, c.fin, c.estado, c.motivo, c.id_doctor,
                        c.id_consultorio, c.id_paciente,
                        p.numero_documento AS dni, p.nombre AS nombre_p, p.apellido AS apellido_p,
                        d.nombre AS nombre_d, d.apellido AS apellido_d,
                        con.nombre AS consultorio,
                        COALESCE(c.obra_social_snapshot, 'Particular') AS cobertura,
                        c.plan_snapshot AS plan_cobertura,
                        -- Calculamos la duración total estimando tratamientos o 30 min base
                        (SELECT COALESCE(SUM(tr.duracion_minutos), 30) 
                         FROM atenciones_medicas am 
                         JOIN atencion_tratamiento atrat ON am.id = atrat.id_atencion
                         JOIN tratamientos tr ON atrat.id_tratamiento = tr.id
                         WHERE am.id_cita = c.id) AS duracion_minutos
                    FROM " . self::TABLA . " c
                    JOIN pacientes     p   ON p.id   = c.id_paciente AND p.eliminado_en IS NULL
                    JOIN doctores      d   ON d.id   = c.id_doctor AND d.eliminado_en IS NULL
                    JOIN consultorios  con ON con.id = c.id_consultorio
                    WHERE c.inicio BETWEEN :start AND :end
                      AND c.estado NOT IN ('Cancelada', 'Finalizada', 'Completada', 'Ausente')";

            $params = [
                ':start' => $filtros['start'] . ' 00:00:00',
                ':end'   => $filtros['end']   . ' 23:59:59',
            ];

            if (!empty($filtros['id_consultorio'])) {
                $sql .= " AND c.id_consultorio = :id_con";
                $params[':id_con'] = (int)$filtros['id_consultorio'];
            }

            if (!empty($filtros['id_doctor'])) {
                $sql .= " AND c.id_doctor = :id_doc";
                $params[':id_doc'] = (int)$filtros['id_doctor'];
            }

            $sql .= " ORDER BY c.inicio ASC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Error en ListarCitasCalendarioM: " . $e->getMessage());
            return [];
        }
    }

    public function ObtenerBloqueosCalendarioM(array $filtros): array {
        try {
            // El esquema de bloqueos no cambió drásticamente, pero nos aseguramos del formato.
            $sql  = "SELECT 
                        b.id, b.id_doctor, b.id_consultorio, b.inicio, b.fin, b.motivo,
                        d.nombre AS doctor_nombre, d.apellido AS doctor_apellido,
                        c.nombre AS consultorio_nombre
                     FROM bloqueos_doctor b
                     JOIN doctores d ON b.id_doctor = d.id AND d.eliminado_en IS NULL
                     LEFT JOIN consultorios c ON b.id_consultorio = c.id
                     WHERE b.inicio BETWEEN :start AND :end";
            
            $params = [':start' => $filtros['start'], ':end' => $filtros['end']];

            if (!empty($filtros['id_consultorio'])) {
                // b.id_consultorio puede ser nulo si el bloqueo aplica a todas las sedes del doctor
                $sql .= " AND (b.id_consultorio = :id_consultorio OR b.id_consultorio IS NULL)";
                $params[':id_consultorio'] = (int)$filtros['id_consultorio'];
            }
            if (!empty($filtros['id_doctor'])) {
                $sql .= " AND b.id_doctor = :id_doctor";
                $params[':id_doctor'] = (int)$filtros['id_doctor'];
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en ObtenerBloqueosCalendarioM: " . $e->getMessage());
            return [];
        }
    }


        public function ObtenerMantenimientoConsultoriosM(array $filtros): array {
        try {
            // Adaptado: estado ahora es un ENUM en tu tabla ('Disponible','Ocupado','Mantenimiento','Inactivo')
            $sql  = "SELECT id, fecha, motivo, estado 
                     FROM estados_consultorios 
                     WHERE estado IN ('Mantenimiento','Ocupado','Inactivo') 
                     AND fecha BETWEEN :start AND :end";
                     
            $params = [':start' => $filtros['start'], ':end' => $filtros['end']];

            if (!empty($filtros['id_consultorio'])) {
                $sql .= " AND id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = (int)$filtros['id_consultorio'];
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en ObtenerMantenimientoConsultoriosM: " . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    // HORARIOS DISPONIBLES
    // =========================================================================

  public function ObtenerHorariosDisponiblesM(int $id_doctor, int $id_consultorio, string $fecha): array {
    try {
        $dia_semana = date('N', strtotime($fecha));

        // 1. Horario base del doctor para ESA SEDE en ESE DÍA
        $stmt = $this->pdo->prepare(
            "SELECT hora_inicio, hora_fin 
             FROM horarios_doctores 
             WHERE id_doctor = :id AND id_consultorio = :id_con AND dia_semana = :dia 
             ORDER BY hora_inicio"
        );
        $stmt->execute([':id' => $id_doctor, ':id_con' => $id_consultorio, ':dia' => $dia_semana]);
        $turnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Si no trabaja ahí ese día → devolvemos estructura vacía coherente
        if (empty($turnos)) {
            return [
                'horarios'   => [],
                'rango_base' => null,
                'trabaja'    => false,
            ];
        }

        // Rango base = primer inicio del día, último fin del día
        $rango_base = [
            'inicio' => substr($turnos[0]['hora_inicio'], 0, 5),
            'fin'    => substr(end($turnos)['hora_fin'], 0, 5),
        ];

        // 2. Duración estándar
        $duracion = 30;

        // 3. Citas ya agendadas
        $stmtCitas = $this->pdo->prepare(
            "SELECT TIME(inicio) AS h_inicio 
             FROM " . self::TABLA . " 
             WHERE id_doctor = :id AND DATE(inicio) = :fecha 
               AND estado NOT IN ('Cancelada','Completada','Ausente')"
        );
        $stmtCitas->execute([':id' => $id_doctor, ':fecha' => $fecha]);
        $ocupados = array_column($stmtCitas->fetchAll(PDO::FETCH_ASSOC), 'h_inicio');

        // 4. Bloqueos manuales del doctor
        $stmtBlq = $this->pdo->prepare(
            "SELECT inicio, fin 
             FROM bloqueos_doctor 
             WHERE id_doctor = :id AND DATE(inicio) = :fecha 
               AND (id_consultorio IS NULL OR id_consultorio = :id_con)"
        );
        $stmtBlq->execute([':id' => $id_doctor, ':fecha' => $fecha, ':id_con' => $id_consultorio]);
        $bloqueos = $stmtBlq->fetchAll(PDO::FETCH_ASSOC);

        // 5. Generar slots libres
        $slots = [];
        foreach ($turnos as $turno) {
            $cursor = strtotime($fecha . ' ' . $turno['hora_inicio']);
            $fin_t  = strtotime($fecha . ' ' . $turno['hora_fin']);

            while ($cursor < $fin_t) {
                $hhmm       = date('H:i', $cursor);
                $hhmms      = date('H:i:s', $cursor);
                $cursor_fin = $cursor + ($duracion * 60);

                if (in_array($hhmms, $ocupados)) { $cursor = $cursor_fin; continue; }

                $bloqueado = false;
                foreach ($bloqueos as $blq) {
                    if ($cursor >= strtotime($blq['inicio']) && $cursor < strtotime($blq['fin'])) {
                        $bloqueado = true; break;
                    }
                }
                if ($bloqueado) { $cursor = $cursor_fin; continue; }

                $slots[] = $hhmm;
                $cursor  = $cursor_fin;
            }
        }

        return [
            'horarios'   => $slots,
            'rango_base' => $rango_base,
            'trabaja'    => true,
        ];

    } catch (PDOException $e) {
        error_log("Error en ObtenerHorariosDisponiblesM: " . $e->getMessage());
        return ['horarios' => [], 'rango_base' => null, 'trabaja' => false];
    }
}


   // =========================================================================
    // CRON: MARCAR AUSENTES AUTOMÁTICO
    // =========================================================================

    public function MarcarAusentesAutomaticoM(): int {
        $pdo = $this->pdo;
        try {
            $pdo->beginTransaction();
            // Solo marcamos ausentes las citas que ya pasaron su hora
            $stmt = $pdo->prepare(
                "SELECT id, estado FROM " . self::TABLA . "
                 WHERE estado IN ('Pendiente','En Espera') AND inicio < NOW()
                 FOR UPDATE"
            );
            $stmt->execute();
            $pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($pendientes)) { $pdo->commit(); return 0; }

            // Usamos modificado_por = 1 (Sistema) para que el trigger lo audite
            $upd = $pdo->prepare(
                "UPDATE " . self::TABLA . " SET estado = 'Ausente', modificado_por = 1 WHERE id = :id AND estado IN ('Pendiente','En Espera')"
            );

            $total = 0;
            foreach ($pendientes as $cita) {
                $upd->execute([':id' => (int)$cita['id']]);
                if ($upd->rowCount() > 0) {
                    $total++;
                }
            }

            $pdo->commit();
            return $total;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("MarcarAusentesAutomaticoM error: " . $e->getMessage());
            return 0;
        }
    }

    // =========================================================================
    // PAGOS / COBERTURA
    // =========================================================================

    public function ObtenerIdsPagoCitaM(int $id): array|false {
        try {
            // ADAPTADO: Solo existe id_cobertura_aplicada en la nueva BD
            $stmt = $this->pdo->prepare(
                "SELECT id_cobertura_aplicada FROM " . self::TABLA . " WHERE id = :id LIMIT 1"
            );
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    // =========================================================================
    // MÉTODOS ESTÁTICOS DE DOCUMENTOS Y HOJAS DE SERVICIO
    // =========================================================================

    public static function GuardarRutaHojaGeneradaM(int $id_cita, string $ruta_archivo): bool {
        try {
            $sql = "UPDATE " . self::TABLA . " SET ruta_hoja_generada = :ruta WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([':ruta' => $ruta_archivo, ':id' => $id_cita]);
        } catch (PDOException $e) {
            error_log("Error en GuardarRutaHojaGeneradaM: " . $e->getMessage());
            return false;
        }
    }

    public static function GuardarRutaHojaFirmadaM(int $id_cita, string $ruta_archivo): bool {
        try {
            $sql = "UPDATE " . self::TABLA . " SET ruta_hoja_firmada = :ruta WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([':ruta' => $ruta_archivo, ':id' => $id_cita]);
        } catch (PDOException $e) {
            error_log("Error en GuardarRutaHojaFirmadaM: " . $e->getMessage());
            return false;
        }
    }

    public static function mdlObtenerDocumentoPorUuid(string $columna_busqueda, string $columna_texto, string $uuid, ?int $id_paciente = null): array|false {
        try {
            $conexion = ConexionBD::getInstancia();
            // ADAPTADO: Buscar en las nuevas tablas de atención
            // Extraemos el tipo de documento del nombre de la columna UUID (ej. receta_uuid -> atencion_receta)
            $tabla_doc = str_replace('_uuid', '', $columna_busqueda);
            $tabla_real = 'atencion_' . $tabla_doc;

            if ($id_paciente !== null) {
                // Requiere JOIN con atenciones_medicas y citas para verificar el paciente
                $sql = "SELECT d.id, d.{$columna_texto} 
                        FROM {$tabla_real} d
                        JOIN atenciones_medicas am ON d.id_atencion = am.id
                        JOIN " . self::TABLA . " c ON am.id_cita = c.id
                        WHERE c.id_paciente = :id_paciente AND d.uuid = :uuid LIMIT 1";
                $stmt = $conexion->prepare($sql);
                $stmt->execute([':id_paciente' => $id_paciente, ':uuid' => $uuid]);
            } else {
                $sql = "SELECT id, {$columna_texto} FROM {$tabla_real} WHERE uuid = :uuid LIMIT 1";
                $stmt = $conexion->prepare($sql);
                $stmt->execute([':uuid' => $uuid]);
            }
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error SQL en mdlObtenerDocumentoPorUuid: " . $e->getMessage());
            return false;
        }
    }

    public static function mdlVerificarDocumentoPorUuid(string $uuid): array|false {
        // ADAPTADO: Busca en las tablas correctas
        $stmt = ConexionBD::getInstancia()->prepare(
            "(SELECT texto_final AS contenido, 'Certificado Médico' AS tipo_doc FROM atencion_certificado WHERE uuid = :u1)
             UNION ALL
             (SELECT texto_final AS contenido, 'Receta Médica' AS tipo_doc FROM atencion_receta WHERE uuid = :u2)
             UNION ALL
             (SELECT texto_final AS contenido, 'Orden Médica' AS tipo_doc FROM atencion_orden WHERE uuid = :u3)"
        );
        $stmt->execute([':u1' => $uuid, ':u2' => $uuid, ':u3' => $uuid]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // =========================================================================
    // UTILIDADES
    // =========================================================================

    public static function ObtenerCitaPorIdM(int $id): array|false {
        $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM " . self::TABLA . " WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerNombrePaciente(int $id_paciente): string {
        try {
            $stmt = $this->pdo->prepare("SELECT CONCAT(nombre, ' ', apellido) AS nombre FROM pacientes WHERE id = :id AND eliminado_en IS NULL LIMIT 1");
            $stmt->execute([':id' => $id_paciente]);
            return $stmt->fetchColumn() ?: '';
        } catch (PDOException $e) {
            return '';
        }
    }

    // Nota: citasSolapadas() se ha eliminado porque los Triggers de la BD ya manejan esto.
}