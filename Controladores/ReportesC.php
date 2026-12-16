<?php
declare(strict_types=1);

require_once __DIR__ . '/../Modelos/ReportesM.php';

class ReportesC
{
    // =====================================================================
    //  AGGREGATOR PRINCIPAL
    // =====================================================================

    /**
     * Reúne todos los datos del dashboard para el período indicado.
     * Lanza ReporteNoAutorizadoException si el usuario no es personal
     * administrativo. Los errores de métricas individuales se degradan
     * silenciosamente para no tumbar el dashboard entero.
     */
    public function obtenerDatosCompletosReporte(
        ?string $fecha_desde = null,
        ?string $fecha_hasta = null,
        ?int $id_consultorio_filtro = null
    ): array {
        $fecha_desde = $this->validarFecha($fecha_desde) ? $fecha_desde : date('Y-m-01');
        $fecha_hasta = $this->validarFecha($fecha_hasta) ? $fecha_hasta : date('Y-m-t');

        // Autorización + resolución de consultorio (lanza si no autorizado)
        $id_consultorio_final = $this->resolverConsultorio($id_consultorio_filtro);

        $datos = [];

        // --- Widgets ---
        $datos['widgets'] = $this->safe(
            'WidgetsPorConsultorioSeleccion',
            fn() => ReportesM::WidgetsPorConsultorioSeleccion($fecha_desde, $fecha_hasta, $id_consultorio_final),
            ['total_citas' => 0, 'citas_completadas' => 0, 'citas_canceladas' => 0,
             'minutos_cancelados' => 0, 'tasa_cancelacion' => 0]
        );

        // --- Impacto bloqueos ---
        $datos['impacto_bloqueos'] = $this->safe(
            'ImpactoBloqueosPorDoctor',
            fn() => ReportesM::ImpactoBloqueosPorDoctor($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );

        // --- Eficiencia doctores ---
        $eficiencia = $this->safe(
            'EficienciaDoctores',
            fn() => ReportesM::EficienciaDoctores($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );
        $datos['eficiencia_doctores'] = $eficiencia;
        $datos['ranking_doctores']    = $this->RankingDoctoresC($eficiencia);

        // --- Flujo de pacientes ---
        $flujo = $this->safe(
            'FlujoPacientesPorPeriodo',
            fn() => ReportesM::FlujoPacientesPorPeriodo($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );
        $labelsFlujo = [];
        $dataFlujo   = [];
        foreach ($flujo as $item) {
            if (!empty($item['mes'])) {
                $labelsFlujo[] = date('M Y', strtotime($item['mes'] . '-01'));
                $dataFlujo[]   = (int) ($item['total'] ?? 0);
            }
        }
        $datos['grafico_flujo_pacientes'] = ['labels' => $labelsFlujo, 'data' => $dataFlujo];

        // --- Tasa de ausentismo anual ---
        $datos['tasa_ausentismo'] = $this->safe(
            'TasaAusentismo',
            fn() => ReportesM::TasaAusentismo($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );

        // --- Ausentismo por día de la semana ---
        $datos['ausentismo_por_dia_semana'] = $this->safe(
            'TasaAusentismoPorDiaSemana',
            fn() => ReportesM::TasaAusentismoPorDiaSemana($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );

        // --- Tiempo de espera en sala ---
        $datos['tiempo_espera_sala'] = $this->safe(
            'TiempoEsperaSala',
            fn() => ReportesM::TiempoEsperaSala($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );

        // --- Mix de cobertura ---
        $datos['mix_cobertura'] = $this->safe(
            'MixCobertura',
            fn() => ReportesM::MixCobertura($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );

        // --- Ocupación de agenda ---
        $datos['ocupacion_agenda'] = $this->safe(
            'OcupacionAgenda',
            fn() => ReportesM::OcupacionAgenda($fecha_desde, $fecha_hasta, $id_consultorio_final),
            ['doctores' => [], 'global' => [
                'minutos_teoricos' => 0, 'minutos_bloqueados' => 0,
                'minutos_disponibles' => 0, 'minutos_usados' => 0, 'ocupacion_pct' => 0,
            ]]
        );

        // --- Medicamentos más recetados ---
        $datos['medicamentos_mas_recetados'] = $this->safe(
            'MedicamentosMasRecetados',
            fn() => ReportesM::MedicamentosMasRecetados($fecha_desde, $fecha_hasta, $id_consultorio_final, 20),
            []
        );

        // --- Eficiencia consultorios (incluye ids para el click del gráfico) ---
        $consultorios = $this->safe(
            'EficienciaConsultorios',
            fn() => ReportesM::EficienciaConsultorios($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );
        $labelsCons = [];
        $dataCons   = [];
        $idsCons    = [];
        foreach ($consultorios as $c) {
            $labelsCons[] = (string) ($c['nombre'] ?? 'Sin nombre');
            $dataCons[]   = (float) ($c['eficiencia'] ?? 0);
            $idsCons[]    = (int) ($c['id'] ?? 0);
        }
        $datos['grafico_eficiencia_consultorios'] = [
            'labels' => $labelsCons,
            'data'   => $dataCons,
            'ids'    => $idsCons,
        ];

        // --- Tratamientos por consultorio ---
        $datos['tratamientos_por_consultorio'] = $this->safe(
            'TratamientosPorConsultorio',
            fn() => ReportesM::TratamientosPorConsultorio($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );

        // --- Ranking pacientes ---
        $datos['ranking_pacientes'] = $this->safe(
            'RankingPacientes',
            fn() => ReportesM::RankingPacientes($fecha_desde, $fecha_hasta, $id_consultorio_final),
            []
        );

        // --- KPIs agregados ---
        $datos['kpis_personalizados'] = $this->generarKpisPersonalizados($datos);

        return $datos;
    }

    // =====================================================================
    //  KPIs
    // =====================================================================

    private function generarKpisPersonalizados(array $datos): array
    {
        $w          = $datos['widgets']             ?? [];
        $eficiencia = $datos['eficiencia_doctores'] ?? [];
        $ausentismo = $datos['tasa_ausentismo']     ?? [];
        $espera     = $datos['tiempo_espera_sala']  ?? [];
        $ocupacion  = $datos['ocupacion_agenda']['global'] ?? [];
        $mix        = $datos['mix_cobertura']       ?? [];

        $total       = (int) ($w['total_citas']       ?? 0);
        $completadas = (int) ($w['citas_completadas'] ?? 0);

        // Ausentismo agregado del período
        $ausTotal = 0;
        $ausCitas = 0;
        foreach ($ausentismo as $a) {
            $ausTotal += (int) ($a['ausentismo_total'] ?? 0);
            $ausCitas += (int) ($a['total_citas']      ?? 0);
        }
        $tasaAusentismo = $ausCitas > 0 ? round(($ausTotal / $ausCitas) * 100, 2) : 0;

        // Espera promedio ponderada
        $esperaSum   = 0.0;
        $esperaCitas = 0;
        $esperaP90   = 0;
        foreach ($espera as $e) {
            $esperaSum   += (float) ($e['espera_promedio'] ?? 0) * (int) ($e['citas_medidas'] ?? 0);
            $esperaCitas += (int) ($e['citas_medidas'] ?? 0);
            $esperaP90    = max($esperaP90, (int) ($e['espera_p90'] ?? 0));
        }
        $esperaProm = $esperaCitas > 0 ? round($esperaSum / $esperaCitas, 1) : 0;

        $eficienciaProm = 0;
        if (!empty($eficiencia)) {
            $eficienciaProm = round(
                array_sum(array_column($eficiencia, 'eficiencia')) / count($eficiencia),
                2
            );
        }

        $tasaCompletacion = $total > 0 ? round(($completadas / $total) * 100, 2) : 0;
        $tasaCancelacion  = (float) ($w['tasa_cancelacion'] ?? 0);

        $doctorTop = $eficiencia[0] ?? null;

        $pctParticular = 0;
        if (!empty($mix) && !empty($mix[0]['detalle'])) {
            foreach ($mix[0]['detalle'] as $d) {
                if (($d['cobertura'] ?? '') === 'Particular') {
                    $pctParticular = (float) ($d['pct'] ?? 0);
                    break;
                }
            }
        }

        return [
            'tasa_completacion'            => $tasaCompletacion,
            'tasa_cancelacion'             => $tasaCancelacion,
            'tasa_ausentismo'              => $tasaAusentismo,
            'eficiencia_promedio_doctores' => $eficienciaProm,
            'ocupacion_agenda_pct'         => (float) ($ocupacion['ocupacion_pct'] ?? 0),
            'espera_promedio_min'          => $esperaProm,
            'espera_p90_min'               => $esperaP90,
            'pct_particular'               => $pctParticular,
            'total_citas'                  => $total,
            'doctor_mas_eficiente'         => $doctorTop['doctor']     ?? 'N/A',
            'eficiencia_doctor_top'        => $doctorTop['eficiencia'] ?? 0,
            'minutos_totales_ocupados'     => (int) array_sum(array_column($eficiencia, 'minutos_ocupados')),
        ];
    }

    // =====================================================================
    //  AUTORIZACIÓN Y HELPERS PRIVADOS
    // =====================================================================

    /**
     * Lanza ReporteNoAutorizadoException si el usuario no es
     * Administrador ni Secretario.
     */
    private function requerirRolAdministrativo(): void
    {
        $rol = $_SESSION['rol'] ?? null;
        if (!in_array($rol, ['Administrador', 'Secretario'], true)) {
            throw new ReporteNoAutorizadoException(
                'Los reportes son de acceso exclusivo para personal administrativo.'
            );
        }
    }

    /**
     * Resuelve qué consultorio puede ver el usuario según su rol:
     *  - Secretario    → forzado a su propio consultorio
     *  - Administrador → puede filtrar por cualquiera
     *  - Otros roles   → excepción (no autorizado)
     */
    private function resolverConsultorio(?int $id_filtro): ?int
    {
        $this->requerirRolAdministrativo();

        if ($_SESSION['rol'] === 'Secretario') {
            $propio = (int) ($_SESSION['id_consultorio'] ?? 0);
            return $propio > 0 ? $propio : null;
        }
        return ($id_filtro !== null && $id_filtro > 0) ? $id_filtro : null;
    }

    /** Valida formato Y-m-d y que la fecha exista realmente. */
    private function validarFecha(mixed $fecha): bool
    {
        if (!is_string($fecha) || $fecha === '') {
            return false;
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        return $dt !== false && $dt->format('Y-m-d') === $fecha;
    }

    /** Ejecuta $fn y degrada cualquier ReporteException a $default. */
    private function safe(string $metodo, callable $fn, mixed $default = null): mixed
    {
        try {
            return $fn();
        } catch (ReporteException $e) {
            error_log(sprintf(
                '[ReportesC::%s] %s: %s',
                $metodo,
                get_class($e),
                $e->getMessage()
            ));
            return $default;
        }
    }

    // =====================================================================
    //  CONSULTORIOS
    // =====================================================================

    public function ObtenerListaConsultoriosC(): array
    {
        $this->requerirRolAdministrativo();

        return $this->safe(
            'ObtenerListaConsultorios',
            fn() => ReportesM::ObtenerListaConsultorios(),
            []
        );
    }

    // =====================================================================
    //  RANKING DOCTORES
    // =====================================================================

    public function RankingDoctoresC(array $data, int $limite = 2): array
    {
        if (empty($data)) {
            return ['top' => [], 'bottom' => []];
        }
        $top    = array_slice($data, 0, $limite);
        $bottom = array_slice($data, -$limite);
        return [
            'top'    => $top,
            'bottom' => array_reverse($bottom),
        ];
    }

    // =====================================================================
    //  EXPORT EXCEL
    // =====================================================================

    public function manejarExportarExcelGET(): void
    {
        try {
            $this->requerirRolAdministrativo();

            $fecha_desde    = filter_input(INPUT_GET, 'fecha_desde');
            $fecha_hasta    = filter_input(INPUT_GET, 'fecha_hasta');
            $id_consultorio = filter_input(
                INPUT_GET,
                'id_consultorio',
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            ) ?: null;

            $mes = filter_input(INPUT_GET, 'mes');
            if (is_string($mes) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $mes)) {
                $fecha_desde = $mes.'-01';
                $fecha_hasta = date('Y-m-t',strtotime($fecha_desde));
            }
            if (!$this->validarFecha($fecha_desde) || !$this->validarFecha($fecha_hasta) || $fecha_desde>$fecha_hasta) {
                http_response_code(400);
                exit('Parámetros de fecha inválidos.');
            }

            $datos = $this->obtenerDatosCompletosReporte($fecha_desde, $fecha_hasta, $id_consultorio);

            if (empty($datos['widgets']['total_citas'])) {
                http_response_code(404);
                exit('Sin datos para exportar.');
            }

            (new Clinica\Db(ConexionBD::getInstancia()))->auditar('Exportar Excel','reportes');
            $datos['periodo'] = date('d/m/Y',strtotime($fecha_desde)).' – '.date('d/m/Y',strtotime($fecha_hasta));
            ExcelHelper::exportarReporteEjecutivo($datos, 'reporte');
        } catch (ReporteNoAutorizadoException $e) {
            http_response_code(403);
            exit($e->getMessage());
        } catch (Throwable $e) {
            error_log('[ReportesC::manejarExportarExcelGET] ' . $e->getMessage());
            http_response_code(500);
            exit('Error interno al generar el reporte.');
        }
    }

    // =====================================================================
    //  AJAX PACIENTE
    // =====================================================================

    public function ObtenerPerfilPacienteAjaxC($id_paciente, $desde, $hasta): array
    {
        try {
            $this->requerirRolAdministrativo();
        } catch (ReporteNoAutorizadoException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }

        $id = filter_var($id_paciente, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            return ['success' => false, 'error' => 'ID inválido'];
        }

        $desde = $this->validarFecha($desde) ? $desde : date('Y-m-01');
        $hasta = $this->validarFecha($hasta) ? $hasta : date('Y-m-t');

        try {
            $perfil = ReportesM::ObtenerPerfilCompletoPaciente($id, $desde, $hasta);
            return $perfil
                ? ['success' => true,  'datos' => $perfil]
                : ['success' => false, 'error' => 'Paciente no encontrado'];
        } catch (ReporteDatosInvalidosException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (ReportePersistenciaException $e) {
            error_log('[ReportesC::ObtenerPerfilPacienteAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error al obtener datos'];
        }
    }
}