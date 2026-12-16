<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;

class ExcelHelper {

    // ==================== COLORES CORPORATIVOS ====================
    const HEADER_PRINCIPAL = 'FF2C3E50';     // Azul oscuro
    const HEADER_SECUNDARIO = 'FF3498DB';   // Azul claro
    const SUCCESS = 'FF27AE60';             // Verde
    const WARNING = 'FFF39C12';             // Naranja/Amarillo
    const DANGER = 'FFE74C3C';              // Rojo
    const INFO = 'FF16A085';                // Teal
    const GRIS_CLARO = 'FFEAEDED';          // Gris para filas
    const BLANCO = 'FFFFFFFF';              // Blanco puro

    /**
     * ============================================================================
     * MÉTODO PRINCIPAL - EXPORTA REPORTE COMPLETO
     * ============================================================================
     */
    public static function exportarReporteEjecutivo($datos, $label) {
        try {
            $spreadsheet = new Spreadsheet();
            $binder = new \PhpOffice\PhpSpreadsheet\Cell\StringValueBinder();
            $binder->setNumericConversion(false)->setNullConversion(false)->setBooleanConversion(false)->setFormulaConversion(true);
            $spreadsheet->setValueBinder($binder);
            $spreadsheet->getProperties()
                ->setCreator("Sistema Clínico")
                ->setTitle("Reporte Ejecutivo");

            if ($spreadsheet->getSheetCount() > 0) {
                $spreadsheet->removeSheetByIndex(0);
            }

            self::crearHojaDashboard($spreadsheet, $datos);
            self::crearHojaEficienciaDoctores($spreadsheet, $datos);
            self::crearHojaPacientes($spreadsheet, $datos);
            self::crearHojaTratamientos($spreadsheet, $datos);
            self::crearHojaConsultorios($spreadsheet, $datos);
            self::crearHojaKPIs($spreadsheet, $datos);

            $spreadsheet->setActiveSheetIndex(0);

            if (ob_get_length()) ob_end_clean();
            
            $fecha = date('d-m-Y_H-i-s');
            $filename = "Reporte_Ejecutivo_{$label}_{$fecha}.xlsx";
            
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header("Content-Disposition: attachment;filename=\"{$filename}\"");
            header('Cache-Control: no-store, private');
            header('Pragma: no-cache');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            exit();

        } catch (Exception $e) {
            error_log("ExcelHelper Error: " . $e->getMessage());
            if (ob_get_length()) ob_end_clean();
            http_response_code(500);
            die("No se pudo generar el reporte.");
        }
    }

