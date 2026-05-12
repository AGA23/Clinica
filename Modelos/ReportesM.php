
<?php

require_once "ConexionBD.php";

class ReportesM {

    private static function getDuracionRealSQL($alias = 'c') {
        return "CASE 
                    WHEN $alias.hora_atencion IS NOT NULL AND $alias.hora_fin_real IS NOT NULL 
                    THEN TIMESTAMPDIFF(MINUTE, $alias.hora_atencion, $alias.hora_fin_real)
                    ELSE TIMESTAMPDIFF(MINUTE, $alias.inicio, $alias.fin)
                END";
    }

    private static function rangoFechaSQL($alias = 'c') {
        return "$alias.inicio >= :desde AND $alias.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)";
    }

    public static function WidgetsPorConsultorioSeleccion($desde, $hasta, $id_consultorio = null) {
        try {
            $duracion = self::getDuracionRealSQL('c');

            $sql = "SELECT 
                        COUNT(c.id) as total_citas,
                        SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) as citas_completadas,
                        SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) as citas_canceladas,
                        SUM(CASE WHEN c.estado = 'Cancelada' THEN $duracion ELSE 0 END) as minutos_cancelados
                    FROM citas c
                    WHERE " . self::rangoFechaSQL('c');

            $params = [':desde' => $desde, ':hasta' => $hasta];

            if ($id_consultorio !== null) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $data['total_citas'] = (int)($data['total_citas'] ?? 0);
            $data['citas_completadas'] = (int)($data['citas_completadas'] ?? 0);
            $data['citas_canceladas'] = (int)($data['citas_canceladas'] ?? 0);
            $data['minutos_cancelados'] = (int)($data['minutos_cancelados'] ?? 0);

            $data['tasa_cancelacion'] = ($data['total_citas'] > 0) 
                ? round(($data['citas_canceladas'] / $data['total_citas']) * 100, 2) 
                : 0;

