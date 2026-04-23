<?php


class CitasM {
    private $pdo;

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
    // LECTURA
    // =========================================================================

    public static function VerTodasLasCitasM(?int $id_consultorio_secretario = null): array {
        $sql = "SELECT 
                   c.id, c.inicio, c.fin, c.estado, c.motivo, c.id_doctor,
                   c.id_paciente, c.id_consultorio,
                   CONCAT(p.nombre, ' ', p.apellido) AS nyaP,
                   t.id AS id_tratamiento,
                   d.nombre  AS doctor_nombre,
                   d.apellido AS doctor_apellido,
                   co.nombre AS nombre_consultorio
             FROM citas c
             LEFT JOIN pacientes     p  ON p.id  = c.id_paciente
             LEFT JOIN doctores      d  ON d.id  = c.id_doctor
             LEFT JOIN consultorios  co ON co.id = c.id_consultorio
             LEFT JOIN cita_tratamiento ct ON ct.id_cita = c.id
             LEFT JOIN tratamientos  t  ON t.id  = ct.id_tratamiento";

        $params = [];
        if ($id_consultorio_secretario !== null) {
            $sql .= " WHERE c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio_secretario;
        }
        $sql .= " GROUP BY c.id ORDER BY c.inicio DESC";

        $stmt = ConexionBD::getInstancia()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function VerCitasPacienteM(int $id_paciente): array {
        try {
            $sql = "SELECT c.*,
                           CONCAT(d.nombre, ' ', d.apellido) AS nombre_doctor,
                           co.nombre    AS nombre_consultorio,
                           co.direccion AS direccion_consultorio,
                           (SELECT GROUP_CONCAT(t.nombre SEPARATOR ', ')
                            FROM cita_tratamiento ct
                            JOIN tratamientos t ON ct.id_tratamiento = t.id
                            WHERE ct.id_cita = c.id) AS tratamientos
                    FROM citas c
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
    
// obtiene citas para pacientes
    public static function ObtenerProximasCitasPaciente(int $id_paciente): array {
        try {
            $sql = "SELECT c.id, c.inicio, c.motivo, c.estado,
                           CONCAT(d.nombre, ' ', d.apellido) AS nombre_doctor,
                           co.nombre AS nombre_consultorio,
                           co.direccion AS direccion_consultorio
                    FROM citas c
                    LEFT JOIN doctores d ON d.id = c.id_doctor
                    LEFT JOIN consultorios co ON co.id = c.id_consultorio
                    WHERE c.id_paciente = :id 
                      AND c.inicio >= NOW()
                      AND c.estado NOT IN ('Cancelada', 'Ausente')
                    ORDER BY c.inicio ASC 
                    LIMIT 5";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->bindParam(':id', $id_paciente, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerProximasCitasPaciente: " . $e->getMessage());
            return [];
        }
    }
    /**
     * Obtiene citas para el calendario del Admin/Secretario.
     * Acepta filtros: start, end, id_consultorio, id_doctor.
     */
    public static function ObtenerCitasParaAdminM(array $filtros): array {
        try {
            $sql = "SELECT c.id, c.inicio, c.fin,
                           COALESCE(NULLIF(c.estado, ''), 'Pendiente') AS estado,
                           CONCAT(p.nombre, ' ', p.apellido)          AS nyaP,
                           c.motivo, c.id_doctor, c.id_paciente, c.id_consultorio,
                           t.id AS id_tratamiento,
                           d.nombre  AS doctor_nombre,
                           d.apellido AS doctor_apellido,
                           co.nombre AS nombre_consultorio
                    FROM citas c
                    LEFT JOIN pacientes     p  ON p.id  = c.id_paciente
                    LEFT JOIN doctores      d  ON d.id  = c.id_doctor
                    LEFT JOIN consultorios  co ON co.id = c.id_consultorio
                    LEFT JOIN cita_tratamiento ct ON ct.id_cita = c.id
                    LEFT JOIN tratamientos  t  ON t.id  = ct.id_tratamiento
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

            $sql .= " GROUP BY c.id ORDER BY c.inicio ASC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerCitasParaAdminM: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene cita completa por ID.
     * fin_formateado solo se genera si fin no es NULL.
     */
    public function ObtenerCitaM(int $id_cita): array|false {
        try {
            $sql = "SELECT c.*,
                           t.id AS id_tratamiento,
                           CONCAT(d.nombre, ' ', d.apellido)          AS nombre_doctor,
                           co.nombre                                   AS nombre_consultorio,
                           CONCAT(p.nombre, ' ', p.apellido)          AS nombre_completo_paciente
                    FROM citas c
                    LEFT JOIN doctores     d  ON d.id  = c.id_doctor
                    LEFT JOIN consultorios co ON co.id = c.id_consultorio
                    LEFT JOIN pacientes    p  ON p.id  = c.id_paciente
                    LEFT JOIN cita_tratamiento ct ON ct.id_cita = c.id
                    LEFT JOIN tratamientos t  ON t.id  = ct.id_tratamiento
                    WHERE c.id = :id
                    GROUP BY c.id
                    LIMIT 1";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id', $id_cita, PDO::PARAM_INT);
            if (!$stmt->execute()) return false;

            $cita = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$cita) return false;

            $cita['inicio_formateado'] = date('d/m/Y H:i', strtotime($cita['inicio']));
            // fin puede ser NULL hasta que se Finalice la cita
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
    // VALIDACIONES
    // =========================================================================

    /**
     * Valida que el horario inicio-fin cae dentro del turno semanal del doctor.
     */
    public function ValidarTurnoDoctorM(int $id_doctor, string $inicio, string $fin): bool {
        $dia_semana      = date('N', strtotime($inicio));
        $hora_inicio_cita = date('H:i:s', strtotime($inicio));
        $hora_fin_cita   = date('H:i:s', strtotime($fin));

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM horarios_doctores
             WHERE id_doctor = :id_doctor AND dia_semana = :dia
               AND :h_inicio >= hora_inicio AND :h_fin <= hora_fin"
        );
        $stmt->execute([
            ':id_doctor' => $id_doctor,
            ':dia'       => $dia_semana,
            ':h_inicio'  => $hora_inicio_cita,
            ':h_fin'     => $hora_fin_cita,
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Verifica que no haya solapamiento para el doctor o el consultorio.
     * Tolera registros existentes con fin = NULL (los considera "en curso" sin fin definido).
     *
     * @param int    $id_cita_a_excluir  0 = nueva cita; >0 = edición (excluye la propia).
     */
   public function VerificarDisponibilidadM(int $id_doctor, int $id_consultorio, string $inicio, string $fin_nuevo, int $id_cita_a_excluir = 0): bool {
        try {
            if ($id_doctor <= 0 && $id_consultorio <= 0) return true;

            // 1. SOLAPAMIENTO DE CITAS (Nombres únicos obligatorios para PDO)
            $sqlCitas = "SELECT COUNT(*) AS cnt FROM citas
                         WHERE estado NOT IN ('Cancelada', 'Completada', 'Finalizada', 'Ausente')
                           AND (
                               (id_doctor = :id_doc1 AND :id_doc2 > 0) 
                               OR 
                               (id_consultorio = :id_con1 AND :id_con2 > 0)
                           )
                           AND (
                                 (fin IS NOT NULL AND inicio < :fin_nuevo1 AND fin > :inicio_nuevo1)
                              OR (fin IS NULL AND inicio < :fin_nuevo2 AND DATE_ADD(inicio, INTERVAL 30 MINUTE) > :inicio_nuevo2)
                           )";

            if ($id_cita_a_excluir > 0) {
                $sqlCitas .= " AND id != :excluir";
            }

            $stmtC = $this->pdo->prepare($sqlCitas);
            
            $paramsC = [
                ':id_doc1' => $id_doctor,      ':id_doc2' => $id_doctor,
                ':id_con1' => $id_consultorio, ':id_con2' => $id_consultorio,
                ':inicio_nuevo1' => $inicio,   ':fin_nuevo1' => $fin_nuevo,
                ':inicio_nuevo2' => $inicio,   ':fin_nuevo2' => $fin_nuevo
            ];
            
            if ($id_cita_a_excluir > 0) $paramsC[':excluir'] = $id_cita_a_excluir;
            
            $stmtC->execute($paramsC);
            if ((int)$stmtC->fetchColumn() > 0) return false;

            // 2. SOLAPAMIENTO DE BLOQUEOS (Protegido)
            $sqlBloqueos = "SELECT COUNT(*) FROM bloqueos_doctor 
                            WHERE id_doctor = :id_doctor_b 
                              AND (inicio < :fin_b AND fin > :inicio_b)";
            $stmtB = $this->pdo->prepare($sqlBloqueos);
            $stmtB->execute([
                ':id_doctor_b' => $id_doctor,
                ':inicio_b'    => $inicio,
                ':fin_b'       => $fin_nuevo
            ]);

            return (int)$stmtB->fetchColumn() === 0;

        } catch (PDOException $e) {
            error_log("Error PDO en VerificarDisponibilidadM: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    // ESCRITURA
    // =========================================================================

    /**
     * Crea una cita con fin = NULL.
     * Usa transacción + SELECT … FOR UPDATE para evitar doble-reserva concurrente.
     *
     * $tablaBD se mantiene por compatibilidad pero siempre se usa "citas".
     */
   public function CrearCitaM(string $tablaBD, array $datosC): bool|string {
        try {
            $inicio_dt = new DateTime($datosC['inicio']);
            if ($inicio_dt < new DateTime()) {
                return "No se puede agendar una cita en una fecha u hora pasada.";
            }

            $this->pdo->beginTransaction();

            // ── BLOQUEO MAESTRO ANTI-CONCURRENCIA (MUTEX) ────────────────────
            // Bloqueamos la fila del DOCTOR. Si 2 o más secretarias intentan agendar 
            // para este doctor al mismo tiempo, MySQL las formará en fila india.
            $lockDoc = $this->pdo->prepare("SELECT id FROM doctores WHERE id = :id_doc FOR UPDATE");
            $lockDoc->execute([':id_doc' => (int)$datosC['id_doctor']]);
            // ─────────────────────────────────────────────────────────────────

            // Calculamos un fin estimado de 30 mins para validar disponibilidad en este instante
            $fin_check = $datosC['fin'] ?? date('Y-m-d H:i:s', strtotime($datosC['inicio']) + (30 * 60));
            
            if (!$this->VerificarDisponibilidadM(
                (int)$datosC['id_doctor'],
                (int)$datosC['id_consultorio'],
                $datosC['inicio'],
                $fin_check
            )) {
                $this->pdo->rollBack();
                return "El horario seleccionado ya está ocupado (Solapamiento detectado).";
            }

            if (!$this->ValidarTurnoDoctorM(
                (int)$datosC['id_doctor'],
                $datosC['inicio'],
                $fin_check
            )) {
                $this->pdo->rollBack();
                return "La cita está fuera del horario de trabajo del doctor.";
            }

            // INSERT — fin = NULL (se completará al finalizar la cita médicamente)
            $sql = "INSERT INTO citas
                        (id_doctor, id_consultorio, id_paciente, motivo,
                         inicio, fin, estado, observaciones, creado_en,
                         id_tipo_pago, id_cobertura_aplicada)
                    VALUES
                        (:id_doctor, :id_consultorio, :id_paciente, :motivo,
                         :inicio, NULL, :estado, :observaciones, NOW(),
                         :id_tipo_pago, :id_cobertura_aplicada)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id_doctor'           => (int)$datosC['id_doctor'],
                ':id_consultorio'      => (int)$datosC['id_consultorio'],
                ':id_paciente'         => (int)$datosC['id_paciente'],
                ':motivo'              => $datosC['motivo']        ?? '',
                ':inicio'              => $datosC['inicio'],
                ':estado'              => $datosC['estado']        ?? 'Pendiente',
                ':observaciones'       => $datosC['observaciones'] ?? '',
                ':id_tipo_pago'        => $this->nullify($datosC['id_tipo_pago']        ?? null),
                ':id_cobertura_aplicada' => $this->nullify($datosC['id_cobertura_aplicada'] ?? null),
            ]);

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log("Error en CrearCitaM: " . $e->getMessage());
            return "Error interno al guardar la cita.";
        }
    }

    /**
     * Actualiza una cita existente (reprogramación).
     * fin se calcula a partir de la duración del tratamiento o del slot enviado.
     */
    public function ActualizarCitaM(array $datosC): bool|string {
        try {
            // Validar fecha no pasada
            if (isset($datosC['inicio'])) {
                $inicio_dt = new DateTime($datosC['inicio']);
                if ($inicio_dt < new DateTime()) {
                    return "No se puede reprogramar a una fecha u hora pasada.";
                }
            }

            // fin para validaciones — puede llegar null si no se envía
            $fin_check = $datosC['fin'] ?? date('Y-m-d H:i:s', strtotime($datosC['inicio']) + 1);

            if (!$this->VerificarDisponibilidadM(
                (int)$datosC['id_doctor'],
                (int)$datosC['id_consultorio'],
                $datosC['inicio'],
                $fin_check,
                (int)$datosC['id']
            )) {
                return "Conflicto de horario: ya existe otra cita en ese lapso.";
            }
            if (!$this->ValidarTurnoDoctorM(
                (int)$datosC['id_doctor'],
                $datosC['inicio'],
                $fin_check
            )) {
                return "El horario está fuera del turno del doctor.";
            }

            $sql = "UPDATE citas SET
                        id_doctor              = :id_doctor,
                        id_paciente            = :id_paciente,
                        motivo                 = :motivo,
                        inicio                 = :inicio,
                        fin                    = NULL,
                        id_tipo_pago           = :id_tipo_pago,
                        id_cobertura_aplicada  = :id_cobertura_aplicada
                    WHERE id = :id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id_doctor'           => (int)$datosC['id_doctor'],
                ':id_paciente'         => (int)$datosC['id_paciente'],
                ':motivo'              => $datosC['motivo'] ?? '',
                ':inicio'              => $datosC['inicio'],
                ':id_tipo_pago'        => $this->nullify($datosC['id_tipo_pago']        ?? null),
                ':id_cobertura_aplicada' => $this->nullify($datosC['id_cobertura_aplicada'] ?? null),
                ':id'                  => (int)$datosC['id'],
            ]);

            return true;
        } catch (PDOException $e) {
            error_log("Error en ActualizarCitaM: " . $e->getMessage());
            return "Error de base de datos al actualizar.";
        }
    }

    public function ActualizarEstadoCitaM(int $id_cita, string $estado): bool {
        try {
            $stmt = $this->pdo->prepare("UPDATE citas SET estado = :estado WHERE id = :id");
            $stmt->bindParam(':estado', $estado, PDO::PARAM_STR);
            $stmt->bindParam(':id',     $id_cita, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error en ActualizarEstadoCitaM: " . $e->getMessage());
            return false;
        }
    }

 public function CancelarCitaM(int $id_cita, string $motivo_cancelacion, int $id_usuario): bool {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                "SELECT id, estado, motivo, observaciones FROM citas WHERE id = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $id_cita]);
            $cita = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cita) {
                $this->pdo->rollBack();
                throw new Exception('La cita no existe.');
            }
            
            // CORRECCIÓN: Permitir cancelar citas Pendientes, En Espera o En Curso.
            // Solo bloqueamos si la cita ya terminó su ciclo de vida.
            $estados_bloqueados = ['Completada', 'Finalizada', 'Cancelada', 'Ausente'];
            if (in_array($cita['estado'], $estados_bloqueados, true)) {
                $this->pdo->rollBack();
                throw new Exception("No se puede cancelar una cita que ya se encuentra '{$cita['estado']}'.");
            }

            $nuevo_motivo         = $cita['motivo'] . " | Cancelación: " . $motivo_cancelacion;
            $nuevas_observaciones = ($cita['observaciones'] ?? '') . "\nMotivo cancelación: " . $motivo_cancelacion;

            $upd = $this->pdo->prepare(
                "UPDATE citas SET estado = 'Cancelada', motivo = :motivo, observaciones = :obs WHERE id = :id"
            );
            $upd->execute([
                ':motivo' => $nuevo_motivo,
                ':obs'    => $nuevas_observaciones,
                ':id'     => $id_cita,
            ]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log("Error en CancelarCitaM: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Finaliza la cita: escribe fin = NOW(), hora_fin_real = NOW() y todos los datos clínicos.
     * Esta es la ÚNICA función que establece el timestamp real de fin.
     */
    public function FinalizarCitaM(array $datos, array $receta_items = [], array $tratamientos = []): bool {
        try {
            $this->pdo->beginTransaction();

            // MAGIA DE CALENDARIO: Ajustamos el 'inicio' y el 'fin' a la realidad
            $sql = "UPDATE citas SET
                        estado                  = 'Completada',
                        fin                     = NOW(),
                        hora_fin_real           = NOW(),
                        inicio                  = CASE 
                                                    WHEN hora_atencion IS NOT NULL THEN hora_atencion 
                                                    WHEN inicio > NOW() THEN DATE_SUB(NOW(), INTERVAL 15 MINUTE) 
                                                    ELSE inicio 
                                                  END,
                        motivo                  = :motivo,
                        observaciones           = :observaciones,
                        peso                    = :peso,
                        presion_arterial        = :presion_arterial,
                        indicaciones_receta     = :indicaciones_receta,
                        receta_json             = :receta_json,
                        certificado_texto_final = :certificado_texto_final,
                        certificado_uuid        = :certificado_uuid,
                        receta_texto_final      = :receta_texto_final,
                        receta_uuid             = :receta_uuid,
                        id_tipo_pago            = :id_tipo_pago,
                        id_cobertura_aplicada   = :id_cobertura_aplicada
                    WHERE id = :id";

            $stmt = $this->pdo->prepare($sql);
            $ok = $stmt->execute([
                // ... Todo lo demás (execute parameters) se mantiene exactamente igual que antes
                ':id'                      => (int)$datos['id'],
                ':motivo'                  => $datos['motivo'],
                ':observaciones'           => $datos['observaciones'],
                ':peso'                    => $this->nullify($datos['peso'] ?? null),
                ':presion_arterial'        => $this->nullify($datos['presion_arterial'] ?? null),
                ':indicaciones_receta'     => $datos['indicaciones_receta'] ?? null,
                ':receta_json'             => $datos['receta_json']         ?? '[]',
                ':certificado_texto_final' => $datos['certificado_texto_final'] ?? null,
                ':certificado_uuid'        => $datos['certificado_uuid']        ?? null,
                ':receta_texto_final'      => $datos['receta_texto_final']      ?? null,
                ':receta_uuid'             => $datos['receta_uuid']             ?? null,
                ':id_tipo_pago'            => $this->nullify($datos['id_tipo_pago']          ?? null),
                ':id_cobertura_aplicada'   => $this->nullify($datos['id_cobertura_aplicada'] ?? null),
            ]);
            if (!$ok) throw new Exception("Fallo al actualizar la cita.");

            $this->AsociarMedicamentosFlexibleM((int)$datos['id'], $receta_items);
            $this->AsociarTratamientosACita((int)$datos['id'], $tratamientos);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // SEMÁFORO
    // =========================================================================

    /**
     * Cambia estado del semáforo (En Espera / En Curso) y registra timestamps.
     * Máquina de estados: solo permite transiciones válidas.
     */
    public function ActualizarTiemposCitaM(int $id_cita, string $nuevo_estado, int $id_usuario, string $rol_usuario): array {
        // Transiciones permitidas
        $transiciones = [
            'Pendiente' => ['En Espera'],
            'En Espera' => ['En Curso', 'Pendiente'],
            'En Curso'  => ['Completada'],
        ];

        try {
            $this->pdo->beginTransaction();

            $prev = $this->pdo->prepare("SELECT estado FROM citas WHERE id = :id FOR UPDATE");
            $prev->execute([':id' => $id_cita]);
            $cita = $prev->fetch(PDO::FETCH_ASSOC);

            if (!$cita) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'Cita no encontrada.'];
            }

            $estado_anterior = $cita['estado'];
            $permitidos = $transiciones[$estado_anterior] ?? [];

            if (!in_array($nuevo_estado, $permitidos, true)) {
                $this->pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => "Transición de estado inválida: '{$estado_anterior}' → '{$nuevo_estado}'.",
                ];
            }

            $col_tiempo = match($nuevo_estado) {
                'En Espera' => ', hora_llegada = NOW()',
                'En Curso'  => ', hora_atencion = NOW()',
                default     => '',
            };

            $upd = $this->pdo->prepare("UPDATE citas SET estado = :estado {$col_tiempo} WHERE id = :id");
            $upd->execute([':estado' => $nuevo_estado, ':id' => $id_cita]);

            $this->RegistrarCambiosCita($id_cita, 'Estado (Semáforo)', $estado_anterior, $nuevo_estado, 'Usuario', $id_usuario, $rol_usuario);
            $this->pdo->commit();

            return ['success' => true];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log("Error en ActualizarTiemposCitaM: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno de base de datos.'];
        }
    }

    // =========================================================================
    // CALENDARIO
    // =========================================================================

    /**
     * Devuelve citas para el calendario FullCalendar.
     * fin puede ser NULL para citas que aún no finalizaron.
     */
  public function ListarCitasCalendarioM(array $filtros): array {
    try {
        $sql = "SELECT
                    c.id,
                    c.inicio,
                    c.fin,
                    c.estado,
                    c.motivo,
                    c.id_doctor,
                    c.id_consultorio,
                    c.id_paciente,
                    p.numero_documento  AS dni,
                    p.nombre            AS nombre_p,
                    p.apellido          AS apellido_p,
                    d.nombre            AS nombre_d,
                    d.apellido          AS apellido_d,
                    con.nombre          AS consultorio,
                    COALESCE(os.nombre, 'Particular') AS cobertura,
                    t.nombre            AS tratamiento,
                    COALESCE(tr.duracion_minutos, 30) AS duracion_minutos
                FROM citas AS c
                INNER JOIN pacientes     AS p   ON p.id   = c.id_paciente
                INNER JOIN doctores      AS d   ON d.id   = c.id_doctor
                INNER JOIN consultorios  AS con ON con.id = c.id_consultorio
                LEFT  JOIN obras_sociales     AS os ON os.id  = c.id_tipo_pago
                LEFT  JOIN cita_tratamiento   AS ct ON ct.id_cita     = c.id
                LEFT  JOIN tratamientos       AS tr ON tr.id          = ct.id_tratamiento
                LEFT  JOIN tratamientos       AS t  ON t.id           = ct.id_tratamiento
                WHERE c.inicio BETWEEN :start AND :end
                  AND c.estado NOT IN ('Cancelada', 'Finalizada', 'Completada', 'Ausente')";

        $params = [
            ':start' => $filtros['start'] . ' 00:00:00',
            ':end'   => $filtros['end']   . ' 23:59:59',
        ];

        /* Ajuste Dinamico para Administrador: 
           Si id_consultorio es null o 0, se ignora el filtro y trae todas las sedes */
        if (!empty($filtros['id_consultorio'])) {
            $sql .= " AND c.id_consultorio = :id_con";
            $params[':id_con'] = (int)$filtros['id_consultorio'];
        }

        if (!empty($filtros['id_doctor'])) {
            $sql .= " AND c.id_doctor = :id_doc";
            $params[':id_doc'] = (int)$filtros['id_doctor'];
        }

        /* Agrupamos para evitar duplicados si hay multiples tratamientos por cita */
        $sql .= " GROUP BY c.id ORDER BY c.inicio ASC";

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
            $sql  = "SELECT 
                        b.id, 
                        b.id_doctor, 
                        b.id_consultorio,
                        b.inicio, 
                        b.fin, 
                        b.motivo,
                        d.nombre AS doctor_nombre,
                        d.apellido AS doctor_apellido,
                        d.matricula_nacional, 
                        d.matricula_provincial,
                        c.nombre AS consultorio_nombre
                     FROM bloqueos_doctor b
                     LEFT JOIN doctores d ON b.id_doctor = d.id
                     LEFT JOIN consultorios c ON b.id_consultorio = c.id
                     WHERE b.inicio BETWEEN :start AND :end";
            
            $params = [':start' => $filtros['start'], ':end' => $filtros['end']];

            if (!empty($filtros['id_consultorio'])) {
                $sql .= " AND b.id_consultorio = :id_consultorio";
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
            $sql  = "SELECT id, fecha, motivo FROM estados_consultorios WHERE estado IN ('mantenimiento','ocupado') AND fecha BETWEEN :start AND :end";
            $params = [':start' => $filtros['start'], ':end' => $filtros['end']];

            if (!empty($filtros['id_consultorio'])) {
                $sql .= " AND id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = (int)$filtros['id_consultorio'];
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    // =========================================================================
    // HORARIOS DISPONIBLES
    // =========================================================================

    /**
     * Devuelve slots de inicio disponibles para un doctor en una fecha.
     * Slots cada duracion_minutos del turno, excluyendo los ya ocupados y bloqueos.
     */
    public function ObtenerHorariosDisponiblesM(int $id_doctor, string $fecha): array {
        try {
            $dia_semana = date('N', strtotime($fecha));

            // Obtener turnos del doctor para ese día
            $stmt = $this->pdo->prepare(
                "SELECT hora_inicio, hora_fin FROM horarios_doctores
                 WHERE id_doctor = :id AND dia_semana = :dia ORDER BY hora_inicio"
            );
            $stmt->execute([':id' => $id_doctor, ':dia' => $dia_semana]);
            $turnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($turnos)) return [];

            // Duracion del slot: usa la del primer tratamiento del doctor, o 30 min
            $stmtDur = $this->pdo->prepare(
                "SELECT COALESCE(MIN(tr.duracion_minutos), 30) AS dur
                 FROM doctor_tratamiento dt
                 JOIN tratamientos tr ON tr.id = dt.id_tratamiento
                 WHERE dt.id_doctor = :id"
            );
            $stmtDur->execute([':id' => $id_doctor]);
            $duracion = (int)($stmtDur->fetchColumn() ?: 30);

            // --- CORRECCIÓN CLAVE: Ignorar citas Canceladas, Completadas, Ausentes y FINALIZADAS ---
            $stmtCitas = $this->pdo->prepare(
                "SELECT TIME(inicio) AS h_inicio FROM citas
                 WHERE id_doctor = :id AND DATE(inicio) = :fecha
                   AND estado NOT IN ('Cancelada','Completada','Finalizada','Ausente')"
            );
            $stmtCitas->execute([':id' => $id_doctor, ':fecha' => $fecha]);
            $ocupados = array_column($stmtCitas->fetchAll(PDO::FETCH_ASSOC), 'h_inicio');

            // Bloqueos ese día
            $stmtBlq = $this->pdo->prepare(
                "SELECT inicio, fin FROM bloqueos_doctor
                 WHERE id_doctor = :id AND DATE(inicio) = :fecha"
            );
            $stmtBlq->execute([':id' => $id_doctor, ':fecha' => $fecha]);
            $bloqueos = $stmtBlq->fetchAll(PDO::FETCH_ASSOC);

            $slots = [];
            foreach ($turnos as $turno) {
                $cursor = strtotime($fecha . ' ' . $turno['hora_inicio']);
                $fin_t  = strtotime($fecha . ' ' . $turno['hora_fin']);

                while ($cursor < $fin_t) {
                    $hhmm = date('H:i', $cursor);
                    $hhmms = date('H:i:s', $cursor);
                    $cursor_fin = $cursor + ($duracion * 60);

                    // Saltar si está ocupado
                    if (in_array($hhmms, $ocupados)) {
                        $cursor = $cursor_fin;
                        continue;
                    }

                    // Saltar si cae en un bloqueo
                    $bloqueado = false;
                    foreach ($bloqueos as $blq) {
                        $b_ini = strtotime($blq['inicio']);
                        $b_fin = strtotime($blq['fin']);
                        if ($cursor >= $b_ini && $cursor < $b_fin) { $bloqueado = true; break; }
                    }
                    if ($bloqueado) { $cursor = $cursor_fin; continue; }

                    $slots[] = $hhmm;
                    $cursor  = $cursor_fin;
                }
            }

            return $slots;
        } catch (PDOException $e) {
            error_log("Error en ObtenerHorariosDisponiblesM: " . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    // CRON: MARCAR AUSENTES AUTOMÁTICO
    // =========================================================================

    public function MarcarAusentesAutomaticoM(): int {
        $pdo = $this->pdo;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT id, estado FROM citas
                 WHERE estado IN ('Pendiente','En Espera') AND inicio < NOW()
                 FOR UPDATE"
            );
            $stmt->execute();
            $pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($pendientes)) { $pdo->commit(); return 0; }

            $upd = $pdo->prepare(
                "UPDATE citas SET estado = 'Ausente' WHERE id = :id AND estado IN ('Pendiente','En Espera')"
            );
            $log = $pdo->prepare(
                "INSERT INTO historial_cambios_citas
                     (id_cita, fecha_cambio, campo_modificado, valor_anterior, valor_nuevo, usuario_modifico, id_usuario, rol_usuario)
                 VALUES (:id_cita, NOW(), 'estado', :anterior, 'Ausente', 'Sistema', 0, 'Sistema')"
            );

            $total = 0;
            foreach ($pendientes as $cita) {
                $upd->execute([':id' => (int)$cita['id']]);
                if ($upd->rowCount() > 0) {
                    $log->execute([':id_cita' => (int)$cita['id'], ':anterior' => $cita['estado']]);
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
    // AUDITORÍA
    // =========================================================================

    public function RegistrarCambiosCita(
        int $id_cita, string $campo, string $valor_anterior, string $valor_nuevo,
        string $usuario, int $id_usuario, string $rol_usuario
    ): void {
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO historial_cambios_citas
                     (id_cita, fecha_cambio, campo_modificado, valor_anterior, valor_nuevo, usuario_modifico, id_usuario, rol_usuario)
                 VALUES (:id_cita, NOW(), :campo, :anterior, :nuevo, :usuario, :id_usuario, :rol)"
            );
            $stmt->execute([
                ':id_cita'   => $id_cita,
                ':campo'     => $campo,
                ':anterior'  => $valor_anterior,
                ':nuevo'     => $valor_nuevo,
                ':usuario'   => $usuario,
                ':id_usuario'=> $id_usuario,
                ':rol'       => $rol_usuario,
            ]);
        } catch (PDOException $e) {
            error_log("Error en RegistrarCambiosCita: " . $e->getMessage());
        }
    }

    // =========================================================================
    // PAGOS / COBERTURA
    // =========================================================================

    public function ObtenerIdsPagoCitaM(string $tabla, int $id): array|false {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id_tipo_pago, id_cobertura_aplicada FROM {$tabla} WHERE id = :id LIMIT 1"
            );
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerIdsPagoCitaM: " . $e->getMessage());
            return false;
        }
    }

  public function ObtenerNombreCoberturaCitaM(?int $id_cobertura, ?int $id_tipo_pago): string {
        // Como paciente_cobertura ya no existe, usamos directamente el id_tipo_pago
        if ($id_tipo_pago) {
            try {
                $stmt = $this->pdo->prepare("SELECT nombre FROM obras_sociales WHERE id = :id LIMIT 1");
                $stmt->execute([':id' => $id_tipo_pago]);
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($r) return $r['nombre'];
            } catch (PDOException $e) { /* fallback */ }
        }
        return 'Particular';
    }

    // =========================================================================
    // MÉTODOS ESTÁTICOS DE DOCUMENTOS (compatibilidad)
    // =========================================================================

    public static function mdlObtenerDocumentoPorUuid(string $tabla, string $tipo, string $uuid): array|false {
        $colUuid  = ($tipo === 'certificado') ? 'certificado_uuid'        : 'receta_uuid';
        $colTexto = ($tipo === 'certificado') ? 'certificado_texto_final' : 'receta_texto_final';
        $stmt = ConexionBD::getInstancia()->prepare(
            "SELECT {$colTexto} AS contenido FROM {$tabla} WHERE {$colUuid} = :uuid LIMIT 1"
        );
        $stmt->execute([':uuid' => $uuid]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function mdlVerificarDocumentoPorUuid(string $uuid): array|false {
        $stmt = ConexionBD::getInstancia()->prepare(
            "(SELECT certificado_texto_final AS contenido, 'Certificado Médico' AS tipo_doc FROM citas WHERE certificado_uuid = :u1)
             UNION
             (SELECT receta_texto_final AS contenido, 'Receta Médica' AS tipo_doc FROM citas WHERE receta_uuid = :u2)"
        );
        $stmt->execute([':u1' => $uuid, ':u2' => $uuid]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function ObtenerCitaPorIdM(string $tabla, int $id): array|false {
        $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM {$tabla} WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // =========================================================================
    // MEDICAMENTOS Y TRATAMIENTOS (sin cambios estructurales)
    // =========================================================================

    public function AsociarMedicamentosFlexibleM(int $id_cita, array $items): void {
        if (empty($items)) return;
        try {
            $this->pdo->prepare("DELETE FROM cita_medicamento WHERE id_cita = :id")->execute([':id' => $id_cita]);
            $ins = $this->pdo->prepare(
                "INSERT INTO cita_medicamento (id_cita, id_presentacion, dosis, frecuencia, instrucciones)
                 VALUES (:id_cita, :id_pres, :dosis, :freq, :instr)"
            );
            foreach ($items as $item) {
                $ins->execute([
                    ':id_cita' => $id_cita,
                    ':id_pres' => $this->nullify($item['id_presentacion'] ?? null),
                    ':dosis'   => $item['dosis']        ?? '',
                    ':freq'    => $item['frecuencia']   ?? '',
                    ':instr'   => $item['instrucciones'] ?? '',
                ]);
            }
        } catch (PDOException $e) {
            error_log("Error en AsociarMedicamentosFlexibleM: " . $e->getMessage());
        }
    }

    public function AsociarTratamientosACita(int $id_cita, array $tratamientos): void {
        if (empty($tratamientos)) return;
        try {
            $this->pdo->prepare("DELETE FROM cita_tratamiento WHERE id_cita = :id")->execute([':id' => $id_cita]);
            $ins = $this->pdo->prepare(
                "INSERT IGNORE INTO cita_tratamiento (id_cita, id_tratamiento) VALUES (:id_cita, :id_trat)"
            );
            foreach ($tratamientos as $id_trat) {
                if ((int)$id_trat > 0) $ins->execute([':id_cita' => $id_cita, ':id_trat' => (int)$id_trat]);
            }
        } catch (PDOException $e) {
            error_log("Error en AsociarTratamientosACita: " . $e->getMessage());
        }
    }

    // =========================================================================
    // BÚSQUEDA / HISTORIAL
    // =========================================================================

 public function BuscarEnHistorialM(array $filtros, ?string $rol, ?int $id_usuario, ?int $id_consultorio): array {
        try {
            // Seleccionamos los nombres exactos que tu HTML espera (nyaP, doctor_atendio, etc.)
            $sql = "SELECT c.id, c.inicio, c.fin, c.estado, c.motivo, c.observaciones, c.id_paciente,
                           c.receta_json, c.receta_uuid, c.certificado_uuid,
                           CONCAT(p.apellido, ', ', p.nombre) AS nyaP,
                           CONCAT(d.nombre, ' ', d.apellido) AS doctor_atendio,
                           co.nombre AS nombre_consultorio,
                           (SELECT GROUP_CONCAT(t.nombre SEPARATOR ', ')
                            FROM cita_tratamiento ct
                            JOIN tratamientos t ON ct.id_tratamiento = t.id
                            WHERE ct.id_cita = c.id) AS tratamientos_aplicados
                    FROM citas c
                    LEFT JOIN pacientes    p  ON p.id  = c.id_paciente
                    LEFT JOIN doctores     d  ON d.id  = c.id_doctor
                    LEFT JOIN consultorios co ON co.id = c.id_consultorio
                    WHERE 1=1";
            $params = [];

            if ($rol === 'Secretario' && $id_consultorio) {
                $sql .= " AND c.id_consultorio = :id_con";
                $params[':id_con'] = $id_consultorio;
            }
            if ($rol === 'Doctor' && $id_usuario) {
                $sql .= " AND c.id_doctor = :id_doc";
                $params[':id_doc'] = $id_usuario;
            }

            // --- CORRECCIÓN EXACTA DEL BUSCADOR POR DNI ---
            if (!empty($filtros['palabra_clave'])) {
                $sql .= " AND (p.numero_documento LIKE :dni 
                            OR p.nombre LIKE :nom 
                            OR p.apellido LIKE :ape)";
                
                $palabra = trim($filtros['palabra_clave']);
                
                // LIKE '4%' -> Busca los DNI que EMPIEZAN con lo escrito
                $params[':dni'] = $palabra . '%'; 
                
                // Para nombre y apellido buscamos en cualquier parte de la palabra
                $params[':nom'] = '%' . $palabra . '%';
                $params[':ape'] = '%' . $palabra . '%';
            }

            if (!empty($filtros['estado'])) {
                $sql .= " AND c.estado = :estado";
                $params[':estado'] = $filtros['estado'];
            }
            if (!empty($filtros['start'])) {
                $sql .= " AND DATE(c.inicio) >= :start";
                $params[':start'] = $filtros['start'];
            }
            if (!empty($filtros['end'])) {
                $sql .= " AND DATE(c.inicio) <= :end";
                $params[':end'] = $filtros['end'];
            }
            if (!empty($filtros['id_tratamiento'])) {
                $sql .= " AND EXISTS (
                            SELECT 1 FROM cita_tratamiento ctx 
                            WHERE ctx.id_cita = c.id AND ctx.id_tratamiento = :id_trat
                          )";
                $params[':id_trat'] = $filtros['id_tratamiento'];
            }

            $sql .= " ORDER BY c.inicio DESC LIMIT 500";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en BuscarEnHistorialM: " . $e->getMessage());
            return [];
        }
    }

    public static function citasSolapadas(int $id_doctor, string $inicio, string $fin): array {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT id, inicio, fin, id_paciente FROM citas
                 WHERE id_doctor = :id AND estado IN ('Pendiente','Confirmada','En Espera','En Curso')
                   AND inicio < :fin AND (fin IS NULL OR fin > :inicio)"
            );
            $stmt->execute([':id' => $id_doctor, ':inicio' => $inicio, ':fin' => $fin]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en citasSolapadas: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerNombrePaciente(int $id_paciente): string {
        try {
            $stmt = $this->pdo->prepare("SELECT CONCAT(nombre, ' ', apellido) AS nombre FROM pacientes WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id_paciente]);
            return $stmt->fetchColumn() ?: '';
        } catch (PDOException $e) {
            return '';
        }
    }
}