    // ==================== HOJA 1: DASHBOARD EJECUTIVO ====================
    private static function crearHojaDashboard(Spreadsheet $spreadsheet, $datos) {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('📊 Dashboard');

        $w = $datos['widgets'] ?? [];
        $fila = 1;

        self::agregarTitulo($sheet, 'REPORTE EJECUTIVO CLÍNICO', $fila);

        $sheet->setCellValue("A{$fila}", "Período: " . ($datos['periodo'] ?? date('d/m/Y')));
        $sheet->getStyle("A{$fila}")->getFont()->setSize(10)->setItalic(true);
        $fila += 2;

        $kpis = [
            ['Total Citas', $w['total_citas'] ?? 0, self::SUCCESS],
            ['Completadas', $w['citas_completadas'] ?? 0, self::INFO],
            ['Canceladas', $w['citas_canceladas'] ?? 0, self::DANGER],
            ['Tasa Cancelación', ($w['tasa_cancelacion'] ?? 0) . '%', self::WARNING],
        ];

        $col = 1;
        foreach ($kpis as $kpi) {
            $colLetra = chr(64 + $col);
            self::agregarKPIGrande($sheet, $colLetra . $fila, $kpi[0] ?? '', $kpi[1] ?? '', $kpi[2] ?? self::INFO);
            $col += 2;
            if ($col > 7) {
                $fila += 3;
                $col = 1;
            }
        }

        $fila += 5;

        self::agregarSeccion($sheet, 'EFICIENCIA OPERATIVA', $fila);
        
        $eficiencia = $datos['eficiencia_doctores'] ?? [];
        $min_ocupados = array_sum(array_column($eficiencia, 'minutos_ocupados'));
        $min_cancelados = $w['minutos_cancelados'] ?? 0;
        $total_min = $min_ocupados + $min_cancelados;
        $tasa_tiempo = ($total_min > 0) ? round(($min_ocupados / $total_min) * 100, 2) : 0;

        $metricas = [
            ['Minutos Ocupados', $min_ocupados . ' min'],
            ['Minutos Perdidos', $min_cancelados . ' min'],
            ['Tasa Tiempo Útil', $tasa_tiempo . '%'],
            ['Promedio por Cita', (($min_ocupados > 0 && ($w['citas_completadas'] ?? 0) > 0) ? round($min_ocupados / $w['citas_completadas']) : 0) . ' min'],
        ];

        $sheet->setCellValue("A{$fila}", "Métrica");
        $sheet->setCellValue("B{$fila}", "Valor");
        self::estiloHeader($sheet->getStyle("A{$fila}:B{$fila}"));
        $fila++;

        foreach ($metricas as $m) {
            $sheet->setCellValue("A{$fila}", $m[0] ?? '');
            $sheet->setCellValue("B{$fila}", $m[1] ?? '');
            $fila++;
        }

        $fila += 2;

        // REEMPLAZO: Nuevas métricas en lugar de "Análisis de Pacientes"
        self::agregarSeccion($sheet, 'MÉTRICAS DE CALIDAD Y GESTIÓN', $fila);

        $kpisData = $datos['kpis_personalizados'] ?? [];
        
        $metricas_gestion = [
            ['Tasa de Ausentismo', ($kpisData['tasa_ausentismo'] ?? 0) . '%', '≤ 10%'],
            ['Espera Promedio en Sala', ($kpisData['espera_promedio_min'] ?? 0) . ' min', '≤ 30 min'],
            ['Ocupación de Agenda', ($kpisData['ocupacion_agenda_pct'] ?? 0) . '%', '≥ 80%'],
            ['Citas Particulares', ($kpisData['pct_particular'] ?? 0) . '%', '-'],
        ];

        $sheet->setCellValue("A{$fila}", "Indicador");
        $sheet->setCellValue("B{$fila}", "Valor Actual");
        $sheet->setCellValue("C{$fila}", "Objetivo");
        self::estiloHeader($sheet->getStyle("A{$fila}:C{$fila}"));
        $fila++;

        foreach ($metricas_gestion as $mg) {
            $sheet->setCellValue("A{$fila}", $mg[0]);
            $sheet->setCellValue("B{$fila}", $mg[1]);
            $sheet->setCellValue("C{$fila}", $mg[2]);
            $fila++;
        }

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(20);
    }

