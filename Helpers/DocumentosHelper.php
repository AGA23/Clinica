<?php

class DocumentosHelper {

    public static function ProcesarTextosPDF($doctor, $paciente, $infoClinica, $infoSede, $cert_tpl, $receta_tpl, $obs, $ind, $receta_items, $orden_tpl = '', $datosExtra = []) {
        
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
            '{OBRA_SOCIAL}',       // <-- INCLUIDO
            '{AFILIADO_NUMERO}',   // <-- INCLUIDO
            '{AFILIADO_PLAN}',     // <-- INCLUIDO
            '{DIAGNOSTICO}',
            '{LISTA_MEDICAMENTOS}',
            '{INDICACIONES_ADICIONALES}',
            '{DIAS_REPOSO}',
            '{FECHA_INICIO_REPOSO}',
            '{FECHA_FIN_REPOSO}',
            '{URL_FIRMA_DOCTOR}'
        ];

        // Preparar variables seguras
        $nombreDocCompleto = trim(($doctor["nombre"] ?? '') . ' ' . ($doctor["apellido"] ?? ''));
        $nombrePacCompleto = trim(($paciente["nombre"] ?? '') . ' ' . ($paciente["apellido"] ?? ''));
        $fechaActual       = date('d/m/Y');
        
        // Extraemos la obra social (Los inyectó CitasC.php)
        $obraSocial = !empty($paciente["nombre_obra_social"]) ? $paciente["nombre_obra_social"] : (!empty($paciente["cobertura"]) ? $paciente["cobertura"] : 'Particular');
        $numAfiliado = !empty($paciente["numero_afiliado"]) ? $paciente["numero_afiliado"] : (!empty($paciente["nro_afiliado"]) ? $paciente["nro_afiliado"] : 'S/D');
        $planAfil = !empty($paciente["plan"]) ? $paciente["plan"] : 'S/D';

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
            $firmaBase64                  
        ];

        // --- 5. LIMPIEZA DE HTML ---
        $cert_tpl   = htmlspecialchars_decode($cert_tpl ?? '');
        $receta_tpl = htmlspecialchars_decode($receta_tpl ?? '');
        $orden_tpl  = htmlspecialchars_decode($orden_tpl ?? '');

        // Generar UUIDs
        $cert_uuid   = trim($cert_tpl) !== '' ? self::generar_uuid() : null;
        $receta_uuid = trim($receta_tpl) !== '' ? self::generar_uuid() : null;
        $orden_uuid  = trim($orden_tpl) !== '' ? self::generar_uuid() : null;

        return [
            'certificado_texto' => $cert_uuid ? str_replace($placeholders, $replacements, $cert_tpl) : null,
            'receta_texto'      => $receta_uuid ? str_replace($placeholders, $replacements, $receta_tpl) : null,
            'orden_texto'       => $orden_uuid ? str_replace($placeholders, $replacements, $orden_tpl) : null,
            
            'certificado_uuid'  => $cert_uuid,
            'receta_uuid'       => $receta_uuid,
            'orden_uuid'        => $orden_uuid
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

    public static function generar_uuid() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}