<?php


require_once "ConexionBD.php";

class ReportesM {

    // =========================================================================
    // MÉTODOS PARA EL DASHBOARD DE REPORTES EN VIVO
    // =========================================================================

    public static function WidgetsPorConsultorioSeleccion($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT 
                        COUNT(c.id) as total_citas,
                        SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) as citas_completadas,
                        SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) as citas_canceladas
                    FROM citas c
                    WHERE DATE(c.inicio) BETWEEN :desde AND :hasta";
            
            $params = [':desde' => $desde, ':hasta' => $hasta];
            if (!empty($id_consultorio)) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            $data['total_citas'] = (int)($data['total_citas'] ?? 0);
            $data['citas_completadas'] = (int)($data['citas_completadas'] ?? 0);
            $data['citas_canceladas'] = (int)($data['citas_canceladas'] ?? 0);
            $data['tasa_cancelacion'] = ($data['total_citas'] > 0) ? round(($data['citas_canceladas'] / $data['total_citas']) * 100, 2) : 0;
            
            return $data;
        } catch (PDOException $e) {
            error_log("Error en WidgetsPorConsultorioSeleccion: " . $e->getMessage());
            return ['total_citas' => 0, 'citas_completadas' => 0, 'citas_canceladas' => 0, 'tasa_cancelacion' => 0];
        }
    }

    public static function FlujoPacientesPorPeriodo($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT 
                        DATE_FORMAT(c.inicio, '%Y-%m') as mes, 
                        COUNT(DISTINCT c.id_paciente) as total
                    FROM citas c
                    WHERE c.estado = 'Completada' AND DATE(c.inicio) BETWEEN :desde AND :hasta";
            
            $params = [':desde' => $desde, ':hasta' => $hasta];
            if (!empty($id_consultorio)) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }
            $sql .= " GROUP BY mes ORDER BY mes ASC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en FlujoPacientesPorPeriodo: " . $e->getMessage());
            return [];
        }
    }

    public static function PacientesNuevosVsRecurrentes($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT
                        SUM(CASE WHEN primera_cita_paciente.fecha_primera_cita >= :desde THEN 1 ELSE 0 END) as nuevos,
                        SUM(CASE WHEN primera_cita_paciente.fecha_primera_cita < :desde THEN 1 ELSE 0 END) as recurrentes
                    FROM citas c
                    JOIN (
                        SELECT id_paciente, MIN(DATE(inicio)) as fecha_primera_cita
                        FROM citas
                        GROUP BY id_paciente
                    ) as primera_cita_paciente ON c.id_paciente = primera_cita_paciente.id_paciente
                    WHERE c.estado = 'Completada' AND DATE(c.inicio) BETWEEN :desde AND :hasta";
            
            $params = [':desde' => $desde, ':hasta' => $hasta];
            if (!empty($id_consultorio)) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'nuevos' => (int)($resultado['nuevos'] ?? 0),
                'recurrentes' => (int)($resultado['recurrentes'] ?? 0)
            ];
        } catch (PDOException $e) {
            error_log("Error en PacientesNuevosVsRecurrentes: " . $e->getMessage());
            return ['nuevos' => 0, 'recurrentes' => 0];
        }
    }

    public static function AnalisisDetalladoPacientes($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT 
                        p.id as id_paciente,
                        c.nyaP as paciente,
                        COUNT(c.id) as total_citas,
                        SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) as visitas_completadas,
                        SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) as citas_canceladas,
                        IF(COUNT(c.id) > 0, (SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) / COUNT(c.id)) * 100, 0) as tasa_cancelacion,
                        (SELECT t.nombre 
                         FROM cita_tratamiento ct 
                         JOIN tratamientos t ON ct.id_tratamiento = t.id 
                         WHERE ct.id_cita IN (SELECT id FROM citas WHERE id_paciente = p.id AND DATE(inicio) BETWEEN :desde_sub AND :hasta_sub)
                         GROUP BY ct.id_tratamiento 
                         ORDER BY COUNT(*) DESC 
                         LIMIT 1) as tratamiento_frecuente
                    FROM pacientes p
                    JOIN citas c ON p.id = c.id_paciente
                    WHERE DATE(c.inicio) BETWEEN :desde AND :hasta";
            
            $params = [':desde' => $desde, ':hasta' => $hasta, ':desde_sub' => $desde, ':hasta_sub' => $hasta];
            if (!empty($id_consultorio)) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }
            $sql .= " GROUP BY p.id ORDER BY visitas_completadas DESC, tasa_cancelacion ASC";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en AnalisisDetalladoPacientes: " . $e->getMessage());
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
                       AND DATE(c_sub.inicio) BETWEEN :desde_sub AND :hasta_sub
                     GROUP BY c_sub.id_doctor
                     ORDER BY COUNT(*) DESC
                     LIMIT 1) as doctor_principal
                FROM tratamientos t
                JOIN cita_tratamiento ct ON t.id = ct.id_tratamiento
                JOIN citas c ON ct.id_cita = c.id
                WHERE DATE(c.inicio) BETWEEN :desde AND :hasta";
        
        $params = [
            ':desde' => $desde, 
            ':hasta' => $hasta,
            ':desde_sub' => $desde, 
            ':hasta_sub' => $hasta
        ];

        if (!empty($id_consultorio)) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }

        // AGREGAMOS EL GROUP BY QUE FALTABA
        $sql .= " GROUP BY t.id, t.nombre ORDER BY cantidad_usos DESC";

        $stmt = ConexionBD::getInstancia()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en AnalisisDetalladoTratamientos: " . $e->getMessage());
        return [];
    }
}

    public static function HorariosConMasCancelaciones($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT HOUR(c.inicio) as hora, COUNT(*) as total
                    FROM citas c
                    WHERE c.estado = 'Cancelada' AND DATE(c.inicio) BETWEEN :desde AND :hasta";
            $params = [':desde' => $desde, ':hasta' => $hasta];
            if (!empty($id_consultorio)) {
                $sql .= " AND c.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }
            $sql .= " GROUP BY hora ORDER BY total DESC LIMIT 5";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en HorariosConMasCancelaciones: " . $e->getMessage());
            return [];
        }
    }

    public static function DoctoresConMasBloqueos($desde, $hasta, $id_consultorio = null) {
        try {
            $sql = "SELECT CONCAT(d.nombre, ' ', d.apellido) as doctor, COUNT(*) as total
                    FROM bloqueos_doctor b
                    JOIN doctores d ON b.id_doctor = d.id
                    WHERE DATE(b.inicio) BETWEEN :desde AND :hasta";
            
            $params = [':desde' => $desde, ':hasta' => $hasta];
            if (!empty($id_consultorio)) {
                $sql .= " AND d.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $id_consultorio;
            }
            $sql .= " GROUP BY b.id_doctor ORDER BY total DESC LIMIT 5";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en DoctoresConMasBloqueos: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerListaConsultorios() {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT id, nombre FROM consultorios ORDER BY nombre ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerListaConsultorios: " . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    // MÉTODO PARA EL PERFIL ANALÍTICO (DRILL-DOWN)
    // =========================================================================

    public static function ObtenerPerfilAnaliticoPaciente($id_paciente, $desde, $hasta) {
        $pdo = ConexionBD::getInstancia();
        $perfil = [];

        try {
            // 1. Datos básicos
            $stmt_paciente = $pdo->prepare("SELECT id, CONCAT(nombre, ' ', apellido) as nyaP, correo, telefono FROM pacientes WHERE id = :id");
            $stmt_paciente->execute([':id' => $id_paciente]);
            $perfil['info_basica'] = $stmt_paciente->fetch(PDO::FETCH_ASSOC);

            if (!$perfil['info_basica']) return false;

            // 2. Resumen
            $stmt_resumen = $pdo->prepare("SELECT COUNT(*) as total_citas, SUM(CASE WHEN estado = 'Completada' THEN 1 ELSE 0 END) as completadas, SUM(CASE WHEN estado = 'Cancelada' THEN 1 ELSE 0 END) as canceladas FROM citas WHERE id_paciente = :id AND DATE(inicio) BETWEEN :desde AND :hasta");
            $stmt_resumen->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['resumen_actividad'] = $stmt_resumen->fetch(PDO::FETCH_ASSOC);

            // 3. Doctores
            $stmt_doctores = $pdo->prepare(
                "SELECT CONCAT(d.nombre, ' ', d.apellido) as doctor, COUNT(*) as total 
                 FROM citas c JOIN doctores d ON c.id_doctor = d.id 
                 WHERE c.id_paciente = :id AND c.estado = 'Completada' AND DATE(c.inicio) BETWEEN :desde AND :hasta 
                 GROUP BY c.id_doctor ORDER BY total DESC"
            );
            $stmt_doctores->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['doctores_frecuentes'] = $stmt_doctores->fetchAll(PDO::FETCH_ASSOC);

            // 4. Tratamientos
            $stmt_tratamientos = $pdo->prepare(
                "SELECT t.nombre as tratamiento, COUNT(*) as total 
                 FROM cita_tratamiento ct JOIN tratamientos t ON ct.id_tratamiento = t.id JOIN citas c ON ct.id_cita = c.id 
                 WHERE c.id_paciente = :id AND c.estado = 'Completada' AND DATE(c.inicio) BETWEEN :desde AND :hasta 
                 GROUP BY ct.id_tratamiento ORDER BY total DESC"
            );
            $stmt_tratamientos->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['tratamientos_frecuentes'] = $stmt_tratamientos->fetchAll(PDO::FETCH_ASSOC);
            
            // 5. Historial
            $stmt_historial = $pdo->prepare(
                "SELECT DATE(inicio) as fecha, motivo, c.estado, CONCAT(d.nombre, ' ', d.apellido) as doctor 
                 FROM citas c JOIN doctores d ON c.id_doctor = d.id 
                 WHERE c.id_paciente = :id AND DATE(c.inicio) BETWEEN :desde AND :hasta 
                 ORDER BY inicio DESC"
            );
            $stmt_historial->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['historial_reciente'] = $stmt_historial->fetchAll(PDO::FETCH_ASSOC);

            return $perfil;
        } catch (PDOException $e) {
            error_log("Error en ObtenerPerfilAnaliticoPaciente: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    // GUARDADO DE REPORTES MENSUALES
    // =========================================================================

    public static function ObtenerReportesMensualesGuardados($anio) {
        try {
            $sql = "SELECT * FROM reportes_mensuales 
                    WHERE anio = :anio 
                    ORDER BY mes DESC, nombre_consultorio ASC";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':anio' => $anio]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ObtenerReportesMensualesGuardados: " . $e->getMessage());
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
            $resultados = $pdo->fetchAll(PDO::FETCH_ASSOC);

            if (!$resultados) {
                return [];
            }

            // Insertar o actualizar usando ON DUPLICATE KEY UPDATE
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
            error_log("Error en GenerarReporteMensual: " . $e->getMessage());
            return false;
        }
    }
}