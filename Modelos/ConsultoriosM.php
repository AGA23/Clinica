<?php
declare(strict_types=1);

require_once __DIR__ . '/ConexionBD.php';

class ConsultoriosM {

    const TABLA = 'consultorios';

    /** Columnas válidas para filtrar en VerConsultoriosM (evita SQL injection). */
    private const COLUMNAS_FILTRABLES = [
        'id', 'nombre', 'direccion', 'telefono', 'email', 'estado'
    ];

    /** Columnas que se exponen en listados. */
    private const COLUMNAS_LISTADO = [
        'id', 'nombre', 'direccion', 'telefono', 'email', 'estado',
        'creado_en', 'actualizado_en'
    ];

    // =========================================================================
    // LECTURA DE DATOS
    // =========================================================================

    public static function VerConsultoriosM($columna = null, $valor = null) {
        try {
            $pdo   = ConexionBD::getInstancia();
            $cols  = implode(', ', self::COLUMNAS_LISTADO);

            if ($columna === null) {
                $stmt = $pdo->prepare("SELECT $cols FROM " . self::TABLA);
                $stmt->execute();
            } else {
                if (!in_array($columna, self::COLUMNAS_FILTRABLES, true)) {
                    throw new InvalidArgumentException('Columna de filtro no permitida.');
                }
                $stmt = $pdo->prepare("SELECT $cols FROM " . self::TABLA . " WHERE $columna = :valor");
                $stmt->execute([":valor" => $valor]);
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (InvalidArgumentException $e) {
            error_log("VerConsultoriosM (filtro inválido): " . $e->getMessage());
            throw new Exception("Columna de filtro no permitida.");
        } catch (PDOException $e) {
            error_log("Error en VerConsultoriosM: " . $e->getMessage());
            throw new Exception("Error al obtener los registros de consultorios.");
        }
    }

    public static function ObtenerConsultorioPorIdM($id) {
        if (empty($id) || !is_numeric($id)) return false;
        try {
            $pdo = ConexionBD::getInstancia();

            $stmt = $pdo->prepare("SELECT id, nombre, direccion FROM " . self::TABLA . " WHERE id = :id");
            $stmt->execute([":id" => $id]);
            $consultorio = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$consultorio) return false;

            $stmtH = $pdo->prepare("SELECT dia_semana, hora_apertura, hora_cierre FROM horarios_consultorios WHERE id_consultorio = :id");
            $stmtH->execute([":id" => $id]);
            $consultorio['horarios'] = $stmtH->fetchAll(PDO::FETCH_ASSOC);

            return $consultorio;
        } catch (PDOException $e) {
            error_log("Error en ObtenerConsultorioPorIdM: " . $e->getMessage());
            return false;
        }
    }

    public static function ListarTodosLosConsultoriosM() {
        try {
            $cols = implode(', ', self::COLUMNAS_FILTRABLES);
            $sql  = "SELECT $cols FROM " . self::TABLA . " ORDER BY nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ListarTodosLosConsultoriosM: " . $e->getMessage());
            throw new Exception("Error al listar los consultorios.");
        }
    }

    public static function VerConsultorioPorId($id) {
        if (empty($id) || !is_numeric($id)) return false;
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT id, nombre, direccion, telefono, email, estado
                   FROM " . self::TABLA . " WHERE id = :id"
            );
            $stmt->execute([":id" => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en VerConsultorioPorId: " . $e->getMessage());
            throw new Exception("Error al obtener los detalles del consultorio.");
        }
    }

    public static function ObtenerDatosConsultorioM($id) {
        return self::VerConsultorioPorId($id);
    }

    // =========================================================================
    // VISTAS COMPLEJAS (DIRECTORIOS Y DASHBOARDS)
    // =========================================================================

