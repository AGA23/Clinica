<?php

require_once __DIR__ . '/../Modelos/ReportesM.php';

class ReportesC {

    // =========================================================================
    // OBTENCIÓN DE DATOS (DASHBOARD)
    // =========================================================================
    public function obtenerDatosCompletosReporte($fecha_desde, $fecha_hasta, $id_consultorio_filtro = null) {
        $id_consultorio_final = null;
        
        // Reglas de negocio: El Secretario solo ve su consultorio, el Admin ve el que filtra (o todos)
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Secretario') {
            $id_consultorio_final = $_SESSION['id_consultorio'] ?? null;
        } elseif (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Administrador') {
            $id_consultorio_final = $id_consultorio_filtro;
        }

        $datos = [];
        
        // 1. Obtención de datos crudos desde el Modelo
        $datos['widgets']               = ReportesM::WidgetsPorConsultorioSeleccion($fecha_desde, $fecha_hasta, $id_consultorio_final);
        $datos['analisis_pacientes']    = ReportesM::AnalisisDetalladoPacientes($fecha_desde, $fecha_hasta, $id_consultorio_final);
        $datos['analisis_tratamientos'] = ReportesM::AnalisisDetalladoTratamientos($fecha_desde, $fecha_hasta, $id_consultorio_final);
        $datos['horarios_cancel']       = ReportesM::HorariosConMasCancelaciones($fecha_desde, $fecha_hasta, $id_consultorio_final);
        $datos['bloqueos_doctores']     = ReportesM::DoctoresConMasBloqueos($fecha_desde, $fecha_hasta, $id_consultorio_final);

        // 2. Formateo de flujo para gráficos (Líneas)
        $flujo_pacientes_raw = ReportesM::FlujoPacientesPorPeriodo($fecha_desde, $fecha_hasta, $id_consultorio_final);
        $labels_flujo = [];
        $data_flujo   = [];
        
        if (!empty($flujo_pacientes_raw)) {
            foreach ($flujo_pacientes_raw as $item) {
                $labels_flujo[] = date('M Y', strtotime($item['mes'] . '-01'));
                $data_flujo[]   = (int)$item['total'];
            }
        }
        $datos['grafico_flujo_pacientes'] = ['labels' => $labels_flujo, 'data' => $data_flujo];

        // 3. Formateo de pacientes para gráficos (Pastel)
        $pacientes_nuevos_raw = ReportesM::PacientesNuevosVsRecurrentes($fecha_desde, $fecha_hasta, $id_consultorio_final);
        $datos['grafico_pie_pacientes'] = [
            'labels' => ['Pacientes Nuevos', 'Pacientes Recurrentes'],
            'data'   => [(int)($pacientes_nuevos_raw['nuevos'] ?? 0), (int)($pacientes_nuevos_raw['recurrentes'] ?? 0)]
        ];