            return $data;

        } catch (PDOException $e) {
            error_log("WidgetsPorConsultorioSeleccion: " . $e->getMessage());
            return [
                'total_citas' => 0,
                'citas_completadas' => 0,
                'citas_canceladas' => 0,
                'tasa_cancelacion' => 0,
                'minutos_cancelados' => 0
            ];
        }
    }

    public static function FlujoPacientesPorPeriodo($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT 
                        DATE_FORMAT(c.inicio, '%Y-%m') as mes, 
                        COUNT(DISTINCT c.id_paciente) as total
                    FROM citas c
                    WHERE c.estado = 'Completada' 
                    AND DATE(c.inicio) >= :desde 
                    AND DATE(c.inicio) <= :hasta";

            $params = [':desde' => $desde, ':hasta' => $hasta];

            if ($id_consultorio !== null) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }

            $sql .= " GROUP BY mes ORDER BY mes ASC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        } catch (PDOException $e) {
            error_log("FlujoPacientesPorPeriodo: " . $e->getMessage());
            return [];
        }
    }

    public static function PacientesNuevosVsRecurrentes($desde, $hasta, $id_consultorio = null) {
        try {
            $pdo = ConexionBD::getInstancia();
            
            $sqlPacientes = "SELECT DISTINCT id_paciente 
                             FROM citas 
                             WHERE estado = 'Completada' 
                             AND DATE(inicio) >= :desde 
                             AND DATE(inicio) <= :hasta";
            
            $params = [':desde' => $desde, ':hasta' => $hasta];
            
            if (!empty($id_consultorio)) {
                $sqlPacientes .= " AND id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }
            
            $stmt = $pdo->prepare($sqlPacientes);
            $stmt->execute($params);
            $pacientes_del_mes = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (empty($pacientes_del_mes)) {
                return ['nuevos' => 0, 'recurrentes' => 0];
            }
            
            $inQuery = implode(',', array_map('intval', $pacientes_del_mes));
            
            $sqlPrimeraCita = "SELECT id_paciente, MIN(DATE(inicio)) as primera_fecha 
                               FROM citas 
                               WHERE estado = 'Completada' 
                               AND id_paciente IN ($inQuery) 
                               GROUP BY id_paciente";
            
            $stmtPrimera = $pdo->query($sqlPrimeraCita);
            $historial = $stmtPrimera->fetchAll(PDO::FETCH_ASSOC);
            
            $nuevos = 0;
            $recurrentes = 0;
            
            foreach ($historial as $row) {
                if ($row['primera_fecha'] >= $desde) {
                    $nuevos++;
                } else {
                    $recurrentes++;
                }
            }
            
            return [
                'nuevos' => $nuevos,
                'recurrentes' => $recurrentes
            ];

        } catch (PDOException $e) {
            error_log("PacientesNuevosVsRecurrentes: " . $e->getMessage());
            return ['nuevos' => 0, 'recurrentes' => 0];
        }
    }

   public static function DetallePacientesNuevosVsRecurrentes($desde, $hasta, $tipo, $id_consultorio = null) {
    try {

        $pdo = ConexionBD::getInstancia();

        // ===============================
        // 1. PACIENTES QUE VINIERON EN EL PERIODO
        // ===============================
        $sqlPacientes = "
            SELECT DISTINCT c.id_paciente
            FROM citas c
            WHERE c.estado = 'Completada'
            AND c.inicio >= :desde
            AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)
        ";

        $params = [
            ':desde' => $desde,
            ':hasta' => $hasta
        ];

        if (!empty($id_consultorio)) {
            $sqlPacientes .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }

        $stmt = $pdo->prepare($sqlPacientes);
        $stmt->execute($params);

        $pacientes_del_periodo = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($pacientes_del_periodo)) {
            return [];
        }

        // ===============================
        // 2. BUSCAR PRIMERA CITA HISTÓRICA
        // ===============================
        $inQuery = implode(',', array_map('intval', $pacientes_del_periodo));

        $sqlPrimera = "
            SELECT 
                c.id_paciente,
                MIN(DATE(c.inicio)) as primera_fecha
            FROM citas c
            WHERE c.estado = 'Completada'
            AND c.id_paciente IN ($inQuery)
            GROUP BY c.id_paciente
        ";

        $stmtPrimera = $pdo->query($sqlPrimera);

        $historial = $stmtPrimera->fetchAll(PDO::FETCH_ASSOC);

        // ===============================
        // 3. FILTRAR NUEVOS / RECURRENTES
        // ===============================
        $pacientes_filtrados = [];

        foreach ($historial as $row) {

            $esNuevo = ($row['primera_fecha'] >= $desde);

            if ($tipo === 'nuevos' && $esNuevo) {
                $pacientes_filtrados[] = (int)$row['id_paciente'];
            }

            if ($tipo === 'recurrentes' && !$esNuevo) {
                $pacientes_filtrados[] = (int)$row['id_paciente'];
            }
        }

        if (empty($pacientes_filtrados)) {
            return [];
        }

        // ===============================
        // 4. OBTENER DETALLE REAL
        // ===============================
        $inDetalle = implode(',', $pacientes_filtrados);

        $sqlDetalle = "
            SELECT 
                p.id,
                p.nombre,
                p.apellido,
                p.numero_documento,

                COALESCE(os.nombre, 'Sin cobertura') as cobertura,

                COUNT(c.id) as total_citas,

                COALESCE(SUM(
                    CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END
                ),0) as completadas,

                COALESCE(SUM(
                    CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END
                ),0) as canceladas,

                COALESCE(SUM(
                    CASE WHEN c.estado = 'Ausente' THEN 1 ELSE 0 END
                ),0) as ausentes

            FROM pacientes p

            LEFT JOIN obras_sociales os 
                ON os.id = p.id_obra_social

            LEFT JOIN citas c 
                ON c.id_paciente = p.id
                AND c.inicio >= :desde2
                AND c.inicio < DATE_ADD(:hasta2, INTERVAL 1 DAY)
        ";

        if (!empty($id_consultorio)) {
            $sqlDetalle .= " AND c.id_consultorio = :id_consultorio2";
        }

        $sqlDetalle .= "
            WHERE p.id IN ($inDetalle)

            GROUP BY 
                p.id,
                p.nombre,
                p.apellido,
                p.numero_documento,
                os.nombre

            ORDER BY completadas DESC, total_citas DESC
        ";

        $paramsDetalle = [
            ':desde2' => $desde,
            ':hasta2' => $hasta
        ];

        if (!empty($id_consultorio)) {
            $paramsDetalle[':id_consultorio2'] = $id_consultorio;
        }

        $stmtDetalle = $pdo->prepare($sqlDetalle);
        $stmtDetalle->execute($paramsDetalle);

        return $stmtDetalle->fetchAll(PDO::FETCH_ASSOC) ?: [];

    } catch (PDOException $e) {

        error_log("DetallePacientesNuevosVsRecurrentes: " . $e->getMessage());

        return [];
    }
}

    public static function AnalisisDetalladoPacientes($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT 
                        p.id as id_paciente,
                        CONCAT(p.nombre, ' ', p.apellido) as paciente,
                        COUNT(c.id) as total_citas,
                        SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) as visitas_completadas,
                        SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) as citas_canceladas,
                        IF(COUNT(c.id) > 0, 
                            (SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) / COUNT(c.id)) * 100, 
                        0) as tasa_cancelacion,
                        (SELECT t.nombre 
                         FROM cita_tratamiento ct 
                         JOIN tratamientos t ON ct.id_tratamiento = t.id 
                         WHERE ct.id_cita IN (
                             SELECT id FROM citas 
                             WHERE id_paciente = p.id 
                             AND inicio >= :desde_sub AND inicio < DATE_ADD(:hasta_sub, INTERVAL 1 DAY)
                         )
                         GROUP BY ct.id_tratamiento 
                         ORDER BY COUNT(*) DESC 
                         LIMIT 1) as tratamiento_frecuente
                    FROM pacientes p
                    JOIN citas c ON p.id = c.id_paciente
                    WHERE " . self::rangoFechaSQL('c');

            $params = [
                ':desde' => $desde,
                ':hasta' => $hasta,
                ':desde_sub' => $desde,
                ':hasta_sub' => $hasta
            ];

            if ($id_consultorio !== null) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }

            $sql .= " GROUP BY p.id ORDER BY visitas_completadas DESC, tasa_cancelacion ASC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        } catch (PDOException $e) {
            error_log("AnalisisDetalladoPacientes: " . $e->getMessage());
            return [];
        }
    }

    public static function RankingPacientes($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT 
                        p.id,
                        p.nombre,
                        p.apellido,
                        p.numero_documento,
                        os.nombre as cobertura,
                        COUNT(c.id) as total_citas,
                        COALESCE(SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END),0) as completadas,
                        COALESCE(SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END),0) as canceladas,
                        COALESCE(SUM(CASE WHEN c.estado = 'Ausente' THEN 1 ELSE 0 END),0) as ausentes
                    FROM pacientes p
                    LEFT JOIN citas c 
                        ON c.id_paciente = p.id
                        AND c.inicio >= :desde
                        AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)";

            if (!empty($id_consultorio)) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
            }

            $sql .= " LEFT JOIN obras_sociales os 
                        ON p.id_obra_social = os.id
                      GROUP BY p.id
                      HAVING total_citas > 0";

            $params = [
                ':desde' => $desde,
                ':hasta' => $hasta
            ];

            if (!empty($id_consultorio)) {
                $params[':id_consultorio'] = $id_consultorio;
            }

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);

            $data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($data as &$row) {
                $total       = (int)$row['total_citas'];
                $completadas = (int)$row['completadas'];
                $canceladas  = (int)$row['canceladas'];
                $ausentes    = (int)$row['ausentes'];

                $row['total_citas'] = $total;
                $row['completadas'] = $completadas;
                $row['canceladas']  = $canceladas;
                $row['ausentes']    = $ausentes;

                $row['tasa_asistencia'] = $total > 0
                    ? round(($completadas / $total) * 100, 1)
                    : 0;

                $row['tasa_ausencia'] = $total > 0
                    ? round(($ausentes / $total) * 100, 1)
                    : 0;

                $row['tasa_cancelacion'] = $total > 0
                    ? round(($canceladas / $total) * 100, 1)
                    : 0;
            }

            usort($data, function($a, $b){
                return $b['tasa_asistencia'] <=> $a['tasa_asistencia'];
            });

            return $data;

        } catch (PDOException $e) {
            error_log("RankingPacientes: " . $e->getMessage());
            return [];
        }
    }

    public static function AnalisisDetalladoTratamientos($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT 
                        t.nombre as tratamiento,
                        COUNT(ct.id_tratamiento) as cantidad_usos,
                        (SELECT CONCAT(d.nombre, ' ', d.apellido) 
                         FROM citas c_sub
                         JOIN doctores d ON c_sub.id_doctor = d.id
                         JOIN cita_tratamiento ct_sub ON c_sub.id = ct_sub.id_cita
                         WHERE ct_sub.id_tratamiento = t.id 
                         AND c_sub.inicio >= :desde_sub AND c_sub.inicio < DATE_ADD(:hasta_sub, INTERVAL 1 DAY)
                         GROUP BY c_sub.id_doctor
                         ORDER BY COUNT(*) DESC
                         LIMIT 1) as doctor_principal
                    FROM tratamientos t
                    JOIN cita_tratamiento ct ON t.id = ct.id_tratamiento
                    JOIN citas c ON ct.id_cita = c.id
                    WHERE " . self::rangoFechaSQL('c');

            $params = [
                ':desde' => $desde,
                ':hasta' => $hasta,
                ':desde_sub' => $desde,
                ':hasta_sub' => $hasta
            ];

            if ($id_consultorio !== null) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }

            $sql .= " GROUP BY t.id, t.nombre ORDER BY cantidad_usos DESC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        } catch (PDOException $e) {
            error_log("AnalisisDetalladoTratamientos: " . $e->getMessage());
            return [];
        }
    }

    public static function HorariosConMasCancelaciones($desde, $hasta, $id_consultorio = null) {
        try {
            $duracion = self::getDuracionRealSQL('c');

            $sql = "SELECT 
                        HOUR(c.inicio) as hora, 
                        COUNT(*) as total,
                        SUM($duracion) as minutos_perdidos
                    FROM citas c
                    WHERE c.estado = 'Cancelada' 
                    AND " . self::rangoFechaSQL('c');

            $params = [':desde' => $desde, ':hasta' => $hasta];

            if ($id_consultorio !== null) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }

            $sql .= " GROUP BY hora ORDER BY total DESC LIMIT 5";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        } catch (PDOException $e) {
            error_log("HorariosConMasCancelaciones: " . $e->getMessage());
            return [];
        }
    }

    public static function ImpactoBloqueosPorDoctor($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT 
                        d.id,
                        CONCAT(d.nombre, ' ', d.apellido) as doctor,
                        COALESCE(SUM(TIMESTAMPDIFF(MINUTE, b.inicio, b.fin)), 0) as minutos_bloqueados,
                        COALESCE((
                            SELECT 
                                SUM(TIMESTAMPDIFF(MINUTE, h.hora_inicio, h.hora_fin)) 
                                * (DATEDIFF(:hasta, :desde) + 1) / 7
                            FROM horarios_doctores h
                            WHERE h.id_doctor = d.id
                        ), 0) as minutos_teoricos
                    FROM doctores d
                    LEFT JOIN bloqueos_doctor b 
                        ON b.id_doctor = d.id
                        AND b.inicio >= :desde AND b.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)
                    WHERE 1=1";

            $params = [
                ':desde' => $desde,
                ':hasta' => $hasta
            ];

            if ($id_consultorio !== null) {
                $sql .= " AND d.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }

            $sql .= " GROUP BY d.id";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);

            $data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($data as &$row) {
                $trabajado = (int)$row['minutos_trabajados'];
                $cancelado = (int)$row['minutos_cancelados'];

                $total = $trabajado + $cancelado;

                $row['eficiencia'] = ($total > 0)
                    ? round(($trabajado / $total) * 100, 2)
                    : 0;

                $row['minutos_trabajados'] = (int)$row['minutos_trabajados'];
                $row['minutos_cancelados'] = (int)$row['minutos_cancelados'];
                $row['id'] = (int)$row['id'];
            }

            usort($data, fn($a, $b) => $b['porcentaje_bloqueado'] <=> $a['porcentaje_bloqueado']);

            return array_slice($data, 0, 5);

        } catch (PDOException $e) {
            error_log("ImpactoBloqueosPorDoctor: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerListaConsultorios() {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT id, nombre FROM consultorios ORDER BY nombre ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("ObtenerListaConsultorios: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerPerfilAnaliticoPaciente($id_paciente, $desde, $hasta) {
        $pdo = ConexionBD::getInstancia();
        $perfil = [];

        try {
            $stmt_paciente = $pdo->prepare("SELECT id, CONCAT(nombre, ' ', apellido) as nyaP, correo, telefono FROM pacientes WHERE id = :id");
            $stmt_paciente->execute([':id' => $id_paciente]);
            $perfil['info_basica'] = $stmt_paciente->fetch(PDO::FETCH_ASSOC);

            if (!$perfil['info_basica']) return false;

            $stmt_resumen = $pdo->prepare("SELECT COUNT(*) as total_citas, SUM(CASE WHEN estado = 'Completada' THEN 1 ELSE 0 END) as completadas, SUM(CASE WHEN estado = 'Cancelada' THEN 1 ELSE 0 END) as canceladas FROM citas WHERE id_paciente = :id AND inicio >= :desde AND inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)");
            $stmt_resumen->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['resumen_actividad'] = $stmt_resumen->fetch(PDO::FETCH_ASSOC) ?: [];

            $stmt_doctores = $pdo->prepare("SELECT CONCAT(d.nombre, ' ', d.apellido) as doctor, COUNT(*) as total FROM citas c JOIN doctores d ON c.id_doctor = d.id WHERE c.id_paciente = :id AND c.estado = 'Completada' AND c.inicio >= :desde AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY) GROUP BY c.id_doctor ORDER BY total DESC");
            $stmt_doctores->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['doctores_frecuentes'] = $stmt_doctores->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $stmt_tratamientos = $pdo->prepare("SELECT t.nombre as tratamiento, COUNT(*) as total FROM cita_tratamiento ct JOIN tratamientos t ON ct.id_tratamiento = t.id JOIN citas c ON ct.id_cita = c.id WHERE c.id_paciente = :id AND c.estado = 'Completada' AND c.inicio >= :desde AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY) GROUP BY ct.id_tratamiento ORDER BY total DESC");
            $stmt_tratamientos->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['tratamientos_frecuentes'] = $stmt_tratamientos->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $stmt_historial = $pdo->prepare("SELECT DATE(inicio) as fecha, motivo, c.estado, CONCAT(d.nombre, ' ', d.apellido) as doctor FROM citas c JOIN doctores d ON c.id_doctor = d.id WHERE c.id_paciente = :id AND c.inicio >= :desde AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY) ORDER BY inicio DESC");
            $stmt_historial->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['historial_reciente'] = $stmt_historial->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return $perfil;

        } catch (PDOException $e) {
            error_log("PerfilPaciente: " . $e->getMessage());
            return false;
        }
    }

    public static function ObtenerReportesMensualesGuardados($anio) {
        try {
            $sql = "SELECT * FROM reportes_mensuales 
                    WHERE anio = :anio 
                    ORDER BY mes DESC, nombre_consultorio ASC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':anio' => $anio]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        } catch (PDOException $e) {
            error_log("ReportesMensuales: " . $e->getMessage());
            return [];
        }
    }

    public static function GenerarReporteMensual($anio, $mes) {
        try {
            $pdo = ConexionBD::getInstancia()->prepare("
                SELECT 
                    c.id_consultorio,
                    co.nombre AS nombre_consultorio,
                    SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) AS citas_completadas,
                    SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) AS citas_canceladas,
                    COUNT(*) AS total_citas
                FROM citas c
                INNER JOIN consultorios co ON c.id_consultorio = co.id
                WHERE YEAR(c.inicio) = :anio AND MONTH(c.inicio) = :mes
                GROUP BY c.id_consultorio, co.nombre
            ");

            $pdo->execute([':anio' => $anio, ':mes' => $mes]);
            $resultados = $pdo->fetchAll(PDO::FETCH_ASSOC) ?: [];

            if (!$resultados) return [];

            $insert_stmt = ConexionBD::getInstancia()->prepare("
                INSERT INTO reportes_mensuales 
                (anio, mes, id_consultorio, nombre_consultorio, citas_completadas, citas_canceladas, total_citas)
                VALUES (:anio, :mes, :id_consultorio, :nombre, :completadas, :canceladas, :total)
                ON DUPLICATE KEY UPDATE
                    citas_completadas = VALUES(citas_completadas),
                    citas_canceladas = VALUES(citas_canceladas),
                    total_citas = VALUES(total_citas)
            ");

            foreach ($resultados as $fila) {
                $insert_stmt->execute([
                    ':anio' => $anio,
                    ':mes' => $mes,
                    ':id_consultorio' => $fila['id_consultorio'],
                    ':nombre' => $fila['nombre_consultorio'],
                    ':completadas' => $fila['citas_completadas'],
                    ':canceladas' => $fila['citas_canceladas'],
                    ':total' => $fila['total_citas']
                ]);
            }

            return $resultados;

        } catch (PDOException $e) {
            error_log("GenerarReporteMensual: " . $e->getMessage());
            return false;
        }
    }

    public static function EficienciaDoctores($desde, $hasta, $id_consultorio = null) {
        try {
            $duracion = "
            TIMESTAMPDIFF(
                MINUTE, 
                c.inicio, 
                COALESCE(c.hora_fin_real, c.fin)
            )";

            $sql = "SELECT 
                        d.id,
                        CONCAT(d.nombre, ' ', d.apellido) as doctor,
                        cns.nombre as consultorio,
                        COALESCE(SUM(CASE 
                            WHEN c.estado = 'Completada' 
                            AND COALESCE(c.hora_fin_real, c.fin) IS NOT NULL
                            THEN $duracion 
                            ELSE 0 END),0) as minutes_ocupados,
                        COALESCE(SUM(CASE 
                            WHEN c.estado = 'Cancelada' 
                            AND COALESCE(c.hora_fin_real, c.fin) IS NOT NULL
                            THEN $duracion 
                            ELSE 0 END),0) as minutos_cancelados,
                        COALESCE((
                            SELECT SUM(TIMESTAMPDIFF(MINUTE, hd.hora_inicio, hd.hora_fin))
                            FROM horarios_doctores hd
                            WHERE hd.id_doctor = d.id
                        ), 0) as minutos_base
                    FROM doctores d
                    LEFT JOIN citas c 
                        ON c.id_doctor = d.id
                        AND c.inicio >= :desde 
                        AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)
                    LEFT JOIN consultorios cns 
                        ON d.id_consultorio = cns.id
                    WHERE 1=1";

            $params = [
                ':desde' => $desde,
                ':hasta' => $hasta
            ];

            if (!empty($id_consultorio)) {
                $sql .= " AND d.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }

            $sql .= " GROUP BY d.id";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);

            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($resultados as &$row) {
                $base = (int)$row['minutos_base'];
                $ocupado = (int)$row['minutes_ocupados'];

                $disponible = max(1, $base);

                $row['minutos_disponibles'] = $disponible;
                $row['eficiencia'] = round(($ocupado / $disponible) * 100, 2);
            }

            usort($resultados, fn($a, $b) => $b['eficiencia'] <=> $a['eficiencia']);

            return $resultados;

        } catch (PDOException $e) {
            error_log("EficienciaDoctores: " . $e->getMessage());
            return [];
        }
    }

    public static function EficienciaConsultorios($desde, $hasta, $id_consultorio = null) {
        try {
            $duracion = "TIMESTAMPDIFF(MINUTE, c.inicio, COALESCE(c.hora_fin_real, c.fin, DATE_ADD(c.inicio, INTERVAL 30 MINUTE)))";

            $sql = "SELECT 
                        co.id,
                        co.nombre,
                        COALESCE(SUM(CASE WHEN c.estado = 'Completada' THEN $duracion ELSE 0 END), 0) as minutos_trabajados,
                        COALESCE(SUM(CASE WHEN c.estado = 'Cancelada' THEN $duracion ELSE 0 END), 0) as minutos_cancelados
                    FROM consultorios co
                    LEFT JOIN citas c 
                        ON c.id_consultorio = co.id
                        AND c.inicio >= :desde
                        AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)
                        AND c.estado IN ('Completada', 'Cancelada')";

            if (!empty($id_consultorio)) {
                $sql .= " WHERE co.id = :id_consultorio";
            }

            $sql .= " GROUP BY co.id, co.nombre ORDER BY co.nombre ASC";

            $params = [
                ':desde' => $desde,
                ':hasta' => $hasta
            ];

            if (!empty($id_consultorio)) {
                $params[':id_consultorio'] = $id_consultorio;
            }

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);

            $data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($data as &$row) {
                $trabajado = (int)$row['minutos_trabajados'];
                $cancelado = (int)$row['minutos_cancelados'];
                $total = $trabajado + $cancelado;

                $row['eficiencia'] = ($total > 0) ? round(($trabajado / $total) * 100, 2) : 0;

                if ($total == 0) { $row['eficiencia'] = 0.01; } 

                $row['minutos_trabajados'] = $trabajado;
                $row['minutos_cancelados'] = $cancelado;
                $row['id'] = (int)$row['id'];
            }

            return $data;

        } catch (PDOException $e) {
            error_log("EficienciaConsultorios: " . $e->getMessage());
            return [];
        }
    }

    public static function TratamientosPorConsultorio($desde, $hasta, $id_consultorio = null, $solo_activos = false) {
        try {
            $sql = "SELECT 
                        co.id as id_consultorio,
                        co.nombre as nombre_consultorio,
                        t.id,
                        t.nombre,
                        COUNT(DISTINCT ct.id_cita) as total_pacientes,
                        COUNT(DISTINCT c.id_paciente) as cantidad_pacientes
                    FROM tratamientos t
                    LEFT JOIN cita_tratamiento ct ON ct.id_tratamiento = t.id
                    LEFT JOIN citas c ON c.id = ct.id_cita 
                        AND c.estado = 'Completada'
                        AND c.inicio >= :desde
                        AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)
                    LEFT JOIN consultorios co ON c.id_consultorio = co.id
                    WHERE 1=1";
     
            $params = [
                ':desde' => $desde,
                ':hasta' => $hasta
            ];
     
            if (!empty($id_consultorio)) {
                $sql .= " AND co.id = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }
     
            $sql .= " GROUP BY co.id, t.id, t.nombre, co.nombre 
                      ORDER BY co.nombre ASC, cantidad_pacientes DESC";
     
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
     
            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
     
            $agrupado = [];
            foreach ($resultados as $row) {
                $id_cons = $row['id_consultorio'];
                $cantidad = (int)$row['cantidad_pacientes'];

                if ($solo_activos && (empty($id_cons) || $cantidad === 0)) {
                    continue;
                }

                if (!isset($agrupado[$id_cons])) {
                    $nombre_cons = empty($id_cons) ? 'Sin Consultorio Asignado' : $row['nombre_consultorio'];
                    
                    $agrupado[$id_cons] = [
                        'id_consultorio' => $id_cons,
                        'nombre_consultorio' => $nombre_cons,
                        'tratamientos' => []
                    ];
                }
                $agrupado[$id_cons]['tratamientos'][] = [
                    'nombre' => $row['nombre'],
                    'cantidad_pacientes' => $cantidad
                ];
            }
     
            return array_values($agrupado);
     
        } catch (PDOException $e) {
            error_log("TratamientosPorConsultorio: " . $e->getMessage());
            return [];
        }
    }
     
    public static function ObtenerPerfilCompletoPaciente($id_paciente, $desde, $hasta) {
        try {
            $sql_paciente = "SELECT 
                                p.id,
                                p.foto,
                                p.nombre,
                                p.apellido,
                                p.numero_documento,
                                p.telefono,
                                p.correo as email, 
                                os.nombre as cobertura
                            FROM pacientes p
                            LEFT JOIN obras_sociales os ON p.id_obra_social = os.id
                            WHERE p.id = :id_paciente";
     
            $stmt = ConexionBD::getInstancia()->prepare($sql_paciente);
            $stmt->execute([':id_paciente' => $id_paciente]);
            $paciente = $stmt->fetch(PDO::FETCH_ASSOC);
     
            if (!$paciente) {
                return false;
            }
     
            $sql_citas = "SELECT 
                            c.id,
                            c.inicio,
                            c.fin,
                            c.estado,
                            CONCAT(d.nombre, ' ', d.apellido) as doctor,
                            co.nombre as consultorio,
                            GROUP_CONCAT(t.nombre SEPARATOR ', ') as tratamientos
                        FROM citas c
                        LEFT JOIN doctores d ON c.id_doctor = d.id
                        LEFT JOIN consultorios co ON c.id_consultorio = co.id
                        LEFT JOIN cita_tratamiento ct ON c.id = ct.id_cita
                        LEFT JOIN tratamientos t ON ct.id_tratamiento = t.id
                        WHERE c.id_paciente = :id_paciente
                        AND c.inicio >= :desde
                        AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)
                        GROUP BY c.id, c.inicio, c.fin, c.estado, d.nombre, d.apellido, co.nombre
                        ORDER BY c.inicio DESC";
     
            $params = [
                ':id_paciente' => $id_paciente,
                ':desde' => $desde,
                ':hasta' => $hasta
            ];
     
            $stmt = ConexionBD::getInstancia()->prepare($sql_citas);
            $stmt->execute($params);
            $citas = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
     
            $total_citas = count($citas);
            $completadas = array_sum(array_map(fn($c) => $c['estado'] === 'Completada' ? 1 : 0, $citas));
            $canceladas = array_sum(array_map(fn($c) => $c['estado'] === 'Cancelada' ? 1 : 0, $citas));
            $ausentes = array_sum(array_map(fn($c) => $c['estado'] === 'Ausente' ? 1 : 0, $citas));
     
            return [
                'paciente' => $paciente,
                'estadisticas' => [
                    'total_citas' => $total_citas,
                    'completadas' => $completadas,
                    'canceladas' => $canceladas,
                    'ausentes' => $ausentes,
                    'tasa_asistencia' => $total_citas > 0 ? round(($completadas / $total_citas) * 100, 2) : 0
                ],
                'citas' => $citas
            ];
     
        } catch (PDOException $e) {
            error_log("ObtenerPerfilCompletoPaciente: " . $e->getMessage());
            return false;
        }
    }
     
    public static function ObtenerPerfilCompletoDoctorReportes($id_doctor, $desde, $hasta) {
        try {
            $sql_doctor = "SELECT 
                            d.id,
                            d.nombre,
                            d.apellido,
                            d.email,
                            d.foto,
                            d.matricula_nacional,
                            d.matricula_provincial,
                            co.nombre as consultorio
                        FROM doctores d
                        LEFT JOIN consultorios co ON d.id_consultorio = co.id
                        WHERE d.id = :id_doctor";
     
            $stmt = ConexionBD::getInstancia()->prepare($sql_doctor);
            $stmt->execute([':id_doctor' => $id_doctor]);
            $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
     
            if (!$doctor) {
                return false;
            }
     
            $duracion = "TIMESTAMPDIFF(MINUTE, c.inicio, COALESCE(c.hora_fin_real, c.fin))";
            
            $sql_stats = "SELECT 
                            COUNT(c.id) as total_citas,
                            SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) as completadas,
                            SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) as canceladas,
                            SUM(CASE WHEN c.estado = 'Ausente' THEN 1 ELSE 0 END) as ausentes,
                            SUM(CASE WHEN c.estado = 'Completada' THEN $duracion ELSE 0 END) as minutos_ocupados,
                            COUNT(DISTINCT c.id_paciente) as pacientes_atendidos
                        FROM citas c
                        WHERE c.id_doctor = :id_doctor
                        AND c.inicio >= :desde
                        AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)";
     
            $stmt = ConexionBD::getInstancia()->prepare($sql_stats);
            $stmt->execute([
                ':id_doctor' => $id_doctor,
                ':desde' => $desde,
                ':hasta' => $hasta
            ]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
     
            $sql_tratamientos = "SELECT 
                                    t.nombre,
                                    COUNT(ct.id_cita) as frecuencia
                                FROM cita_tratamiento ct
                                JOIN citas c ON c.id = ct.id_cita
                                JOIN tratamientos t ON ct.id_tratamiento = t.id
                                WHERE c.id_doctor = :id_doctor
                                AND c.estado = 'Completada'
                                AND c.inicio >= :desde
                                AND c.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)
                                GROUP BY ct.id_tratamiento, t.nombre
                                ORDER BY frecuencia DESC
                                LIMIT 5";
     
            $stmt = ConexionBD::getInstancia()->prepare($sql_tratamientos);
            $stmt->execute([
                ':id_doctor' => $id_doctor,
                ':desde' => $desde,
                ':hasta' => $hasta
            ]);
            $tratamientos = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
     
            return [
                'doctor' => $doctor,
                'estadisticas' => $stats ? [
                    'total_citas' => (int)($stats['total_citas'] ?? 0),
                    'completadas' => (int)($stats['completadas'] ?? 0),
                    'canceladas' => (int)($stats['canceladas'] ?? 0),
                    'ausentes' => (int)($stats['ausentes'] ?? 0),
                    'minutos_ocupados' => (int)($stats['minutos_ocupados'] ?? 0),
                    'pacientes_atendidos' => (int)($stats['pacientes_atendidos'] ?? 0),
                    'tasa_asistencia' => $stats['total_citas'] > 0 
                        ? round(($stats['completadas'] / $stats['total_citas']) * 100, 2) 
                        : 0
                ] : [],
                'tratamientos_frecuentes' => $tratamientos
            ];
     
        } catch (PDOException $e) {
            error_log("ObtenerPerfilCompletoDoctorReportes: " . $e->getMessage());
            return false;
        }
    }

    
 
}