    public static function VerConsultoriosParaAdmin($id_consultorio_sesion = null, $fecha_referencia = null) {
    try {
        $fecha      = $fecha_referencia ?: date('Y-m-d');
        $dia_semana = date('N', strtotime($fecha));

        $sql = "SELECT co.id,
                       co.nombre    AS nombre_consultorio,
                       co.direccion,
                       co.telefono,
                       co.estado    AS estado_general,
                       ec.estado    AS estado_manual,
                       ec.motivo    AS motivo_manual,
                       COALESCE(ec.estado, co.estado) AS estado_visual,
                       (SELECT CONCAT(hc.hora_apertura, '|', hc.hora_cierre)
                          FROM horarios_consultorios hc
                         WHERE hc.id_consultorio = co.id
                           AND hc.dia_semana = :dia_semana_1) AS horario_consultorio_hoy,
                       (SELECT GROUP_CONCAT(
                                   CONCAT_WS(':', CONCAT(d.nombre, ' ', d.apellido),
                                                  CONCAT_WS('-', hd.hora_inicio, hd.hora_fin))
                                   SEPARATOR ';')
                          FROM doctores d
                          JOIN doctor_consultorio dc ON d.id = dc.id_doctor
                          JOIN horarios_doctores  hd ON d.id = hd.id_doctor
                         WHERE dc.id_consultorio = co.id
                           AND dc.estado = 'Activo'
                           AND hd.dia_semana = :dia_semana_2
                           AND hd.id_consultorio = co.id) AS doctores_trabajando_hoy
                  FROM " . self::TABLA . " co
                  LEFT JOIN estados_consultorios ec
                         ON co.id = ec.id_consultorio
                        AND ec.fecha = :fecha_actual";

        $params = [
            ':dia_semana_1' => $dia_semana,
            ':dia_semana_2' => $dia_semana,
            ':fecha_actual' => $fecha,
        ];

        if (!empty($id_consultorio_sesion)) {
            $sql .= " WHERE co.id = :id_consultorio_sesion";
            $params[':id_consultorio_sesion'] = $id_consultorio_sesion;
        }

        $sql .= " GROUP BY co.id ORDER BY co.nombre ASC";

        $stmt = ConexionBD::getInstancia()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log("Error en VerConsultoriosParaAdmin: " . $e->getMessage());
        throw new Exception("Error al cargar los datos del panel de administración.");
    }
}

    public static function ObtenerInformacionCompletaConsultorios() {
        try {
            $sql = "SELECT c.id AS id_consultorio, c.nombre AS nombre_consultorio, c.direccion AS direccion_consultorio,
                           c.telefono AS telefono_consultorio, c.email AS email_consultorio,
                           COALESCE(ec.estado, c.estado) AS estado_consultorio,
                           ec.motivo AS motivo_estado,
                           d.id AS id_doctor, CONCAT(d.nombre, ' ', d.apellido) AS nombre_doctor, d.foto AS foto_doctor,
                           (SELECT GROUP_CONCAT(CONCAT(hd.dia_semana, ';', hd.hora_inicio, ';', hd.hora_fin) SEPARATOR '|')
                            FROM horarios_doctores hd WHERE hd.id_doctor = d.id AND hd.id_consultorio = c.id) AS horarios_doctor,
                           (SELECT GROUP_CONCAT(t.nombre SEPARATOR ', ')
                            FROM doctor_tratamiento dt JOIN tratamientos t ON dt.id_tratamiento = t.id WHERE dt.id_doctor = d.id) AS tratamientos_doctor
                    FROM " . self::TABLA . " c
                    LEFT JOIN estados_consultorios ec ON c.id = ec.id_consultorio AND ec.fecha = CURDATE()
                    LEFT JOIN doctor_consultorio dc ON c.id = dc.id_consultorio AND dc.estado = 'Activo'
                    LEFT JOIN doctores d ON dc.id_doctor = d.id AND d.eliminado_en IS NULL
                    ORDER BY c.nombre ASC, d.apellido ASC, d.nombre ASC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerInformacionCompletaConsultorios: " . $e->getMessage());
            throw new Exception("Error al cargar la información completa de las sedes.");
        }
    }

