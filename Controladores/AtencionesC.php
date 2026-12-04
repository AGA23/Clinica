<?php
declare(strict_types=1);

class AtencionesC {

    // =========================================================================
    // OBTENER ESTADO ACTUAL DE LA ATENCIÓN
    // =========================================================================
    
    public function ObtenerAtencionCompletaAjaxC($id_cita): array {
        $idCita = filter_var($id_cita, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idCita === false) {
            return ['success' => false, 'error' => 'ID de cita inválido.'];
        }

        try {
            $atencion = AtencionesM::ObtenerAtencionPorCitaM((int)$idCita);
            
            // Si no existe atención, la creamos
            if (!$atencion) {
                AtencionesM::IniciarAtencionM((int)$idCita);
                $atencion = AtencionesM::ObtenerAtencionPorCitaM((int)$idCita);
            }

            if ($atencion) {
                $tratamientos = AtencionesM::ObtenerTratamientosAtencionM((int)$atencion['id']);
                $medicamentos = AtencionesM::ObtenerMedicamentosAtencionM((int)$atencion['id']);
                
                return [
                    'success' => true,
                    'atencion' => $atencion,
                    'tratamientos' => $tratamientos,
                    'medicamentos' => $medicamentos
                ];
            }

            return ['success' => false, 'error' => 'No se pudo iniciar la historia clínica para esta cita.'];

        } catch (AtencionDatosInvalidosException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (AtencionException $e) {
            error_log('[AtencionesC::ObtenerAtencionCompletaAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al procesar la atención.'];
        }
    }

    // =========================================================================
    // GUARDAR DATOS CLÍNICOS
    // =========================================================================

    public function GuardarSignosVitalesAjaxC($datosPost): array {
        // FIX: Se eliminó FILTER_SANITIZE_STRING (obsoleto en PHP 8.1, removido en 8.2)
        $datos = [
            'id_atencion'      => (int)($datosPost['id_atencion'] ?? 0),
            'peso'             => !empty($datosPost['peso']) ? (float)$datosPost['peso'] : null,
            'talla'            => !empty($datosPost['talla']) ? (int)$datosPost['talla'] : null,
            'presion_arterial' => trim((string)($datosPost['presion_arterial'] ?? '')),
            'observaciones'    => trim((string)($datosPost['observaciones'] ?? ''))
        ];

        if ($datos['id_atencion'] <= 0) {
            return ['success' => false, 'error' => 'ID de atención inválido.'];
        }

        try {
            AtencionesM::GuardarSignosVitalesM($datos);
            return ['success' => true];
        } catch (AtencionDatosInvalidosException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (AtencionException $e) {
            error_log('[AtencionesC::GuardarSignosVitalesAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al guardar signos vitales.'];
        }
    }

    // =========================================================================
    // GESTIÓN DE TRATAMIENTOS Y MEDICAMENTOS EN LA CITA
    // =========================================================================

    public function AgregarTratamientoAjaxC($id_atencion, $id_tratamiento): array {
        if (!$id_atencion || !$id_tratamiento) {
            return ['success' => false, 'error' => 'Datos incompletos.'];
        }
        
        try {
            AtencionesM::AgregarTratamientoAtencionM((int)$id_atencion, (int)$id_tratamiento);
            return ['success' => true];
        } catch (AtencionDatosInvalidosException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (AtencionException $e) {
            error_log('[AtencionesC::AgregarTratamientoAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al agregar tratamiento.'];
        }
    }

    public function QuitarTratamientoAjaxC($id_registro): array {
        if (!$id_registro) {
            return ['success' => false, 'error' => 'Datos incompletos.'];
        }
        
        try {
            AtencionesM::QuitarTratamientoAtencionM((int)$id_registro);
            return ['success' => true];
        } catch (AtencionDatosInvalidosException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (AtencionException $e) {
            error_log('[AtencionesC::QuitarTratamientoAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al quitar tratamiento.'];
        }
    }

    public function AgregarMedicamentoAjaxC($datosPost): array {
        $id_presentacion = !empty($datosPost['id_presentacion']) ? (int)$datosPost['id_presentacion'] : null;
        // FIX: Sin FILTER_SANITIZE_STRING
        $nombre_manual   = !empty($datosPost['nombre_manual']) ? trim((string)$datosPost['nombre_manual']) : null;

        // Validación base: O usa el catálogo, o escribe a mano, no ambos ni ninguno.
        if ((!$id_presentacion && !$nombre_manual) || ($id_presentacion && $nombre_manual)) {
            return ['success' => false, 'error' => 'Debe seleccionar un medicamento del catálogo o escribir uno manual, no ambos.'];
        }

        $datos = [
            'id_atencion'     => (int)($datosPost['id_atencion'] ?? 0),
            'id_presentacion' => $id_presentacion,
            'nombre_manual'   => $nombre_manual,
            'dosis'           => trim((string)($datosPost['dosis'] ?? '')),
            'frecuencia'      => trim((string)($datosPost['frecuencia'] ?? '')),
            'instrucciones'   => trim((string)($datosPost['instrucciones'] ?? '')),
            'fecha_inicio'    => !empty($datosPost['fecha_inicio']) ? $datosPost['fecha_inicio'] : null,
            'fecha_fin'       => !empty($datosPost['fecha_fin']) ? $datosPost['fecha_fin'] : null
        ];

        if ($datos['id_atencion'] <= 0) {
            return ['success' => false, 'error' => 'ID de atención inválido.'];
        }

        try {
            AtencionesM::AgregarMedicamentoAtencionM($datos);
            return ['success' => true];
        } catch (AtencionDatosInvalidosException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (AtencionException $e) {
            error_log('[AtencionesC::AgregarMedicamentoAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al recetar medicamento.'];
        }
    }

    public function QuitarMedicamentoAjaxC($id_registro): array {
        if (!$id_registro) {
            return ['success' => false, 'error' => 'Datos incompletos.'];
        }
        
        try {
            AtencionesM::QuitarMedicamentoAtencionM((int)$id_registro);
            return ['success' => true];
        } catch (AtencionDatosInvalidosException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (AtencionException $e) {
            error_log('[AtencionesC::QuitarMedicamentoAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al quitar medicamento.'];
        }
    }
}