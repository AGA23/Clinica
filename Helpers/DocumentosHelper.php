<?php

class DocumentosHelper {

    // ADAPTACIÓN: Hemos añadido $hoja_servicio_tpl, $cita y $tratamientos_aplicados a los parámetros
    public static function ProcesarTextosPDF(
        $doctor, $paciente, $infoClinica, $infoSede, 
        $cert_tpl, $receta_tpl, $obs, $ind, $receta_items, 
        $orden_tpl = '', $datosExtra = [],
        $hoja_servicio_tpl = '', $cita = [], $tratamientos_aplicados = []
    ) {
        
        // --- 1. OBTENER RUTA RAÍZ DEL PROYECTO ---
        $root = rtrim(realpath(dirname(__FILE__) . '/../'), '/\\');

        // --- 2. PROCESAR LOGO DE LA CLÍNICA ---
        $ruta_logo_db = !empty($infoClinica["logo_clinica"]) ? $infoClinica["logo_clinica"] : '';
        $logoBase64 = 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs='; 
        $debugLogo = '';

        if (empty($ruta_logo_db)) {
            $debugLogo = "<br><span style='color:red; font-size:11px; font-weight:bold;'>DEBUG: El logo no está en la BD.</span>";
        } else {
            $rutaLogoLimpia = ltrim(str_replace('\\', '/', $ruta_logo_db), '/');
            $rutaFisicaLogo = $root . '/' . $rutaLogoLimpia;

            if (file_exists($rutaFisicaLogo)) {
                $ext = strtolower(pathinfo($rutaFisicaLogo, PATHINFO_EXTENSION));
                $mime = ($ext === 'jpg') ? 'jpeg' : $ext; 
                $data = file_get_contents($rutaFisicaLogo);
                $logoBase64 = 'data:image/' . $mime . ';base64,' . base64_encode($data);
            } else {
                $debugLogo = "<br><span style='color:red; font-size:11px; font-weight:bold;'>DEBUG: No se encontró la imagen en:<br>{$rutaFisicaLogo}</span>";
            }
        }

        // --- 3. PROCESAR FIRMA DEL DOCTOR ---
        $firmaBase64 = 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=';
        if (!empty($doctor["firma_digital"])) {
            $rutaFirmaLimpia = ltrim(str_replace('\\', '/', $doctor["firma_digital"]), '/');
            $rutaFisicaFirma = $root . '/' . $rutaFirmaLimpia;

            if (file_exists($rutaFisicaFirma)) {
                $extF = strtolower(pathinfo($rutaFisicaFirma, PATHINFO_EXTENSION));
                $mimeF = ($extF === 'jpg') ? 'jpeg' : $extF;
                $dataF = file_get_contents($rutaFisicaFirma);
                $firmaBase64 = 'data:image/' . $mimeF . ';base64,' . base64_encode($dataF);
            }
        }

        // --- 4. PREPARAR DICCIONARIO DE PLACEHOLDERS ---
        // Se añadieron las nuevas variables
        $placeholders = [
            '{URL_LOGO_CLINICA}',     
            '{LOGO_CLINICA}',
            '{CLINICA_NOMBRE}',
            '{CLINICA_CUIT}', 
            '{SEDE_DIRECCION}',
            '{SEDE_TELEFONO}',
            '{SEDE_EMAIL}',
            '{FECHA_EMISION}',
            '{FECHA}',                
            '{DOCTOR_NOMBRE}',
            '{MATRICULA_NACIONAL}',
            '{MATRICULA_PROVINCIAL}',
            '{PACIENTE_NOMBRE}',
            '{PACIENTE_DNI}',
            '{OBRA_SOCIAL}',       
            '{AFILIADO_NUMERO}',   
            '{AFILIADO_PLAN}',     
            '{DIAGNOSTICO}',
            '{LISTA_MEDICAMENTOS}',
            '{INDICACIONES_ADICIONALES}',
            '{DIAS_REPOSO}',
            '{FECHA_INICIO_REPOSO}',
            '{FECHA_FIN_REPOSO}',
            '{URL_FIRMA_DOCTOR}',
            
            // NUEVOS PLACEHOLDERS (Cita y Tratamientos)
            '{FECHA_CITA}',
            '{FECHA_SERVICIO}', // Alias para fecha de cita
            '{HORA_CITA}',
            '{MOTIVO_CITA}',
            '{TIPO_ATENCION}', // Alias para motivo
            '{NUMERO_SERVICIO}',
            '{LISTA_TRATAMIENTOS}',
            '{DETALLE_ATENCION}', // Usaremos las observaciones de la atención médica
            '{OBSERVACIONES}'
        ];

        // Preparar variables seguras
        $nombreDocCompleto = trim(($doctor["nombre"] ?? '') . ' ' . ($doctor["apellido"] ?? ''));
        $nombrePacCompleto = trim(($paciente["nombre"] ?? '') . ' ' . ($paciente["apellido"] ?? ''));
        $fechaActual       = date('d/m/Y');
        
        // Datos de la Obra Social
        $obraSocial = !empty($paciente["nombre_obra_social"]) ? $paciente["nombre_obra_social"] : (!empty($paciente["cobertura"]) ? $paciente["cobertura"] : 'Particular');
        $numAfiliado = !empty($paciente["numero_afiliado"]) ? $paciente["numero_afiliado"] : (!empty($paciente["nro_afiliado"]) ? $paciente["nro_afiliado"] : 'S/D');
        $planAfil = !empty($paciente["plan"]) ? $paciente["plan"] : 'S/D';

        // Datos de la Cita
        $fechaCita = !empty($cita['inicio']) ? date('d/m/Y', strtotime($cita['inicio'])) : $fechaActual;
        $horaCita  = !empty($cita['inicio']) ? date('H:i', strtotime($cita['inicio'])) : 'S/D';
        $motivoCita = !empty($cita['motivo']) ? $cita['motivo'] : 'Consulta General';
        $numeroServicio = !empty($cita['id']) ? str_pad($cita['id'], 6, "0", STR_PAD_LEFT) : '000000';

        // Generar HTML de Tratamientos
        $htmlTratamientos = self::GenerarHtmlTratamientos($tratamientos_aplicados);

        $replacements = [
            $logoBase64, 
            $logoBase64, 
            ($infoClinica["nombre_clinica"] ?? 'Clínica Médica') . $debugLogo, 
            $infoClinica["cuit_clinica"] ?? 'S/D', 
            $infoSede["direccion"] ?? '', 
            $infoSede["telefono"] ?? '',  
            $infoSede["email"] ?? '',     
            $fechaActual,                 
            $fechaActual,                 
            $nombreDocCompleto,           
            $doctor["matricula_nacional"] ?? ($doctor["mn"] ?? 'N/A'), 
            $doctor["matricula_provincial"] ?? ($doctor["mp"] ?? 'N/A'), 
            $nombrePacCompleto,           
            ($paciente["numero_documento"] ?? 'S/D'), 
            $obraSocial,    
            $numAfiliado,   
            $planAfil,      
            nl2br(htmlspecialchars((string)$obs)), 
            $receta_items,                
            nl2br(htmlspecialchars((string)$ind)), 
            $datosExtra['dias'] ?? '0',   
            $datosExtra['inicio'] ?? $fechaActual, 
            $datosExtra['fin'] ?? $fechaActual,    
            $firmaBase64,
            
            // NUEVOS VALORES
            $fechaCita,
            $fechaCita,
            $horaCita,
            $motivoCita,
            $motivoCita,
            $numeroServicio,
            $htmlTratamientos,
            nl2br(htmlspecialchars((string)$obs)), // Detalle de atención = observaciones
            nl2br(htmlspecialchars((string)$obs))  // Observaciones
        ];

        // --- 5. LIMPIEZA DE HTML ---
        $cert_tpl   = htmlspecialchars_decode($cert_tpl ?? '');
        $receta_tpl = htmlspecialchars_decode($receta_tpl ?? '');
        $orden_tpl  = htmlspecialchars_decode($orden_tpl ?? '');
        $hoja_tpl   = htmlspecialchars_decode($hoja_servicio_tpl ?? ''); // NUEVO

        // Generar UUIDs
        $cert_uuid   = trim($cert_tpl) !== '' ? self::generar_uuid() : null;
        $receta_uuid = trim($receta_tpl) !== '' ? self::generar_uuid() : null;
        $orden_uuid  = trim($orden_tpl) !== '' ? self::generar_uuid() : null;
        $hoja_uuid   = trim($hoja_tpl) !== '' ? self::generar_uuid() : null; // NUEVO

        return [
            'certificado_texto' => $cert_uuid ? str_replace($placeholders, $replacements, $cert_tpl) : null,
            'receta_texto'      => $receta_uuid ? str_replace($placeholders, $replacements, $receta_tpl) : null,
            'orden_texto'       => $orden_uuid ? str_replace($placeholders, $replacements, $orden_tpl) : null,
            'hoja_servicio_texto' => $hoja_uuid ? str_replace($placeholders, $replacements, $hoja_tpl) : null, // NUEVO
            
            'certificado_uuid'  => $cert_uuid,
            'receta_uuid'       => $receta_uuid,
            'orden_uuid'        => $orden_uuid,
            'hoja_servicio_uuid'=> $hoja_uuid // NUEVO
        ];
    }