    public static function ObtenerDatosParaDirectorioPublico() {
        try {
            $sql = "SELECT c.id AS id_sede, c.nombre AS nombre_sede, c.direccion, c.telefono, c.email,
                    GROUP_CONCAT(DISTINCT CONCAT(hc.dia_semana, '|', hc.hora_apertura, '|', hc.hora_cierre) ORDER BY hc.dia_semana SEPARATOR ';') AS horarios_sede,
                    GROUP_CONCAT(DISTINCT CONCAT(d.id, ':', d.nombre, ' ', d.apellido, ':', hd.dia_semana, '|', hd.hora_inicio, '|', hd.hora_fin) ORDER BY d.apellido SEPARATOR ';') AS doctores_con_horarios
                    FROM " . self::TABLA . " AS c
                    LEFT JOIN horarios_consultorios AS hc ON c.id = hc.id_consultorio
                    LEFT JOIN doctor_consultorio dc ON c.id = dc.id_consultorio AND dc.estado = 'Activo'
                    LEFT JOIN doctores AS d ON dc.id_doctor = d.id AND d.eliminado_en IS NULL
                    LEFT JOIN horarios_doctores AS hd ON d.id = hd.id_doctor AND hd.id_consultorio = c.id
                    GROUP BY c.id, c.nombre, c.direccion, c.telefono, c.email
                    ORDER BY c.nombre ASC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerDatosParaDirectorioPublico: " . $e->getMessage());
            throw new Exception("Error al obtener los datos del directorio público.");
        }
    }

    // =========================================================================
    // HORARIOS
    // =========================================================================

    public static function ObtenerHorariosDeConsultorios() {
        try {
            $sql = "SELECT co.id AS id_consultorio, co.nombre AS nombre_consultorio, hc.dia_semana, hc.hora_apertura, hc.hora_cierre
                    FROM " . self::TABLA . " co JOIN horarios_consultorios hc ON co.id = hc.id_consultorio
                    ORDER BY co.nombre ASC, hc.dia_semana ASC";
            $pdo = ConexionBD::getInstancia()->prepare($sql);
            $pdo->execute();
            return $pdo->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerHorariosDeConsultorios: " . $e->getMessage());
            throw new Exception("Error al obtener los horarios de los consultorios.");
        }
    }

