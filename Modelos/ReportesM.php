<?php
declare(strict_types=1);

require_once __DIR__ . '/ConexionBD.php';

class ReporteException extends RuntimeException {}
final class ReporteDatosInvalidosException extends ReporteException {}
final class ReportePersistenciaException  extends ReporteException {}
final class ReporteNoAutorizadoException  extends ReporteException {}


final class ReportesM
{
    private const ESTADO_COMPLETADA = 'Completada';
    private const ESTADO_CANCELADA  = 'Cancelada';
    private const ESTADO_AUSENTE    = 'Ausente';

    // =====================================================================
    // HELPERS PRIVADOS
    // =====================================================================

    private static function pdo(): PDO
    {
        return ConexionBD::getInstancia();
    }

    private static function validarFecha(string $fecha, string $campo): string
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($dt === false || $dt->format('Y-m-d') !== $fecha) {
            throw new ReporteDatosInvalidosException("Fecha inválida en {$campo}: {$fecha}");
        }
        return $fecha;
    }

    private static function validarPeriodo(string $desde, string $hasta): void
    {
        self::validarFecha($desde, 'desde');
        self::validarFecha($hasta, 'hasta');
        if ($hasta < $desde) {
            throw new ReporteDatosInvalidosException('La fecha "hasta" no puede ser anterior a "desde".');
        }
    }

    private static function validarConsultorioOpcional(?int $id): void
    {
        if ($id !== null && $id <= 0) {
            throw new ReporteDatosInvalidosException('id_consultorio inválido.');
        }
    }

    private static function logError(string $metodo, Throwable $e, array $ctx = []): void
    {
        error_log(sprintf(
            '[%s] %s | %s | ctx=%s',
            $metodo,
            get_class($e),
            $e->getMessage(),
            json_encode($ctx, JSON_UNESCAPED_UNICODE)
        ));
    }

    private static function duracionReal(string $alias = 'c'): string
    {
        return "CASE
                    WHEN {$alias}.hora_atencion IS NOT NULL AND {$alias}.hora_fin_real IS NOT NULL
                    THEN TIMESTAMPDIFF(MINUTE, {$alias}.hora_atencion, {$alias}.hora_fin_real)
                    ELSE TIMESTAMPDIFF(MINUTE, {$alias}.inicio, {$alias}.fin)
                END";
    }

    private static function wherePeriodo(string $alias = 'c'): string
    {
        return "{$alias}.inicio >= :desde AND {$alias}.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)";
    }

    private static function subqueryCobertura(string $aliasPaciente = 'p'): string
    {
        return "(SELECT GROUP_CONCAT(DISTINCT os.nombre ORDER BY os.nombre)
                   FROM paciente_cobertura pc
                   JOIN obras_sociales os ON pc.id_obra_social = os.id
                  LEFT JOIN planes_obras po ON po.id=pc.id_plan
                  WHERE pc.id_paciente = {$aliasPaciente}.id AND pc.activa=1 AND os.activo=1
                    AND (pc.id_plan IS NULL OR po.activo=1)
                    AND (pc.desde IS NULL OR pc.desde<=CURDATE()) AND (pc.hasta IS NULL OR pc.hasta>=CURDATE()))";
    }

    /** Semanas fraccionarias del período (para extrapolar horarios semanales). */
    private static function semanasDelPeriodo(string $desde, string $hasta): float
    {
        $dias = (new DateTimeImmutable($desde))->diff(new DateTimeImmutable($hasta))->days + 1;
        return max(1, $dias) / 7;
    }

    // =====================================================================
    // WIDGETS / DASHBOARD
    // =====================================================================

    public static function WidgetsPorConsultorioSeleccion(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $duracion = self::duracionReal('c');

        $sql = "SELECT COUNT(c.id) AS total_citas,
                       SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) AS citas_completadas,
                       SUM(CASE WHEN c.estado = 'Cancelada'  THEN 1 ELSE 0 END) AS citas_canceladas,
                       SUM(CASE WHEN c.estado = 'Cancelada'  THEN $duracion ELSE 0 END) AS minutos_cancelados
                  FROM citas c
                 WHERE " . self::wherePeriodo('c');

        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al calcular widgets.', 0, $e);
        }

        $total       = (int) ($row['total_citas']        ?? 0);
        $completadas = (int) ($row['citas_completadas']  ?? 0);
        $canceladas  = (int) ($row['citas_canceladas']   ?? 0);
        $minutosCanc = (int) ($row['minutos_cancelados'] ?? 0);

        return [
            'total_citas'        => $total,
            'citas_completadas'  => $completadas,
            'citas_canceladas'   => $canceladas,
            'minutos_cancelados' => $minutosCanc,
            'tasa_cancelacion'   => $total > 0 ? round(($canceladas / $total) * 100, 2) : 0,
        ];
    }

    // =====================================================================
    // TASA DE AUSENTISMO
    // =====================================================================

    public static function TasaAusentismo(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $sql = "SELECT YEAR(c.inicio) AS anio,
                       COUNT(*) AS total_citas,
                       SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) AS completadas,
                       SUM(CASE WHEN c.estado = 'Cancelada'  THEN 1 ELSE 0 END) AS canceladas,
                       SUM(CASE WHEN c.estado = 'Ausente'    THEN 1 ELSE 0 END) AS ausentes,
                       SUM(CASE WHEN c.estado = 'Ausente'
                                 AND c.recordatorio_enviado_fecha IS NOT NULL
                                THEN 1 ELSE 0 END) AS ausentes_con_recordatorio
                  FROM citas c
                 WHERE " . self::wherePeriodo('c');

        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY anio ORDER BY anio DESC";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al calcular ausentismo.', 0, $e);
        }

        $out = [];
        foreach ($rows as $r) {
            $total      = (int) $r['total_citas'];
            $canceladas = (int) $r['canceladas'];
            $ausentes   = (int) $r['ausentes'];
            $noShow     = $canceladas + $ausentes;

            $out[] = [
                'anio'                      => (int) $r['anio'],
                'total_citas'               => $total,
                'completadas'               => (int) $r['completadas'],
                'canceladas'                => $canceladas,
                'ausentes'                  => $ausentes,
                'ausentismo_total'          => $noShow,
                'tasa_ausentismo_pct'       => $total > 0 ? round(($noShow     / $total) * 100, 2) : 0,
                'tasa_cancelacion_pct'      => $total > 0 ? round(($canceladas / $total) * 100, 2) : 0,
                'tasa_ausencia_pct'         => $total > 0 ? round(($ausentes   / $total) * 100, 2) : 0,
                'ausentes_con_recordatorio' => (int) $r['ausentes_con_recordatorio'],
            ];
        }
        return $out;
    }

    public static function TasaAusentismoPorDiaSemana(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $sql = "SELECT DAYOFWEEK(c.inicio) AS dia_semana,
                       COUNT(*) AS total_citas,
                       SUM(CASE WHEN c.estado IN ('Cancelada', 'Ausente') THEN 1 ELSE 0 END) AS ausentismo
                  FROM citas c
                 WHERE " . self::wherePeriodo('c');

        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY dia_semana ORDER BY dia_semana";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al calcular ausentismo por día.', 0, $e);
        }

        $nombres = [1 => 'Domingo', 2 => 'Lunes', 3 => 'Martes', 4 => 'Miércoles',
                    5 => 'Jueves',  6 => 'Viernes', 7 => 'Sábado'];

        $out = [];
        foreach ($rows as $r) {
            $total = (int) $r['total_citas'];
            $aus   = (int) $r['ausentismo'];
            $dia   = (int) $r['dia_semana'];

            $out[] = [
                'dia_semana'          => $dia,
                'dia_nombre'          => $nombres[$dia] ?? "Día {$dia}",
                'total_citas'         => $total,
                'ausentismo'          => $aus,
                'tasa_ausentismo_pct' => $total > 0 ? round(($aus / $total) * 100, 2) : 0,
            ];
        }
        return $out;
    }

    // =====================================================================
    // TIEMPO DE ESPERA EN SALA (MySQL 8+)
    // =====================================================================

    public static function TiempoEsperaSala(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $filtroCons = '';
        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $filtroCons = " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }

        $sql = "WITH base AS (
                    SELECT YEAR(c.inicio) AS anio,
                           TIMESTAMPDIFF(MINUTE, c.hora_llegada, c.hora_atencion) AS espera
                      FROM citas c
                     WHERE c.hora_llegada  IS NOT NULL
                       AND c.hora_atencion IS NOT NULL
                       AND c.estado IN ('Completada', 'En Curso')
                       AND c.inicio >= :desde
                       AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                       {$filtroCons}
                ),
                ranked AS (
                    SELECT anio, espera,
                           ROW_NUMBER() OVER (PARTITION BY anio ORDER BY espera) AS rn,
                           COUNT(*)     OVER (PARTITION BY anio)                 AS total_anio
                      FROM base
                )
                SELECT anio,
                       COUNT(*)                                                   AS citas_medidas,
                       ROUND(AVG(espera), 1)                                      AS espera_promedio,
                       MAX(espera)                                                AS espera_maxima,
                       MAX(CASE WHEN rn = CEIL(total_anio * 0.9) THEN espera END) AS espera_p90
                  FROM ranked
                 GROUP BY anio
                 ORDER BY anio DESC";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al calcular tiempo de espera.', 0, $e);
        }

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'anio'            => (int) $r['anio'],
                'citas_medidas'   => (int) $r['citas_medidas'],
                'espera_promedio' => (float) $r['espera_promedio'],
                'espera_maxima'   => (int) $r['espera_maxima'],
                'espera_p90'      => (int) $r['espera_p90'],
            ];
        }
        return $out;
    }

    // =====================================================================
    // MIX DE COBERTURA
    // =====================================================================

    public static function MixCobertura(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $sql = "SELECT YEAR(c.inicio) AS anio,
                       COALESCE(c.obra_social_snapshot, 'Particular') AS cobertura,
                       COUNT(*) AS citas
                  FROM citas c
                 WHERE " . self::wherePeriodo('c');

        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY anio, cobertura ORDER BY anio DESC, citas DESC";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al calcular mix de cobertura.', 0, $e);
        }

        $porAnio = [];
        foreach ($rows as $r) {
            $porAnio[(int) $r['anio']][] = [
                'cobertura' => $r['cobertura'],
                'citas'     => (int) $r['citas'],
            ];
        }

        $out = [];
        foreach ($porAnio as $anio => $items) {
            $total = array_sum(array_column($items, 'citas'));
            foreach ($items as &$item) {
                $item['pct'] = $total > 0 ? round(($item['citas'] / $total) * 100, 2) : 0;
            }
            unset($item);

            $out[] = [
                'anio'    => $anio,
                'total'   => $total,
                'detalle' => $items,
            ];
        }
        return $out;
    }

    // =====================================================================
    // OCUPACIÓN DE LA AGENDA
    // =====================================================================

    public static function OcupacionAgenda(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $semanas = self::semanasDelPeriodo($desde, $hasta);

        $filtroCons = $sedeHora = $sedeBloqueo = $sedeCita = '';
        $params = [':desde' => $desde, ':hasta' => $hasta,
                   ':desde2' => $desde, ':hasta2' => $hasta,
                   ':desde3' => $desde, ':hasta3' => $hasta];
        if ($id_consultorio !== null) {
            $filtroCons = " AND EXISTS (
                SELECT 1 FROM doctor_consultorio dc
                 WHERE dc.id_doctor = d.id
                   AND dc.id_consultorio = :id_consultorio
                   AND dc.estado = 'Activo'
            )";
            $params[':id_consultorio'] = $id_consultorio;
            $sedeHora = ' AND h.id_consultorio=:sede_hora';
            $sedeBloqueo = ' AND (b.id_consultorio IS NULL OR b.id_consultorio=:sede_bloqueo)';
            $sedeCita = ' AND c.id_consultorio=:sede_cita';
            $params[':sede_hora'] = $params[':sede_bloqueo'] = $params[':sede_cita'] = $id_consultorio;
        }

        $sql = "SELECT d.id,
                       CONCAT(d.nombre, ' ', d.apellido) AS doctor,
                       COALESCE((
                           SELECT SUM(TIMESTAMPDIFF(MINUTE, h.hora_inicio, h.hora_fin))
                             FROM horarios_doctores h
                            WHERE h.id_doctor = d.id {$sedeHora}
                       ), 0) AS minutos_teoricos_semanal,
                       COALESCE((
                           SELECT SUM(TIMESTAMPDIFF(
                                      MINUTE,
                                      GREATEST(b.inicio, :desde2),
                                      LEAST(b.fin, DATE_ADD(:hasta2, INTERVAL 1 DAY))
                                  ))
                             FROM bloqueos_doctor b
                            WHERE b.id_doctor = d.id {$sedeBloqueo}
                              AND b.inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)
                              AND b.fin    > :desde
                       ), 0) AS minutos_bloqueados,
                       COALESCE(SUM(CASE
                           WHEN c.estado IN ('Completada', 'En Curso')
                           THEN TIMESTAMPDIFF(MINUTE, c.inicio, COALESCE(c.hora_fin_real, c.fin))
                           ELSE 0 END), 0) AS minutos_usados
                  FROM doctores d
                  LEFT JOIN citas c
                         ON c.id_doctor = d.id AND c.eliminado_en IS NULL {$sedeCita}
                        AND c.inicio >= :desde3
                        AND c.inicio <  DATE_ADD(:hasta3, INTERVAL 1 DAY)
                 WHERE 1=1 {$filtroCons}
                 GROUP BY d.id";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al calcular ocupación de agenda.', 0, $e);
        }

        $doctores = [];
        $sumTeoricos = 0; $sumBloq = 0; $sumDisp = 0; $sumUsados = 0;

        foreach ($rows as $r) {
            $teoricosSem = (int) $r['minutos_teoricos_semanal'];
            $teoricos    = (int) round($teoricosSem * $semanas);
            $bloqueados  = (int) $r['minutos_bloqueados'];
            $usados      = (int) $r['minutos_usados'];
            $disponibles = max(0, $teoricos - $bloqueados);

            $doctores[] = [
                'id'                  => (int) $r['id'],
                'doctor'              => $r['doctor'],
                'minutos_teoricos'    => $teoricos,
                'minutos_bloqueados'  => $bloqueados,
                'minutos_disponibles' => $disponibles,
                'minutos_usados'      => $usados,
                'ocupacion_pct'       => $disponibles > 0
                    ? round(($usados / $disponibles) * 100, 2)
                    : 0,
            ];

            $sumTeoricos += $teoricos;
            $sumBloq     += $bloqueados;
            $sumDisp     += $disponibles;
            $sumUsados   += $usados;
        }

        usort($doctores, fn($a, $b) => $b['ocupacion_pct'] <=> $a['ocupacion_pct']);

        return [
            'doctores' => $doctores,
            'global'   => [
                'minutos_teoricos'    => $sumTeoricos,
                'minutos_bloqueados'  => $sumBloq,
                'minutos_disponibles' => $sumDisp,
                'minutos_usados'      => $sumUsados,
                'ocupacion_pct'       => $sumDisp > 0 ? round(($sumUsados / $sumDisp) * 100, 2) : 0,
            ],
        ];
    }

    // =====================================================================
    // MEDICAMENTOS MÁS RECETADOS
    // =====================================================================

    public static function MedicamentosMasRecetados(
        string $desde, string $hasta, ?int $id_consultorio = null, int $limit = 20
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);
        $limit = max(1, min($limit, 100));

        $filtroCons = '';
        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $filtroCons = " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }

        $sql = "SELECT COALESCE(f.nombre_generico, am.nombre_manual) AS medicamento,
                       COALESCE(mp.presentacion, '')                   AS presentacion,
                       COUNT(*)                                        AS total_recetas,
                       COUNT(DISTINCT am.id_atencion)                  AS total_atenciones
                  FROM atencion_medicamento am
                  JOIN atenciones_medicas aten ON am.id_atencion = aten.id
                  JOIN citas c                  ON aten.id_cita  = c.id
                  LEFT JOIN medicamento_presentaciones mp ON am.id_presentacion = mp.id
                  LEFT JOIN farmacos f                    ON mp.id_farmaco      = f.id
                 WHERE c.estado IN ('Completada', 'En Curso')
                   AND c.inicio >= :desde
                   AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                   {$filtroCons}
                 GROUP BY medicamento, presentacion
                 ORDER BY total_recetas DESC
                 LIMIT {$limit}";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al calcular medicamentos recetados.', 0, $e);
        }

        foreach ($rows as &$r) {
            $r['total_recetas']    = (int) $r['total_recetas'];
            $r['total_atenciones'] = (int) $r['total_atenciones'];
        }
        unset($r);
        return $rows;
    }

    // =====================================================================
    // ANÁLISIS DE PACIENTES
    // =====================================================================

    public static function FlujoPacientesPorPeriodo(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $sql = "SELECT DATE_FORMAT(c.inicio, '%Y-%m') AS mes,
                       COUNT(DISTINCT c.id_paciente)   AS total
                  FROM citas c
                 WHERE c.estado = 'Completada'
                   AND " . self::wherePeriodo('c');

        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY mes ORDER BY mes ASC";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al obtener flujo de pacientes.', 0, $e);
        }
    }

    public static function AnalisisDetalladoPacientes(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $sql = "SELECT p.id AS id_paciente,
                       CONCAT(p.nombre, ' ', p.apellido) AS paciente,
                       COUNT(c.id) AS total_citas,
                       SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) AS visitas_completadas,
                       SUM(CASE WHEN c.estado = 'Cancelada'  THEN 1 ELSE 0 END) AS citas_canceladas,
                       IF(COUNT(c.id) > 0,
                          (SUM(CASE WHEN c.estado = 'Cancelada' THEN 1 ELSE 0 END) / COUNT(c.id)) * 100,
                          0) AS tasa_cancelacion,
                       (SELECT t.nombre
                          FROM cita_tratamiento ct
                          JOIN tratamientos t ON ct.id_tratamiento = t.id
                         WHERE ct.id_cita IN (
                             SELECT id FROM citas
                              WHERE id_paciente = p.id
                                AND inicio >= :desde_sub
                                AND inicio <  DATE_ADD(:hasta_sub, INTERVAL 1 DAY)
                         )
                         GROUP BY ct.id_tratamiento
                         ORDER BY COUNT(*) DESC LIMIT 1) AS tratamiento_frecuente
                  FROM pacientes p
                  JOIN citas c ON p.id = c.id_paciente
                 WHERE " . self::wherePeriodo('c');

        $params = [
            ':desde' => $desde, ':hasta' => $hasta,
            ':desde_sub' => $desde, ':hasta_sub' => $hasta,
        ];
        if ($id_consultorio !== null) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY p.id ORDER BY visitas_completadas DESC, tasa_cancelacion ASC";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error en análisis de pacientes.', 0, $e);
        }
    }

    public static function RankingPacientes(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $sql = "SELECT p.id, p.nombre, p.apellido, p.numero_documento,
                       GROUP_CONCAT(DISTINCT COALESCE(c.obra_social_snapshot,'Particular')) AS cobertura,
                       COUNT(c.id) AS total_citas,
                       COALESCE(SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END), 0) AS completadas,
                       COALESCE(SUM(CASE WHEN c.estado = 'Cancelada'  THEN 1 ELSE 0 END), 0) AS canceladas,
                       COALESCE(SUM(CASE WHEN c.estado = 'Ausente'    THEN 1 ELSE 0 END), 0) AS ausentes
                  FROM pacientes p
                  LEFT JOIN citas c
                         ON c.id_paciente = p.id
                        AND c.inicio >= :desde
                        AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)";

        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY p.id HAVING total_citas > 0";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error en ranking.', 0, $e);
        }

        foreach ($data as &$row) {
            $total      = (int) $row['total_citas'];
            $comp       = (int) $row['completadas'];
            $canc       = (int) $row['canceladas'];
            $aus        = (int) $row['ausentes'];

            $row['total_citas']      = $total;
            $row['completadas']      = $comp;
            $row['canceladas']       = $canc;
            $row['ausentes']         = $aus;
            $row['tasa_asistencia']  = $total > 0 ? round(($comp / $total) * 100, 1) : 0;
            $row['tasa_ausencia']    = $total > 0 ? round(($aus  / $total) * 100, 1) : 0;
            $row['tasa_cancelacion'] = $total > 0 ? round(($canc / $total) * 100, 1) : 0;
        }
        unset($row);

        usort($data, fn($a, $b) => $b['tasa_asistencia'] <=> $a['tasa_asistencia']);
        return $data;
    }

    // =====================================================================
    // ANÁLISIS DE TRATAMIENTOS
    // =====================================================================

    public static function AnalisisDetalladoTratamientos(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $sql = "SELECT t.nombre AS tratamiento,
                       COUNT(ct.id_tratamiento) AS cantidad_usos,
                       (SELECT CONCAT(d.nombre, ' ', d.apellido)
                          FROM citas c_sub
                          JOIN doctores d ON c_sub.id_doctor = d.id
                          JOIN cita_tratamiento ct_sub ON c_sub.id = ct_sub.id_cita
                         WHERE ct_sub.id_tratamiento = t.id
                           AND c_sub.inicio >= :desde_sub
                           AND c_sub.inicio <  DATE_ADD(:hasta_sub, INTERVAL 1 DAY)
                         GROUP BY c_sub.id_doctor
                         ORDER BY COUNT(*) DESC LIMIT 1) AS doctor_principal
                  FROM tratamientos t
                  JOIN cita_tratamiento ct ON t.id = ct.id_tratamiento
                  JOIN citas c ON ct.id_cita = c.id
                 WHERE " . self::wherePeriodo('c');

        $params = [
            ':desde' => $desde, ':hasta' => $hasta,
            ':desde_sub' => $desde, ':hasta_sub' => $hasta,
        ];
        if ($id_consultorio !== null) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY t.id, t.nombre ORDER BY cantidad_usos DESC";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error en análisis de tratamientos.', 0, $e);
        }
    }

    public static function TratamientosPorConsultorio(
        string $desde, string $hasta, ?int $id_consultorio = null, bool $solo_activos = false
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $sql = "SELECT co.id AS id_consultorio,
                       co.nombre AS nombre_consultorio,
                       t.id, t.nombre,
                       COUNT(DISTINCT c.id_paciente) AS cantidad_pacientes
                  FROM tratamientos t
                  LEFT JOIN cita_tratamiento ct ON ct.id_tratamiento = t.id
                  LEFT JOIN citas c
                         ON c.id = ct.id_cita
                        AND c.estado = 'Completada'
                        AND c.inicio >= :desde
                        AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                  LEFT JOIN consultorios co ON c.id_consultorio = co.id
                 WHERE 1=1";

        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $sql .= " AND co.id = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY co.id, t.id, t.nombre, co.nombre
                  ORDER BY co.nombre ASC, cantidad_pacientes DESC";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error en tratamientos por consultorio.', 0, $e);
        }

        $agrupado = [];
        foreach ($resultados as $row) {
            $idCons   = $row['id_consultorio'];
            $cantidad = (int) $row['cantidad_pacientes'];

            if ($solo_activos && (empty($idCons) || $cantidad === 0)) {
                continue;
            }
            if (!isset($agrupado[$idCons])) {
                $agrupado[$idCons] = [
                    'id_consultorio'     => $idCons,
                    'nombre_consultorio' => empty($idCons)
                        ? 'Sin Consultorio Asignado'
                        : $row['nombre_consultorio'],
                    'tratamientos'       => [],
                ];
            }
            $agrupado[$idCons]['tratamientos'][] = [
                'nombre'             => $row['nombre'],
                'cantidad_pacientes' => $cantidad,
            ];
        }
        return array_values($agrupado);
    }

    // =====================================================================
    // ANÁLISIS TEMPORAL / BLOQUEOS
    // =====================================================================

    public static function HorariosConMasCancelaciones(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $duracion = self::duracionReal('c');

        $sql = "SELECT HOUR(c.inicio) AS hora,
                       COUNT(*) AS total,
                       SUM($duracion) AS minutos_perdidos
                  FROM citas c
                 WHERE c.estado = 'Cancelada'
                   AND " . self::wherePeriodo('c');

        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $sql .= " AND c.id_consultorio = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY hora ORDER BY total DESC LIMIT 5";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error en horarios con más cancelaciones.', 0, $e);
        }
    }

    public static function ImpactoBloqueosPorDoctor(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $filtroCons = '';
        $params = [
            ':desde'  => $desde, ':hasta'  => $hasta,
            ':desde2' => $desde, ':hasta2' => $hasta,
        ];
        if ($id_consultorio !== null) {
            $filtroCons = " AND EXISTS (
                SELECT 1 FROM doctor_consultorio dc
                 WHERE dc.id_doctor = d.id
                   AND dc.id_consultorio = :id_consultorio
                   AND dc.estado = 'Activo'
            )";
            $params[':id_consultorio'] = $id_consultorio;
        }

        $sql = "SELECT d.id,
                       CONCAT(d.nombre, ' ', d.apellido) AS doctor,
                       COALESCE(SUM(TIMESTAMPDIFF(MINUTE, b.inicio, b.fin)), 0) AS minutos_bloqueados,
                       COALESCE((
                           SELECT SUM(TIMESTAMPDIFF(MINUTE, h.hora_inicio, h.hora_fin))
                                  * (DATEDIFF(:hasta2, :desde2) + 1) / 7
                             FROM horarios_doctores h
                            WHERE h.id_doctor = d.id
                       ), 0) AS minutos_teoricos
                  FROM doctores d
                  LEFT JOIN bloqueos_doctor b
                         ON b.id_doctor = d.id
                        AND b.inicio >= :desde
                        AND b.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                 WHERE 1=1
                   {$filtroCons}
                 GROUP BY d.id";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al calcular impacto de bloqueos.', 0, $e);
        }

        foreach ($data as &$row) {
            $bloqueado = (int) $row['minutos_bloqueados'];
            $teoricos  = (int) $row['minutos_teoricos'];

            $row['id']                   = (int) $row['id'];
            $row['minutos_bloqueados']   = $bloqueado;
            $row['minutos_teoricos']     = $teoricos;
            $row['porcentaje_bloqueado'] = $teoricos > 0
                ? round(($bloqueado / $teoricos) * 100, 2)
                : 0;
        }
        unset($row);

        usort($data, fn($a, $b) => $b['porcentaje_bloqueado'] <=> $a['porcentaje_bloqueado']);
        return array_slice($data, 0, 5);
    }

    // =====================================================================
    // EFICIENCIA
    // =====================================================================

    /**
     * FIX: minutos_base es el total semanal de horas del doctor.
     * Para calcular la eficiencia real del período hay que multiplicarlo
     * por las semanas del rango (antes daba >100% siempre).
     */
    public static function EficienciaDoctores(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $semanas = self::semanasDelPeriodo($desde, $hasta);

        $duracion = "TIMESTAMPDIFF(MINUTE, c.inicio, COALESCE(c.hora_fin_real, c.fin))";

        $filtroCons = '';
        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $filtroCons = " AND EXISTS (
                SELECT 1 FROM doctor_consultorio dc
                 WHERE dc.id_doctor = d.id
                   AND dc.id_consultorio = :id_consultorio
                   AND dc.estado = 'Activo'
            )";
            $params[':id_consultorio'] = $id_consultorio;
        }

        $sql = "SELECT d.id,
                       CONCAT(d.nombre, ' ', d.apellido) AS doctor,
                       (SELECT GROUP_CONCAT(co.nombre SEPARATOR ', ')
                          FROM doctor_consultorio dc
                          JOIN consultorios co ON dc.id_consultorio = co.id
                         WHERE dc.id_doctor = d.id AND dc.estado = 'Activo') AS consultorio,
                       COALESCE(SUM(CASE
                           WHEN c.estado = 'Completada'
                            AND COALESCE(c.hora_fin_real, c.fin) IS NOT NULL
                           THEN $duracion ELSE 0 END), 0) AS minutos_ocupados,
                       COALESCE(SUM(CASE
                           WHEN c.estado = 'Cancelada'
                            AND COALESCE(c.hora_fin_real, c.fin) IS NOT NULL
                           THEN $duracion ELSE 0 END), 0) AS minutos_cancelados,
                       COALESCE((
                           SELECT SUM(TIMESTAMPDIFF(MINUTE, hd.hora_inicio, hd.hora_fin))
                             FROM horarios_doctores hd
                            WHERE hd.id_doctor = d.id
                       ), 0) AS minutos_base
                  FROM doctores d
                  LEFT JOIN citas c
                         ON c.id_doctor = d.id
                        AND c.inicio >= :desde
                        AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                 WHERE 1=1
                   {$filtroCons}
                 GROUP BY d.id";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error en eficiencia de doctores.', 0, $e);
        }

        foreach ($resultados as &$row) {
            $baseSemanal = (int) $row['minutos_base'];
            $basePeriodo = (int) round($baseSemanal * $semanas);
            $ocupado     = (int) $row['minutos_ocupados'];

            $row['minutos_base']        = $basePeriodo;
            $row['minutos_disponibles'] = max(1, $basePeriodo);
            $row['eficiencia']          = $basePeriodo > 0
                ? round(($ocupado / $basePeriodo) * 100, 2)
                : 0;
        }
        unset($row);

        usort($resultados, fn($a, $b) => $b['eficiencia'] <=> $a['eficiencia']);
        return $resultados;
    }

    public static function EficienciaConsultorios(
        string $desde, string $hasta, ?int $id_consultorio = null
    ): array {
        self::validarPeriodo($desde, $hasta);
        self::validarConsultorioOpcional($id_consultorio);

        $duracion = "TIMESTAMPDIFF(MINUTE, c.inicio, COALESCE(c.hora_fin_real, c.fin, DATE_ADD(c.inicio, INTERVAL 30 MINUTE)))";

        $sql = "SELECT co.id, co.nombre,
                       COALESCE(SUM(CASE WHEN c.estado = 'Completada' THEN $duracion ELSE 0 END), 0) AS minutos_trabajados,
                       COALESCE(SUM(CASE WHEN c.estado = 'Cancelada'  THEN $duracion ELSE 0 END), 0) AS minutos_cancelados
                  FROM consultorios co
                  LEFT JOIN citas c
                         ON c.id_consultorio = co.id
                        AND c.inicio >= :desde
                        AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                        AND c.estado IN ('Completada', 'Cancelada')";

        $params = [':desde' => $desde, ':hasta' => $hasta];
        if ($id_consultorio !== null) {
            $sql .= " WHERE co.id = :id_consultorio";
            $params[':id_consultorio'] = $id_consultorio;
        }
        $sql .= " GROUP BY co.id, co.nombre ORDER BY co.nombre ASC";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error en eficiencia de consultorios.', 0, $e);
        }

        foreach ($data as &$row) {
            $trabajado = (int) $row['minutos_trabajados'];
            $cancelado = (int) $row['minutos_cancelados'];
            $total     = $trabajado + $cancelado;

            $row['id']                 = (int) $row['id'];
            $row['minutos_trabajados'] = $trabajado;
            $row['minutos_cancelados'] = $cancelado;
            $row['eficiencia']         = $total > 0 ? round(($trabajado / $total) * 100, 2) : 0;
        }
        unset($row);

        return $data;
    }

    // =====================================================================
    // CONSULTORIOS / PERFILES
    // =====================================================================

    public static function ObtenerListaConsultorios(): array
    {
        try {
            return self::pdo()->query(
                "SELECT id, nombre FROM consultorios ORDER BY nombre ASC"
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new ReportePersistenciaException('Error al listar consultorios.', 0, $e);
        }
    }

    public static function ObtenerPerfilAnaliticoPaciente(
        int $id_paciente, string $desde, string $hasta
    ): ?array {
        if ($id_paciente <= 0) {
            throw new ReporteDatosInvalidosException('ID de paciente inválido.');
        }
        self::validarPeriodo($desde, $hasta);

        $pdo = self::pdo();

        try {
            $stmt = $pdo->prepare(
                "SELECT p.id,
                        CONCAT(p.nombre, ' ', p.apellido) AS nyaP,
                        u.email                           AS correo,
                        p.telefono
                   FROM pacientes p
                   LEFT JOIN usuarios u ON p.id_usuario = u.id
                  WHERE p.id = :id"
            );
            $stmt->execute([':id' => $id_paciente]);
            $info = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($info === false) {
                return null;
            }
            $perfil = ['info_basica' => $info];

            $stmt = $pdo->prepare(
                "SELECT COUNT(*) AS total_citas,
                        SUM(CASE WHEN estado = 'Completada' THEN 1 ELSE 0 END) AS completadas,
                        SUM(CASE WHEN estado = 'Cancelada'  THEN 1 ELSE 0 END) AS canceladas
                   FROM citas
                  WHERE id_paciente = :id
                    AND inicio >= :desde
                    AND inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)"
            );
            $stmt->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['resumen_actividad'] = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            // FIX ONLY_FULL_GROUP_BY: d.nombre/d.apellido agregados al GROUP BY
            $stmt = $pdo->prepare(
                "SELECT CONCAT(d.nombre, ' ', d.apellido) AS doctor, COUNT(*) AS total
                   FROM citas c
                   JOIN doctores d ON c.id_doctor = d.id
                  WHERE c.id_paciente = :id
                    AND c.estado = 'Completada'
                    AND c.inicio >= :desde
                    AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                  GROUP BY c.id_doctor, d.nombre, d.apellido
                  ORDER BY total DESC"
            );
            $stmt->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['doctores_frecuentes'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // FIX ONLY_FULL_GROUP_BY: t.nombre agregado al GROUP BY
            $stmt = $pdo->prepare(
                "SELECT t.nombre AS tratamiento, COUNT(*) AS total
                   FROM cita_tratamiento ct
                   JOIN tratamientos t ON ct.id_tratamiento = t.id
                   JOIN citas c ON ct.id_cita = c.id
                  WHERE c.id_paciente = :id
                    AND c.estado = 'Completada'
                    AND c.inicio >= :desde
                    AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                  GROUP BY ct.id_tratamiento, t.nombre
                  ORDER BY total DESC"
            );
            $stmt->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['tratamientos_frecuentes'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $stmt = $pdo->prepare(
                "SELECT DATE(c.inicio) AS fecha, c.motivo, c.estado,
                        CONCAT(d.nombre, ' ', d.apellido) AS doctor
                   FROM citas c
                   JOIN doctores d ON c.id_doctor = d.id
                  WHERE c.id_paciente = :id
                    AND c.inicio >= :desde
                    AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                  ORDER BY c.inicio DESC"
            );
            $stmt->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $perfil['historial_reciente'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return $perfil;
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['id_paciente' => $id_paciente]);
            throw new ReportePersistenciaException('Error al obtener perfil analítico.', 0, $e);
        }
    }

    public static function ObtenerPerfilCompletoPaciente(
        int $id_paciente, string $desde, string $hasta
    ): ?array {
        if ($id_paciente <= 0) {
            throw new ReporteDatosInvalidosException('ID de paciente inválido.');
        }
        self::validarPeriodo($desde, $hasta);

        $pdo = self::pdo();

        try {
            $stmt = $pdo->prepare(
                "SELECT p.id, p.foto, p.nombre, p.apellido, p.numero_documento,
                        p.telefono,
                        u.email                               AS email,
                        " . self::subqueryCobertura('p') . "  AS cobertura
                   FROM pacientes p
                   LEFT JOIN usuarios u ON p.id_usuario = u.id
                  WHERE p.id = :id"
            );
            $stmt->execute([':id' => $id_paciente]);
            $paciente = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($paciente === false) {
                return null;
            }

            // FIX ONLY_FULL_GROUP_BY: d.nombre, d.apellido, co.nombre agregados
            $stmt = $pdo->prepare(
                "SELECT c.id, c.inicio, c.fin, c.estado,
                        CONCAT(d.nombre, ' ', d.apellido) AS doctor,
                        co.nombre AS consultorio,
                        GROUP_CONCAT(t.nombre SEPARATOR ', ') AS tratamientos
                   FROM citas c
                   LEFT JOIN doctores d          ON c.id_doctor = d.id
                   LEFT JOIN consultorios co     ON c.id_consultorio = co.id
                   LEFT JOIN cita_tratamiento ct ON c.id = ct.id_cita
                   LEFT JOIN tratamientos t      ON ct.id_tratamiento = t.id
                  WHERE c.id_paciente = :id
                    AND c.inicio >= :desde
                    AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                  GROUP BY c.id, c.inicio, c.fin, c.estado, d.nombre, d.apellido, co.nombre
                  ORDER BY c.inicio DESC"
            );
            $stmt->execute([':id' => $id_paciente, ':desde' => $desde, ':hasta' => $hasta]);
            $citas = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['id_paciente' => $id_paciente]);
            throw new ReportePersistenciaException('Error al obtener perfil completo.', 0, $e);
        }

        $total = count($citas);
        $compl = 0; $canc = 0; $aus = 0;
        foreach ($citas as $c) {
            if ($c['estado'] === self::ESTADO_COMPLETADA) { $compl++; }
            elseif ($c['estado'] === self::ESTADO_CANCELADA) { $canc++; }
            elseif ($c['estado'] === self::ESTADO_AUSENTE) { $aus++; }
        }

        return [
            'paciente'     => $paciente,
            'estadisticas' => [
                'total_citas'     => $total,
                'completadas'     => $compl,
                'canceladas'      => $canc,
                'ausentes'        => $aus,
                'tasa_asistencia' => $total > 0 ? round(($compl / $total) * 100, 2) : 0,
            ],
            'citas'        => $citas,
        ];
    }

    public static function ObtenerPerfilCompletoDoctorReportes(
        int $id_doctor, string $desde, string $hasta
    ): ?array {
        if ($id_doctor <= 0) {
            throw new ReporteDatosInvalidosException('ID de doctor inválido.');
        }
        self::validarPeriodo($desde, $hasta);

        $pdo = self::pdo();

        try {
            $stmt = $pdo->prepare(
                "SELECT d.id, d.nombre, d.apellido, d.foto,
                        d.matricula_nacional, d.matricula_provincial,
                        u.email AS email,
                        (SELECT GROUP_CONCAT(co.nombre SEPARATOR ', ')
                           FROM doctor_consultorio dc
                           JOIN consultorios co ON dc.id_consultorio = co.id
                          WHERE dc.id_doctor = d.id AND dc.estado = 'Activo') AS consultorio
                   FROM doctores d
                   LEFT JOIN usuarios u ON d.id_usuario = u.id
                  WHERE d.id = :id"
            );
            $stmt->execute([':id' => $id_doctor]);
            $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($doctor === false) {
                return null;
            }

            $duracion = "TIMESTAMPDIFF(MINUTE, c.inicio, COALESCE(c.hora_fin_real, c.fin))";

            $stmt = $pdo->prepare(
                "SELECT COUNT(c.id) AS total_citas,
                        SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) AS completadas,
                        SUM(CASE WHEN c.estado = 'Cancelada'  THEN 1 ELSE 0 END) AS canceladas,
                        SUM(CASE WHEN c.estado = 'Ausente'    THEN 1 ELSE 0 END) AS ausentes,
                        SUM(CASE WHEN c.estado = 'Completada' THEN $duracion ELSE 0 END) AS minutos_ocupados,
                        COUNT(DISTINCT c.id_paciente) AS pacientes_atendidos
                   FROM citas c
                  WHERE c.id_doctor = :id
                    AND c.inicio >= :desde
                    AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)"
            );
            $stmt->execute([':id' => $id_doctor, ':desde' => $desde, ':hasta' => $hasta]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $stmt = $pdo->prepare(
                "SELECT t.nombre, COUNT(ct.id_cita) AS frecuencia
                   FROM cita_tratamiento ct
                   JOIN citas c        ON c.id = ct.id_cita
                   JOIN tratamientos t ON ct.id_tratamiento = t.id
                  WHERE c.id_doctor = :id
                    AND c.estado = 'Completada'
                    AND c.inicio >= :desde
                    AND c.inicio <  DATE_ADD(:hasta, INTERVAL 1 DAY)
                  GROUP BY ct.id_tratamiento, t.nombre
                  ORDER BY frecuencia DESC LIMIT 5"
            );
            $stmt->execute([':id' => $id_doctor, ':desde' => $desde, ':hasta' => $hasta]);
            $tratamientos = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['id_doctor' => $id_doctor]);
            throw new ReportePersistenciaException('Error al obtener perfil del doctor.', 0, $e);
        }

        $total = (int) ($stats['total_citas'] ?? 0);
        $compl = (int) ($stats['completadas'] ?? 0);

        return [
            'doctor'      => $doctor,
            'estadisticas' => [
                'total_citas'         => $total,
                'completadas'         => $compl,
                'canceladas'          => (int) ($stats['canceladas']  ?? 0),
                'ausentes'            => (int) ($stats['ausentes']    ?? 0),
                'minutos_ocupados'    => (int) ($stats['minutos_ocupados'] ?? 0),
                'pacientes_atendidos' => (int) ($stats['pacientes_atendidos'] ?? 0),
                'tasa_asistencia'     => $total > 0 ? round(($compl / $total) * 100, 2) : 0,
            ],
            'tratamientos_frecuentes' => $tratamientos,
        ];
    }

    // =====================================================================
    // REPORTES GUARDADOS
    // =====================================================================

    public static function ObtenerReportesMensualesGuardados(int $anio): array
    {
        if ($anio < 2000 || $anio > 2100) {
            throw new ReporteDatosInvalidosException('Año fuera de rango.');
        }

        $sql = "SELECT r.*, co.nombre AS nombre_consultorio
                  FROM reportes_mensuales r
                  LEFT JOIN consultorios co ON r.id_consultorio = co.id
                 WHERE r.anio = :anio
                 ORDER BY r.mes DESC, co.nombre ASC";

        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute([':anio' => $anio]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['anio' => $anio]);
            throw new ReportePersistenciaException('Error al obtener reportes mensuales.', 0, $e);
        }
    }

    public static function GenerarReporteMensual(int $anio, int $mes): array
    {
        if ($anio < 2000 || $anio > 2100) {
            throw new ReporteDatosInvalidosException('Año fuera de rango.');
        }
        if ($mes < 1 || $mes > 12) {
            throw new ReporteDatosInvalidosException('Mes inválido.');
        }

        $pdo = self::pdo();

        try {
            $stmt = $pdo->prepare(
                "SELECT c.id_consultorio,
                        SUM(CASE WHEN c.estado = 'Completada' THEN 1 ELSE 0 END) AS citas_completadas,
                        SUM(CASE WHEN c.estado = 'Cancelada'  THEN 1 ELSE 0 END) AS citas_canceladas,
                        COUNT(*) AS total_citas
                   FROM citas c
                  WHERE YEAR(c.inicio)  = :anio
                    AND MONTH(c.inicio) = :mes
                  GROUP BY c.id_consultorio"
            );
            $stmt->execute([':anio' => $anio, ':mes' => $mes]);
            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            if (!$resultados) {
                return [];
            }

            $insert = $pdo->prepare(
                "INSERT INTO reportes_mensuales
                     (anio, mes, id_consultorio, citas_completadas, citas_canceladas, total_citas)
                 VALUES (:anio, :mes, :id_consultorio, :completadas, :canceladas, :total)
                 ON DUPLICATE KEY UPDATE
                     citas_completadas = VALUES(citas_completadas),
                     citas_canceladas  = VALUES(citas_canceladas),
                     total_citas       = VALUES(total_citas)"
            );

            $pdo->beginTransaction();
            foreach ($resultados as $fila) {
                $insert->execute([
                    ':anio'           => $anio,
                    ':mes'            => $mes,
                    ':id_consultorio' => (int) $fila['id_consultorio'],
                    ':completadas'    => (int) $fila['citas_completadas'],
                    ':canceladas'     => (int) $fila['citas_canceladas'],
                    ':total'          => (int) $fila['total_citas'],
                ]);
            }
            $pdo->commit();

            return $resultados;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::logError(__METHOD__, $e, ['anio' => $anio, 'mes' => $mes]);
            throw new ReportePersistenciaException('Error al generar reporte mensual.', 0, $e);
        }
    }
}