    // ==================== HOJA 2: EFICIENCIA DE DOCTORES ====================
    private static function crearHojaEficienciaDoctores(Spreadsheet $spreadsheet, $datos) {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('👨‍⚕️ Doctores');

        $eficiencia = $datos['eficiencia_doctores'] ?? [];
        $ranking = $datos['ranking_doctores'] ?? ['top' => [], 'bottom' => []];

        $fila = 1;
        self::agregarTitulo($sheet, 'ANÁLISIS DE DESEMPEÑO DE DOCTORES', $fila);

        if (!empty($ranking['top'])) {
            $fila += 2;
            self::agregarSeccion($sheet, 'TOP DOCTORES (MÁXIMA EFICIENCIA)', $fila);

            $sheet->setCellValue("A{$fila}", "Doctor");
            $sheet->setCellValue("B{$fila}", "Eficiencia %");
            $sheet->setCellValue("C{$fila}", "Min. Ocupados");
            $sheet->setCellValue("D{$fila}", "Min. Base");
            self::estiloHeader($sheet->getStyle("A{$fila}:D{$fila}"));
            $fila++;

            foreach ($ranking['top'] as $doc) {
                $sheet->setCellValue("A{$fila}", $doc['doctor'] ?? 'N/A');
                $sheet->setCellValue("B{$fila}", $doc['eficiencia'] ?? 0);
                $sheet->setCellValue("C{$fila}", $doc['minutos_ocupados'] ?? 0);
                $sheet->setCellValue("D{$fila}", $doc['minutos_base'] ?? 0);

                $sheet->getStyle("B{$fila}")->getFont()->setColor(new Color(self::SUCCESS));
                $sheet->getStyle("B{$fila}")->getFont()->setBold(true);
                $fila++;
            }
        }

        $fila += 2;
        self::agregarSeccion($sheet, 'RANKING COMPLETO DE DOCTORES', $fila);

        // FIX: citas_completadas ya no viene en EficienciaDoctores, usamos minutos_ocupados y cancelados
        $sheet->setCellValue("A{$fila}", "Doctor");
        $sheet->setCellValue("B{$fila}", "Eficiencia %");
        $sheet->setCellValue("C{$fila}", "Min. Ocupados");
        $sheet->setCellValue("D{$fila}", "Min. Cancelados");
        $sheet->setCellValue("E{$fila}", "Min. Base");
        self::estiloHeader($sheet->getStyle("A{$fila}:E{$fila}"));
        $fila++;

        foreach ($eficiencia as $doc) {
            $sheet->setCellValue("A{$fila}", $doc['doctor'] ?? 'N/A');
            $sheet->setCellValue("B{$fila}", $doc['eficiencia'] ?? 0);
            $sheet->setCellValue("C{$fila}", $doc['minutos_ocupados'] ?? 0);
            $sheet->setCellValue("D{$fila}", $doc['minutos_cancelados'] ?? 0);
            $sheet->setCellValue("E{$fila}", $doc['minutos_base'] ?? 0);

            $ef = (float)($doc['eficiencia'] ?? 0);
            if ($ef >= 80) {
                $color = self::SUCCESS;
            } elseif ($ef >= 60) {
                $color = self::WARNING;
            } else {
                $color = self::DANGER;
            }
            $sheet->getStyle("B{$fila}")->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($color));
            $sheet->getStyle("B{$fila}")->getFont()->setColor(new Color(self::BLANCO))->setBold(true);
            $fila++;
        }

