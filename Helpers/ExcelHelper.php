<?php


use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelHelper {

    /**
     * Genera y fuerza la descarga de un Excel de Reporte Ejecutivo
     */
    public static function exportarReporteEjecutivo(array $datos_reportes, string $mes_anio) {
        
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator("Sistema Clínico")->setTitle("Reporte Ejecutivo");

        $estiloTitulo = [
            'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF2C3E50']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $estiloCabecera = [
            'font' => ['bold' => true, 'color' => ['argb' => 'FF000000']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFEAEDED']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
        ];
        $bordeThick = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['argb' => 'FFBDC3C7']]]];

        // --- HOJA 1: DASHBOARD EJECUTIVO ---
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Dashboard Ejecutivo');

        $sheet->setCellValue('A1', 'REPORTE EJECUTIVO DE RENDIMIENTO CLÍNICO');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1:D1')->applyFromArray($estiloTitulo);
        $sheet->setCellValue('A2', 'Período analizado: ' . str_replace('_', ' ', $mes_anio));
        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->getFont()->setItalic(true);

        $widgets = $datos_reportes['widgets'] ?? ['total_citas'=>0,'citas_completadas'=>0,'citas_canceladas'=>0,'tasa_cancelacion'=>0];
        $tasa_decimal = (float)($widgets['tasa_cancelacion'] ?? 0) / 100.0;

        $sheet->setCellValue('A4', 'Métricas Principales');
        $sheet->mergeCells('A4:B4');
        $sheet->getStyle('A4:B4')->applyFromArray($estiloTitulo);
        $sheet->getStyle('A4:B4')->getFill()->getStartColor()->setARGB('FF2980B9');

        $sheet->fromArray([
            ['Citas Totales', (int)($widgets['total_citas'] ?? 0)],
            ['Citas Completadas', (int)($widgets['citas_completadas'] ?? 0)],
            ['Citas Canceladas', (int)($widgets['citas_canceladas'] ?? 0)],
            ['Tasa de Cancelación', $tasa_decimal]
        ], null, 'A5');
        
        $sheet->getStyle('B8')->getNumberFormat()->setFormatCode('0.00%');
        $sheet->getStyle('A5:B8')->applyFromArray($bordeThick);
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);

        // --- HOJA 2: PACIENTES ---
        $sheetPac = $spreadsheet->createSheet(); 
        $sheetPac->setTitle('Pacientes');
        $sheetPac->setCellValue('A1', 'ANÁLISIS DE PACIENTES'); 
        $sheetPac->mergeCells('A1:E1'); 
        $sheetPac->getStyle('A1:E1')->applyFromArray($estiloTitulo);
        $sheetPac->fromArray(['Paciente', 'Visitas Completadas', 'Citas Canceladas', 'Tasa Cancelación', 'Tratamiento Frecuente'], null, 'A2');
        $sheetPac->getStyle('A2:E2')->applyFromArray($estiloCabecera);

        $data_pac = [];
        foreach ($datos_reportes['analisis_pacientes'] ?? [] as $p) {
            $data_pac[] = [($p['paciente'] ?? 'N/A').(isset($p['id_paciente']) ? " (ID:{$p['id_paciente']})" : ''), (int)($p['visitas_completadas'] ?? 0), (int)($p['citas_canceladas'] ?? 0), (float)($p['tasa_cancelacion'] ?? 0) / 100.0, $p['tratamiento_frecuente'] ?? 'N/A'];
        }
        if (!empty($data_pac)) {
            $sheetPac->fromArray($data_pac, null, 'A3');
            $sheetPac->getStyle('D3:D'.(count($data_pac)+2))->getNumberFormat()->setFormatCode('0.00%');
            $sheetPac->getStyle('A2:E'.(count($data_pac)+2))->applyFromArray($bordeThick);
        }
        foreach(range('A','E') as $col) $sheetPac->getColumnDimension($col)->setAutoSize(true);

        // --- HOJA 3: TRATAMIENTOS ---
        $sheetTrat = $spreadsheet->createSheet(); 
        $sheetTrat->setTitle('Tratamientos');
        $sheetTrat->setCellValue('A1', 'TRATAMIENTOS MÁS REALIZADOS'); 
        $sheetTrat->mergeCells('A1:C1'); 
        $sheetTrat->getStyle('A1:C1')->applyFromArray($estiloTitulo);
        $sheetTrat->getStyle('A1:C1')->getFill()->getStartColor()->setARGB('FF27AE60');
        $sheetTrat->fromArray(['Tratamiento', 'Cantidad de Usos', 'Doctor Principal'], null, 'A2');
        $sheetTrat->getStyle('A2:C2')->applyFromArray($estiloCabecera);

        $data_trat = [];
        foreach ($datos_reportes['analisis_tratamientos'] ?? [] as $t) {
            $data_trat[] = [$t['tratamiento'] ?? 'N/A', (int)($t['cantidad_usos'] ?? 0), $t['doctor_principal'] ?? 'Varios'];
        }
        if (!empty($data_trat)) {
            $sheetTrat->fromArray($data_trat, null, 'A3');
            $sheetTrat->getStyle('A2:C'.(count($data_trat)+2))->applyFromArray($bordeThick);
        }
        foreach(range('A','C') as $col) $sheetTrat->getColumnDimension($col)->setAutoSize(true);

        // --- DESCARGA ---
        $spreadsheet->setActiveSheetIndex(0);
        if (ob_get_length()) ob_clean(); // Limpia cualquier echo perdido antes de descargar
        
        $filename = 'Reporte_Clinica_' . $mes_anio . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$filename.'"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->setIncludeCharts(true);
        $writer->save('php://output');
        exit();
    }
}