    public static function ObtenerHorariosParaEdicionM($id_consultorio) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT dia_semana, hora_apertura, hora_cierre FROM horarios_consultorios WHERE id_consultorio = :id"
            );
            $stmt->execute([":id" => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerHorariosParaEdicionM: " . $e->getMessage());
            throw new Exception("Error al obtener los horarios para edición.");
        }
    }

    /** FIX: era `public function` (no static). Ahora static. */
    public static function ObtenerHorarioConsultorioM(int $id_consultorio): array {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT dia_semana, hora_apertura, hora_cierre
                   FROM horarios_consultorios
                  WHERE id_consultorio = :id_consultorio
                  ORDER BY dia_semana"
            );
            $stmt->bindParam(':id_consultorio', $id_consultorio, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerHorarioConsultorioM: " . $e->getMessage());
            throw new Exception("Error al obtener el horario específico de la sede.");
        }
    }

    // =========================================================================
    // ESCRITURA (CRUD)
    // =========================================================================

    public static function CrearConsultorioM($datos) {
        try {
            $sql = "INSERT INTO " . self::TABLA . " (nombre, direccion, telefono, email)
                    VALUES (:nombre, :direccion, :telefono, :email)";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ":nombre"    => $datos["nombre"],
                ":direccion" => $datos["direccion"] ?? null,
                ":telefono"  => $datos["telefono"]  ?? null,
                ":email"     => $datos["email"]     ?? null
            ]);
        } catch (PDOException $e) {
            error_log("Error al crear consultorio: " . $e->getMessage());
            throw new Exception("Error al intentar registrar la nueva sede.");
        }
    }

    public static function ActualizarConsultorioM($datos) {
        try {
            $sql_parts = [];
            $params = ['id' => $datos['id']];

            if (isset($datos['nombre']))    { $sql_parts[] = "nombre = :nombre";       $params['nombre']    = $datos['nombre']; }
            if (isset($datos['direccion'])) { $sql_parts[] = "direccion = :direccion"; $params['direccion'] = $datos['direccion']; }
            if (isset($datos['telefono']))  { $sql_parts[] = "telefono = :telefono";   $params['telefono']  = $datos['telefono']; }
            if (isset($datos['email']))     { $sql_parts[] = "email = :email";         $params['email']     = $datos['email']; }

            if (empty($sql_parts)) return true;

            $sql = "UPDATE " . self::TABLA . " SET " . implode(', ', $sql_parts) . " WHERE id = :id";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error al actualizar consultorio: " . $e->getMessage());
            throw new Exception("Error al actualizar los datos de la sede.");
        }
    }

    public static function ActualizarHorariosM($id_consultorio, $horarios, array $sede = []) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();

            if ($sede) self::ActualizarConsultorioM($sede);
            $stmt_delete = $conexion->prepare("DELETE FROM horarios_consultorios WHERE id_consultorio = :id");
            $stmt_delete->execute([":id" => $id_consultorio]);

            $stmt_insert = $conexion->prepare(
                "INSERT INTO horarios_consultorios (id_consultorio, dia_semana, hora_apertura, hora_cierre)
                 VALUES (:id, :dia, :apertura, :cierre)"
            );

            foreach ($horarios as $dia => $h) {
                if (isset($h['activo']) && !empty($h['apertura']) && !empty($h['cierre'])) {
                    $stmt_insert->execute([
                        ":id"       => $id_consultorio,
                        ":dia"      => $dia,
                        ":apertura" => $h['apertura'],
                        ":cierre"   => $h['cierre']
                    ]);
                }
            }
            $conexion->commit();
            return true;
        } catch (Exception $e) {
            if ($conexion->inTransaction()) $conexion->rollBack();
            error_log("Error en transacción de horarios: " . $e->getMessage());
            // FIX: extracción del MESSAGE_TEXT del trigger adaptada al formato
            // real de PDOException (SQLSTATE[45000]: <>: 1644 <texto>).
            $friendly = self::extraerMensajeTrigger($e);
            throw new Exception($friendly ?? "Error al actualizar la grilla de horarios.");
        }
    }

    public static function ActualizarEstadoManualM($id_consultorio, $estado, $motivo, $id_usuario, $fecha_referencia = null) {
        try {
            $conexion = ConexionBD::getInstancia();
            $fecha = $fecha_referencia ?: date('Y-m-d');

            if (empty($estado)) {
                $stmt = $conexion->prepare("DELETE FROM estados_consultorios WHERE id_consultorio = :id AND fecha = :fecha");
                return $stmt->execute([':id' => $id_consultorio, ':fecha' => $fecha]);
            }

            $sql = "INSERT INTO estados_consultorios (id_consultorio, fecha, estado, motivo, id_usuario)
                    VALUES (:id, :fecha, :estado, :motivo, :user)
                    ON DUPLICATE KEY UPDATE
                        estado     = VALUES(estado),
                        motivo     = VALUES(motivo),
                        id_usuario = VALUES(id_usuario)";
            $stmt = $conexion->prepare($sql);
            return $stmt->execute([
                ':id'     => $id_consultorio,
                ':fecha'  => $fecha,
                ':estado' => $estado,
                ':motivo' => $motivo,
                ':user'   => $id_usuario
            ]);
        } catch (PDOException $e) {
            error_log("Error al actualizar estado manual: " . $e->getMessage());
            $friendly = self::extraerMensajeTrigger($e);
            if ($friendly !== null) {
                throw new Exception($friendly, 0, $e);
            }
            throw new Exception("Error al actualizar el estado de la sede.");
        }
    }

    public static function BorrarConsultorioM($id) {
        try {
            // FIX: bloquear el borrado si hay reportes históricos que se
            // cascadearían silenciosamente (ON DELETE CASCADE en reportes_*).
            $conexion = ConexionBD::getInstancia();

            $stmt = $conexion->prepare(
                "SELECT
                    (SELECT COUNT(*) FROM reportes_mensuales WHERE id_consultorio = :id1) AS mensuales,
                    (SELECT COUNT(*) FROM reportes_anuales   WHERE id_consultorio = :id2) AS anuales"
            );
            $stmt->execute([':id1' => $id, ':id2' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            if (((int) ($row['mensuales'] ?? 0)) > 0 || ((int) ($row['anuales'] ?? 0)) > 0) {
                throw new Exception(
                    'No se puede eliminar la sede: tiene reportes históricos asociados. ' .
                    'Inactívela en lugar de borrarla.'
                );
            }

            $stmt = $conexion->prepare("DELETE FROM " . self::TABLA . " WHERE id = :id");
            return $stmt->execute([":id" => $id]);
        } catch (PDOException $e) {
            error_log("Error al borrar consultorio: " . $e->getMessage());
            throw new Exception("No se puede eliminar la sede. Verifique que no tenga doctores, secretarios o citas asociadas.");
        }
    }

    // =========================================================================
    // RELACIONES (TRATAMIENTOS DE LA SEDE)
    // =========================================================================

    public static function ObtenerTratamientosAsignadosM($id_consultorio) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT id_tratamiento FROM consultorio_tratamiento WHERE id_consultorio = :id"
            );
            $stmt->execute([':id' => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientosAsignadosM: " . $e->getMessage());
            return [];
        }
    }

    public static function GuardarTratamientosAsignadosM($id_consultorio, $ids_tratamientos) {
        $conexion = ConexionBD::getInstancia();
        try {
            $conexion->beginTransaction();

            $stmt_delete = $conexion->prepare("DELETE FROM consultorio_tratamiento WHERE id_consultorio = :id");
            $stmt_delete->execute([':id' => $id_consultorio]);

            if (!empty($ids_tratamientos)) {
                $stmt_insert = $conexion->prepare(
                    "INSERT INTO consultorio_tratamiento (id_consultorio, id_tratamiento) VALUES (:id_con, :id_trat)"
                );
                foreach ($ids_tratamientos as $id_trat) {
                    $stmt_insert->execute([':id_con' => $id_consultorio, ':id_trat' => $id_trat]);
                }
            }
            $conexion->commit();
            return true;
        } catch (Exception $e) {
            if ($conexion->inTransaction()) $conexion->rollBack();
            error_log("Error en GuardarTratamientosAsignadosM: " . $e->getMessage());
            throw new Exception("Error al guardar los tratamientos de la sede.");
        }
    }

    // =========================================================================
    // HELPERS PRIVADOS
    // =========================================================================

    /**
     * Extrae el MESSAGE_TEXT de una excepción lanzada por un trigger con
     * SIGNAL SQLSTATE '45000'. Devuelve null si no es un error de trigger.
     *
     * Formato real de PDOException:
     *   "SQLSTATE[45000]: <<Unknown error>>: 1644 Error: <mensaje>"
     *   "SQLSTATE[45000]: <>: 1644 <mensaje>"   (MariaDB)
     */
    private static function extraerMensajeTrigger(Throwable $e): ?string
    {
        if ((string) $e->getCode() !== '45000') {
            return null;
        }
        $msg = $e->getMessage();
        // Buscar "1644 " y tomar todo lo que sigue
        if (preg_match('/1644\s+(.+)$/s', $msg, $m)) {
            $texto = trim($m[1]);
            // Quitar prefijo "Error: " si está presente
            $texto = preg_replace('/^Error:\s*/i', '', $texto);
            return $texto !== '' ? $texto : null;
        }
        return null;
    }
}