        foreach (['A' => 25, 'B' => 15, 'C' => 15, 'D' => 18, 'E' => 18] as $col => $ancho) {
            $sheet->getColumnDimension($col)->setWidth($ancho);
        }
    }

    // ==================== HOJA 3: PACIENTES ====================
    private static function crearHojaPacientes(Spreadsheet $spreadsheet, $datos) {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('👥 Pacientes');

        $pacientes = $datos['ranking_pacientes'] ?? [];
        $mix = $datos['mix_cobertura'] ?? [];

        $fila = 1;
        self::agregarTitulo($sheet, 'ANÁLISIS DE PACIENTES Y COBERTURA', $fila);

        // REEMPLAZO: Mix de Cobertura en lugar de Nuevos vs Recurrentes
        if (!empty($mix)) {
            $fila += 2;
            self::agregarSeccion($sheet, 'MIX DE COBERTURA (ÚLTIMO PERÍODO)', $fila);

            $sheet->setCellValue("A{$fila}", "Cobertura");
            $sheet->setCellValue("B{$fila}", "Citas");
            $sheet->setCellValue("C{$fila}", "Porcentaje");
            self::estiloHeader($sheet->getStyle("A{$fila}:C{$fila}"));
            $fila++;

            $ultimoMix = $mix[0] ?? [];
            foreach (($ultimoMix['detalle'] ?? []) as $m) {
                $sheet->setCellValue("A{$fila}", $m['cobertura'] ?? 'N/A');
                $sheet->setCellValue("B{$fila}", $m['citas'] ?? 0);
                $sheet->setCellValue("C{$fila}", ($m['pct'] ?? 0) . '%');
                $fila++;
            }
            $fila += 2;
        }

        self::agregarSeccion($sheet, 'TOP 10 PACIENTES MÁS FRECUENTES', $fila);

        $sheet->setCellValue("A{$fila}", "Paciente");
        $sheet->setCellValue("B{$fila}", "Total Citas");
        $sheet->setCellValue("C{$fila}", "Completadas");
        $sheet->setCellValue("D{$fila}", "Canceladas");
        $sheet->setCellValue("E{$fila}", "Tasa Asistencia");
        self::estiloHeader($sheet->getStyle("A{$fila}:E{$fila}"));
        $fila++;

        $contador = 0;
        foreach ($pacientes as $pac) {
            if ($contador >= 10) break;

            $sheet->setCellValue("A{$fila}", ($pac['apellido'] ?? '') . ', ' . ($pac['nombre'] ?? ''));
            $sheet->setCellValue("B{$fila}", $pac['total_citas'] ?? 0);
            $sheet->setCellValue("C{$fila}", $pac['completadas'] ?? 0);
            $sheet->setCellValue("D{$fila}", $pac['canceladas'] ?? 0);
            $tasa = isset($pac['tasa_asistencia']) ? $pac['tasa_asistencia'] . '%' : '0%';
            $sheet->setCellValue("E{$fila}", $tasa);
            
            $fila++;
            $contador++;
        }

        foreach (['A' => 30, 'B' => 15, 'C' => 15, 'D' => 15, 'E' => 18] as $col => $ancho) {
            $sheet->getColumnDimension($col)->setWidth($ancho);
        }
    }

    // ==================== HOJA 4: TRATAMIENTOS Y MEDICAMENTOS ====================
    private static function crearHojaTratamientos(Spreadsheet $spreadsheet, $datos) {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('💊 Tratamientos');

        $tratamientos = $datos['tratamientos_por_consultorio'] ?? [];
        $bloqueos = $datos['impacto_bloqueos'] ?? [];
        $medicamentos = $datos['medicamentos_mas_recetados'] ?? [];

        $fila = 1;
        self::agregarTitulo($sheet, 'TRATAMIENTOS, BLOQUEOS Y MEDICAMENTOS', $fila);

        // ========== TRATAMIENTOS POR CONSULTORIO ==========
        $fila += 2;
        self::agregarSeccion($sheet, 'TRATAMIENTOS MÁS UTILIZADOS', $fila);

        $sheet->setCellValue("A{$fila}", "Consultorio");
        $sheet->setCellValue("B{$fila}", "Tratamiento");
        $sheet->setCellValue("C{$fila}", "Pacientes Atendidos");
        self::estiloHeader($sheet->getStyle("A{$fila}:C{$fila}"));
        $fila++;

        $hay_tratamientos_activos = false;

        if (!empty($tratamientos)) {
            foreach ($tratamientos as $consultorio_data) {
                $nombre_cons = $consultorio_data['nombre_consultorio'] ?? 'Sin Consultorio Asignado';
                $tratamientos_raw = $consultorio_data['tratamientos'] ?? [];

                $tratamientos_activos = array_filter($tratamientos_raw, function($t) {
                    return isset($t['cantidad_pacientes']) && (int)$t['cantidad_pacientes'] > 0;
                });

                if (empty($tratamientos_activos)) continue;

                $hay_tratamientos_activos = true;
                $primer_trat = true;

                foreach ($tratamientos_activos as $trat) {
                    if ($primer_trat) {
                        $sheet->setCellValue("A{$fila}", $nombre_cons);
                        $primer_trat = false;
                    } else {
                        $sheet->setCellValue("A{$fila}", "");
                    }

                    $sheet->setCellValue("B{$fila}", $trat['nombre'] ?? '');
                    $sheet->setCellValue("C{$fila}", (int)$trat['cantidad_pacientes']);
                    
                    $cant = (int)$trat['cantidad_pacientes'];
                    $color = $cant > 10 ? self::SUCCESS : self::INFO;
                    $sheet->getStyle("C{$fila}")->getFont()->setColor(new Color($color))->setBold(true);
                    $fila++;
                }
            }
        }

        if (!$hay_tratamientos_activos) {
            $sheet->setCellValue("A{$fila}", "No se registraron tratamientos con pacientes atendidos.");
            $sheet->mergeCells("A{$fila}:C{$fila}");
            $fila++;
        }

        // ========== IMPACTO DE BLOQUEOS ==========
        if (!empty($bloqueos)) {
            $fila += 3;
            self::agregarSeccion($sheet, 'IMPACTO DE BLOQUEOS POR DOCTOR', $fila);

            // FIX: adaptar las claves a las devueltas por ReportesM::ImpactoBloqueosPorDoctor
            $sheet->setCellValue("A{$fila}", "Doctor");
            $sheet->setCellValue("B{$fila}", "Min. Bloqueados");
            $sheet->setCellValue("C{$fila}", "Min. Teóricos");
            $sheet->setCellValue("D{$fila}", "% Bloqueado");
            self::estiloHeader($sheet->getStyle("A{$fila}:D{$fila}"));
            $fila++;

            foreach ($bloqueos as $b) {
                $sheet->setCellValue("A{$fila}", $b['doctor'] ?? '');
                $sheet->setCellValue("B{$fila}", $b['minutos_bloqueados'] ?? 0);
                $sheet->setCellValue("C{$fila}", $b['minutos_teoricos'] ?? 0);
                $porcentaje = ($b['porcentaje_bloqueado'] ?? 0);
                $sheet->setCellValue("D{$fila}", $porcentaje . '%');
                
                if ($porcentaje > 20) {
                    $color = self::DANGER;
                } elseif ($porcentaje > 10) {
                    $color = self::WARNING;
                } else {
                    $color = self::SUCCESS;
                }
                $sheet->getStyle("D{$fila}")->getFont()->setColor(new Color($color))->setBold(true);
                $fila++;
            }
        }

        // ========== MEDICAMENTOS MÁS RECETADOS (NUEVO) ==========
        if (!empty($medicamentos)) {
            $fila += 3;
            self::agregarSeccion($sheet, 'TOP MEDICAMENTOS RECETADOS', $fila);

            $sheet->setCellValue("A{$fila}", "Medicamento");
            $sheet->setCellValue("B{$fila}", "Presentación");
            $sheet->setCellValue("C{$fila}", "Total Recetas");
            $sheet->setCellValue("D{$fila}", "Atenciones");
            self::estiloHeader($sheet->getStyle("A{$fila}:D{$fila}"));
            $fila++;

            foreach ($medicamentos as $m) {
                $sheet->setCellValue("A{$fila}", $m['medicamento'] ?? '');
                $sheet->setCellValue("B{$fila}", $m['presentacion'] ?? '');
                $sheet->setCellValue("C{$fila}", $m['total_recetas'] ?? 0);
                $sheet->setCellValue("D{$fila}", $m['total_atenciones'] ?? 0);
                $fila++;
            }
        }

        foreach (['A' => 28, 'B' => 32, 'C' => 20, 'D' => 20] as $col => $ancho) {
            $sheet->getColumnDimension($col)->setWidth($ancho);
        }
    }

    // ==================== HOJA 5: CONSULTORIOS ====================
    private static function crearHojaConsultorios(Spreadsheet $spreadsheet, $datos) {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('🏥 Consultorios');

        $cons_data = $datos['grafico_eficiencia_consultorios'] ?? ['labels' => [], 'data' => []];

        $fila = 1;
        self::agregarTitulo($sheet, 'EFICIENCIA POR CONSULTORIO', $fila);

        if (empty($cons_data['labels'])) {
            $fila += 2;
            $sheet->setCellValue("A{$fila}", "Sin datos de consultorios en el período.");
            return;
        }

        $fila += 2;
        self::agregarSeccion($sheet, 'RANKING DE CONSULTORIOS', $fila);

        $sheet->setCellValue("A{$fila}", "Consultorio");
        $sheet->setCellValue("B{$fila}", "Eficiencia %");
        $sheet->setCellValue("C{$fila}", "Estado");
        self::estiloHeader($sheet->getStyle("A{$fila}:C{$fila}"));
        $fila++;

        $labels = $cons_data['labels'] ?? [];
        $data = $cons_data['data'] ?? [];

        foreach ($labels as $i => $label) {
            $ef = $data[$i] ?? 0;

            $sheet->setCellValue("A{$fila}", $label);
            $sheet->setCellValue("B{$fila}", $ef);

            if ($ef >= 80) {
                $estado = '✓ Óptimo';
                $color = self::SUCCESS;
            } elseif ($ef >= 60) {
                $estado = '⚠ Bueno';
                $color = self::WARNING;
            } else {
                $estado = '✗ Requiere atención';
                $color = self::DANGER;
            }

            $sheet->setCellValue("C{$fila}", $estado);
            $sheet->getStyle("B{$fila}:C{$fila}")->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($color));
            $sheet->getStyle("B{$fila}:C{$fila}")->getFont()->setColor(new Color(self::BLANCO))->setBold(true);

            $fila++;
        }

        foreach (['A' => 30, 'B' => 18, 'C' => 25] as $col => $ancho) {
            $sheet->getColumnDimension($col)->setWidth($ancho);
        }
    }

    // ==================== HOJA 6: KPIs AVANZADOS ====================
    private static function crearHojaKPIs(Spreadsheet $spreadsheet, $datos) {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('📈 KPIs');

        $kpis = $datos['kpis_personalizados'] ?? [];
        $w = $datos['widgets'] ?? [];

        $fila = 1;
        self::agregarTitulo($sheet, 'KPIs PERSONALIZADOS Y MÉTRICAS CLAVE', $fila);

        // ========== MÉTRICAS DE CITAS ==========
        $fila += 2;
        self::agregarSeccion($sheet, 'MÉTRICAS DE CITAS', $fila);

        $metricas_citas = [
            ['Tasa de Completación', ($kpis['tasa_completacion'] ?? 0) . '%', '≥ 85%'],
            ['Tasa de Cancelación', ($kpis['tasa_cancelacion'] ?? 0) . '%', '≤ 15%'],
            ['Tasa de Ausentismo', ($kpis['tasa_ausentismo'] ?? 0) . '%', '≤ 10%'],
            ['Total de Citas', $w['total_citas'] ?? 0, '-'],
        ];

        $sheet->setCellValue("A{$fila}", "Métrica");
        $sheet->setCellValue("B{$fila}", "Valor");
        $sheet->setCellValue("C{$fila}", "Meta");
        self::estiloHeader($sheet->getStyle("A{$fila}:C{$fila}"));
        $fila++;

        foreach ($metricas_citas as $m) {
            $sheet->setCellValue("A{$fila}", $m[0] ?? '');
            $sheet->setCellValue("B{$fila}", $m[1] ?? '');
            $sheet->setCellValue("C{$fila}", $m[2] ?? '');
            $fila++;
        }

        // ========== MÉTRICAS DE EFICIENCIA Y OPERATIVAS ==========
        $fila += 2;
        self::agregarSeccion($sheet, 'MÉTRICAS OPERATIVAS', $fila);

        $metricas_operativas = [
            ['Eficiencia Promedio Doctores', ($kpis['eficiencia_promedio_doctores'] ?? 0) . '%', '≥ 75%'],
            ['Ocupación de Agenda', ($kpis['ocupacion_agenda_pct'] ?? 0) . '%', '≥ 80%'],
            ['Espera Promedio en Sala', ($kpis['espera_promedio_min'] ?? 0) . ' min', '≤ 30 min'],
            ['Espera P90 (Peor caso)', ($kpis['espera_p90_min'] ?? 0) . ' min', '-'],
            ['Citas Particulares', ($kpis['pct_particular'] ?? 0) . '%', '-']
        ];

        $sheet->setCellValue("A{$fila}", "Métrica");
        $sheet->setCellValue("B{$fila}", "Valor");
        $sheet->setCellValue("C{$fila}", "Meta");
        self::estiloHeader($sheet->getStyle("A{$fila}:C{$fila}"));
        $fila++;

        foreach ($metricas_operativas as $m) {
            $sheet->setCellValue("A{$fila}", $m[0] ?? '');
            $sheet->setCellValue("B{$fila}", $m[1] ?? '');
            $sheet->setCellValue("C{$fila}", $m[2] ?? '');
            $fila++;
        }

        // ========== ANÁLISIS Y CONCLUSIONES ==========
        $fila += 2;
        self::agregarSeccion($sheet, 'EVALUACIÓN Y RECOMENDACIONES', $fila);

        $tasa_comp = (float)($kpis['tasa_completacion'] ?? 0);
        $eficiencia_prom = (float)($kpis['eficiencia_promedio_doctores'] ?? 0);
        $ausentismo = (float)($kpis['tasa_ausentismo'] ?? 0);

        $evaluaciones = [];

        if ($tasa_comp >= 85) {
            $evaluaciones[] = ['✅ Tasa de Completación', 'Óptima (≥85%)', 'Mantener el desempeño actual'];
        } elseif ($tasa_comp >= 75) {
            $evaluaciones[] = ['⚠️  Tasa de Completación', 'Adecuada (75-84%)', 'Revisar causas de cancelaciones'];
        } else {
            $evaluaciones[] = ['❌ Tasa de Completación', 'Por mejorar (<75%)', 'Implementar plan de mejora'];
        }

        if ($eficiencia_prom >= 75) {
            $evaluaciones[] = ['✅ Eficiencia Promedio', 'Óptima (≥75%)', 'Excelente desempeño del equipo'];
        } else {
            $evaluaciones[] = ['⚠️  Eficiencia Promedio', 'Por mejorar (<75%)', 'Capacitación y seguimiento recomendado'];
        }

        if ($ausentismo <= 10) {
            $evaluaciones[] = ['✅ Tasa de Ausentismo', 'Buena (≤10%)', 'Políticas de recordatorio efectivas'];
        } else {
            $evaluaciones[] = ['⚠️  Tasa de Ausentismo', 'Por mejorar (>10%)', 'Reforzar recordatorios y confirmación'];
        }

        $sheet->setCellValue("A{$fila}", "Aspecto");
        $sheet->setCellValue("B{$fila}", "Estado");
        $sheet->setCellValue("C{$fila}", "Recomendación");
        self::estiloHeader($sheet->getStyle("A{$fila}:C{$fila}"));
        $fila++;

        foreach ($evaluaciones as $eval) {
            $sheet->setCellValue("A{$fila}", $eval[0] ?? '');
            $sheet->setCellValue("B{$fila}", $eval[1] ?? '');
            $sheet->setCellValue("C{$fila}", $eval[2] ?? '');
            $fila++;
        }

        foreach (['A' => 35, 'B' => 25, 'C' => 35] as $col => $ancho) {
            $sheet->getColumnDimension($col)->setWidth($ancho);
        }
    }

    // ==================== FUNCIONES AUXILIARES ====================
    private static function agregarTitulo($sheet, $texto, &$fila) {
        $sheet->mergeCells("A{$fila}:F{$fila}");
        $sheet->setCellValue("A{$fila}", $texto);

        $style = $sheet->getStyle("A{$fila}");
        $style->getFont()->setSize(16)->setBold(true)->setColor(new Color(self::BLANCO));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::HEADER_PRINCIPAL));
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getRowDimension($fila)->setRowHeight(25);
        $fila += 2;
    }

    private static function agregarSeccion($sheet, $texto, &$fila) {
        $sheet->setCellValue("A{$fila}", $texto);

        $style = $sheet->getStyle("A{$fila}");
        $style->getFont()->setSize(12)->setBold(true)->setColor(new Color(self::BLANCO));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::HEADER_SECUNDARIO));

        $sheet->getRowDimension($fila)->setRowHeight(18);
        $fila++;
    }

    private static function agregarKPIGrande($sheet, $celda, $titulo, $valor, $color) {
        $sheet->setCellValue($celda, $valor);

        $style = $sheet->getStyle($celda);
        $style->getFont()->setSize(20)->setBold(true)->setColor(new Color(self::BLANCO));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($color));
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getRowDimension(substr($celda, 1))->setRowHeight(45);

        $colNum = ord(substr($celda, 0, 1));
        $fila = (int)substr($celda, 1) + 1;
        $colLet = chr($colNum);
        $sheet->setCellValue("{$colLet}{$fila}", $titulo);
        $sheet->getStyle("{$colLet}{$fila}")->getFont()->setSize(10)->setBold(true);
        $sheet->getStyle("{$colLet}{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private static function estiloHeader($style) {
        $style->getFont()->setBold(true)->setSize(11)->setColor(new Color(self::BLANCO));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::HEADER_SECUNDARIO));
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }
}