        return $datos;
    }

    public function ObtenerListaConsultoriosC() {
        return ReportesM::ObtenerListaConsultorios();
    }

    // =========================================================================
    // GENERACIÓN MANUAL DE REPORTES (Vista Admin)
    // =========================================================================
    public function GenerarReporteManualC($url_redirect = 'reportes-admin') {
        
        // Blindaje de seguridad
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador' || empty($_POST['mes_anio'])) {
            AlertasHelper::redirigir($url_redirect, "Acción no permitida o faltan datos.", "danger", "mensaje_reportes");
            return;
        }

        $mes_anio = filter_input(INPUT_POST, 'mes_anio', FILTER_SANITIZE_SPECIAL_CHARS);
        
        // Validación estricta del formato AAAA-MM
        if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $mes_anio, $m)) {
            AlertasHelper::redirigir($url_redirect, "Formato de fecha inválido. Use AAAA-MM.", "danger", "mensaje_reportes");
            return;
        }

        $anio = (int)$m[1];
        $mes  = (int)$m[2];

        try {
            // Se le pide al modelo que procese y guarde el reporte
            $datos_generados = ReportesM::GenerarReporteMensual($anio, $mes);

            if ($datos_generados === false) {
                throw new Exception("Error interno al interactuar con la base de datos.");
            }

            $nombreMes = DateTime::createFromFormat('!m', $mes)->format('F');

            // Si el modelo devuelve un array vacío, no hubo citas en ese mes
            if (empty($datos_generados)) {
                if (isset($_POST['exportar_excel'])) {
                    $datosCompletos = $this->obtenerDatosCompletosReporte(date("$anio-$mes-01"), date("$anio-$mes-t"));
                    ExcelHelper::exportarReporteEjecutivo($datosCompletos, "$anio-$mes");
                }
                
                AlertasHelper::redirigir($url_redirect . '?anio=' . $anio, "No se encontraron citas para $nombreMes de $anio.", "warning", "mensaje_reportes");
                return;
            }

            // Si llegamos aquí, el reporte se generó correctamente
            if (isset($_POST['exportar_excel'])) {
                $datosCompletos = $this->obtenerDatosCompletosReporte(date("$anio-$mes-01"), date("$anio-$mes-t"));
                ExcelHelper::exportarReporteEjecutivo($datosCompletos, "$anio-$mes");
            }

            AlertasHelper::redirigir($url_redirect . '?anio=' . $anio, "¡Reporte para $nombreMes de $anio generado con éxito!", "success", "mensaje_reportes");

        } catch (Exception $e) {
            error_log("ReportesC::GenerarReporteManualC - " . $e->getMessage());
            AlertasHelper::redirigir($url_redirect, "Error al generar el reporte: " . $e->getMessage(), "danger", "mensaje_reportes");
        }
    }

    // =========================================================================
    // MANEJADOR DE EXPORTACIÓN DIRECTA (Petición GET)
    // =========================================================================
    public function manejarExportarExcelGET() {
        
        // Blindaje de seguridad
        if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Administrador', 'Secretario'])) {
            http_response_code(403);
            exit("Acceso denegado.");
        }

        // Sanitización de parámetros
        $mes            = filter_input(INPUT_GET, 'mes', FILTER_SANITIZE_SPECIAL_CHARS);
        $fecha_desde    = filter_input(INPUT_GET, 'fecha_desde', FILTER_SANITIZE_SPECIAL_CHARS);
        $fecha_hasta    = filter_input(INPUT_GET, 'fecha_hasta', FILTER_SANITIZE_SPECIAL_CHARS);
        $id_consultorio = filter_input(INPUT_GET, 'id_consultorio', FILTER_SANITIZE_NUMBER_INT);

        $id_consultorio = empty($id_consultorio) ? null : $id_consultorio;
        $label = "Reporte";

        // Determinar el rango de fechas basado en si enviaron "mes" o "desde/hasta"
        if ($mes) {
            if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $mes)) {
                exit("Formato de mes inválido.");
            }
            $fecha_desde = $mes . '-01';
            $fecha_hasta = date('Y-m-t', strtotime($fecha_desde));
            $label = "Mes_" . $mes;
        } elseif ($fecha_desde && $fecha_hasta) {
            $label = date('d_m_Y', strtotime($fecha_desde)) . '_al_' . date('d_m_Y', strtotime($fecha_hasta));
        } else {
            exit("Faltan parámetros para exportar.");
        }

        // Obtener los datos
        $datos = $this->obtenerDatosCompletosReporte($fecha_desde, $fecha_hasta, $id_consultorio);

        // Validar que realmente haya algo que exportar
        if (empty($datos['widgets']['total_citas'])) {
            exit("No hay datos para exportar en este período.");
        }

        // Delegar la creación del archivo al Helper
        ExcelHelper::exportarReporteEjecutivo($datos, $label);
    }


    // =========================================================================
    //  MÉTODOS AJAX
    // =========================================================================
    
    public function ObtenerPerfilPacienteAjaxC($id_paciente, $desde, $hasta) {
        if (!$id_paciente || $id_paciente <= 0) {
            return ['success' => false, 'error' => 'ID de paciente no válido.'];
        }

        // Si no vienen fechas, aplicamos los valores por defecto del mes actual
        $desde_valido = !empty($desde) ? $desde : date('Y-m-01');
        $hasta_valido = !empty($hasta) ? $hasta : date('Y-m-t');

        $perfil = ReportesM::ObtenerPerfilAnaliticoPaciente($id_paciente, $desde_valido, $hasta_valido);
        
        if ($perfil) {
            return ['success' => true, 'datos' => $perfil];
        } else {
            return ['success' => false, 'error' => 'No se encontraron datos analíticos para este paciente en el período seleccionado.'];
        }
    }
}