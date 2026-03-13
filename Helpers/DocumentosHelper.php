<?php

class DocumentosHelper {

    /**
     * Procesa las plantillas HTML reemplazando las variables por los datos reales
     * y convierte la firma del doctor a Base64.
     */
    public static function ProcesarTextosPDF($doctor, $paciente, $infoClinica, $infoSede, $cert_tpl, $receta_tpl, $obs, $ind, $receta_items) {
        
        // 1. Generar HTML de la lista de medicamentos
        $listaMedicamentosHTML = "No se indicaron medicamentos.";
        if (!empty($receta_items)) {
            $listaMedicamentosHTML = "<ul style='padding-left: 20px; margin: 0;'>";
            foreach ($receta_items as $item) {
                $nombre = htmlspecialchars($item['nombre_completo'] ?? ($item['nombre_recetado'] ?? 'Medicamento'));
                $dosis = htmlspecialchars($item['dosis'] ?? '');
                $frecuencia = htmlspecialchars($item['frecuencia'] ?? '');
                $listaMedicamentosHTML .= "<li style='margin-bottom: 5px;'><strong>{$nombre}</strong><br>Indicación: {$dosis}, {$frecuencia}</li>";
            }
            $listaMedicamentosHTML .= "</ul>";
        }

      // 2. Procesar firma del Doctor a Base64 para que Dompdf no falle
        $rutaFirmaBase64 = ''; 
        if (!empty($doctor["firma_digital"])) {
            
            // --- NUEVO: NORMALIZADOR DE RUTAS MÁGICO ---
            // 1. Cambia las barras de Windows (\) por barras web (/)
            $ruta_limpia = str_replace('\\', '/', $doctor["firma_digital"]);
            // 2. Le quita cualquier barra (/) accidental al principio
            $ruta_limpia = ltrim($ruta_limpia, '/');
            
            // Asumiendo que la carpeta Helpers está al mismo nivel que Vistas
            $rutaFisica = __DIR__ . '/../' . $ruta_limpia; 
            
            if (file_exists($rutaFisica)) {
                $extension = pathinfo($rutaFisica, PATHINFO_EXTENSION);
                $datos_imagen = file_get_contents($rutaFisica);
                $rutaFirmaBase64 = 'data:image/' . $extension . ';base64,' . base64_encode($datos_imagen);
            } else {
                // Si el archivo físico realmente ya no existe en la carpeta, 
                // pasamos un texto vacío para que no rompa el PDF.
                $rutaFirmaBase64 = ''; 
                // Opcional: Podrías usar una imagen transparente genérica en base64 aquí
            }
        }

        // 3. Preparar datos del paciente
        $pacienteDNI = !empty($paciente["numero_documento"]) ? (($paciente["tipo_documento"] ?? 'DNI') . ' ' . $paciente["numero_documento"]) : 'N/A';

        // 4. Arrays de búsqueda y reemplazo
        $placeholders = [
            '{CLINICA_NOMBRE}', '{CLINICA_CUIT}', '{CLINICA_DIRECCION}', '{CLINICA_TELEFONO}',
            '{SEDE_NOMBRE}', '{SEDE_DIRECCION}', '{SEDE_TELEFONO}', '{SEDE_EMAIL}',
            '{DOCTOR_NOMBRE}', '{MATRICULA_NACIONAL}', '{MATRICULA_PROVINCIAL}', '{URL_FIRMA_DOCTOR}',
            '{PACIENTE_NOMBRE}', '{PACIENTE_DNI}',
            '{FECHA_EMISION}', '{DIAGNOSTICO}', '{LISTA_MEDICAMENTOS}', '{INDICACIONES_ADICIONALES}'
        ];

        $replacements = [
            $infoClinica["nombre_clinica"] ?? 'N/A', $infoClinica["cuit_clinica"] ?? 'N/A', $infoSede["direccion"] ?? 'N/A', $infoSede["telefono"] ?? 'N/A',
            $infoSede["nombre"] ?? 'N/A', $infoSede["direccion"] ?? 'N/A', $infoSede["telefono"] ?? 'N/A', $infoSede["email"] ?? 'N/A',
            ($doctor["nombre"] ?? '') . ' ' . ($doctor["apellido"] ?? ''), $doctor["matricula_nacional"] ?? 'N/A', $doctor["matricula_provincial"] ?? 'N/A',
            $rutaFirmaBase64,
            ($paciente["nombre"] ?? '') . ' ' . ($paciente["apellido"] ?? ''), $pacienteDNI,
            date('d/m/Y'), nl2br($obs),
            $listaMedicamentosHTML, nl2br(htmlspecialchars($ind))
        ];

        // 5. Retornar el array limpio con los textos procesados y sus UUIDs
        return [
            'certificado_texto' => !empty(trim($cert_tpl)) ? str_replace($placeholders, $replacements, $cert_tpl) : null,
            'certificado_uuid'  => !empty(trim($cert_tpl)) ? self::generar_uuid() : null,
            'receta_texto'      => !empty(trim($receta_tpl)) ? str_replace($placeholders, $replacements, $receta_tpl) : null,
            'receta_uuid'       => !empty(trim($receta_tpl)) ? self::generar_uuid() : null,
        ];
    }

    /**
     * Generador de UUIDs v4 (Movido aquí para limpiar el controlador)
     */
    public static function generar_uuid() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}