    public static function GenerarHtmlReceta(array $receta_items): string {
        if (empty($receta_items)) {
            return "<em>Sin medicamentos prescritos.</em>";
        }

        $html = "<ul style='padding-left: 20px; margin: 0;'>";
        foreach ($receta_items as $item) {
            $nombre     = htmlspecialchars($item['nombre_completo'] ?? '');
            $dosis      = htmlspecialchars($item['dosis'] ?? '');
            $frecuencia = htmlspecialchars($item['frecuencia'] ?? '');
            $instr      = htmlspecialchars($item['instrucciones'] ?? '');
            
            $html .= "<li style='margin-bottom: 5px;'><strong>{$nombre}</strong>";
            if ($dosis) $html .= " - {$dosis}";
            if ($frecuencia) $html .= " (Cada {$frecuencia})";
            if ($instr) $html .= "<br>Indicación: {$instr}";
            $html .= "</li>";
        }
        $html .= "</ul>";
        
        return $html;
    }

    // NUEVO MÉTODO: Formatea los tratamientos aplicados en filas de tabla HTML
    public static function GenerarHtmlTratamientos(array $tratamientos): string {
        if (empty($tratamientos)) {
            return "<tr><td colspan='3' style='padding:10px; text-align:center; border:1px solid #ddd; color:#777;'>Sin tratamientos especiales registrados en esta sesión.</td></tr>";
        }

        $html = "";
        foreach ($tratamientos as $trat) {
            // Aseguramos de que el array contenga la información. 
            // Esto requiere que el controlador envíe el nombre y duración, no solo los IDs.
            $id = htmlspecialchars($trat['id'] ?? 'S/D');
            $nombre = htmlspecialchars($trat['nombre'] ?? 'Tratamiento Desconocido');
            $duracion = htmlspecialchars($trat['duracion_minutos'] ?? '30');

            $html .= "<tr>";
            $html .= "<td style='padding:8px; text-align:center; border:1px solid #ddd;'>{$id}</td>";
            $html .= "<td style='padding:8px; text-align:left; border:1px solid #ddd;'><strong>{$nombre}</strong></td>";
            $html .= "<td style='padding:8px; text-align:center; border:1px solid #ddd;'>{$duracion} min</td>";
            $html .= "</tr>";
        }
        
        return $html;
    }

    public static function generar_uuid() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}