<?php

class ArchivosHelper {

    // =========================================================================
    // 📏 CONSTANTES DE TAMAÑOS MÁXIMOS RAZONABLES (En Bytes)
    // =========================================================================
    public const MAX_FIRMA_KB = 307200;    // 300 KB - Ideal para firmas PNG sin fondo
    public const MAX_FOTO_MB  = 2097152;   // 2 MB   - Ideal para avatares o fotos de perfil
    public const MAX_DOC_MB   = 5242880;   // 5 MB   - Por si en el futuro permites subir PDFs

    /**
     * Sube una imagen al servidor, validando peso, formato y eliminando la versión anterior.
     * * @param array  $archivo       El array $_FILES['nombre_input']
     * @param string $dirDestino    La carpeta donde se guardará (ej: "Vistas/img/firmas/")
     * @param string $prefijoNombre Un prefijo para el nombre (ej: "firma_1")
     * @param string $archivoViejo  Ruta del archivo anterior para borrarlo (opcional)
     * @param int    $maxBytes      Peso máximo permitido (Usa las constantes de esta clase)
     * @return string               La ruta final donde quedó el archivo
     * @throws Exception            Si la imagen es muy pesada o el formato es inválido
     */
    public static function procesarImagen($archivo, $dirDestino, $prefijoNombre, $archivoViejo = null, $maxBytes = self::MAX_FOTO_MB) {
        
        // 1. Si no subieron ningún archivo nuevo, devolvemos la ruta que ya existía
        if (empty($archivo["tmp_name"])) {
            return $archivoViejo;
        }

        // 2. Validar Peso
        if ($archivo["size"] > $maxBytes) {
            // Formatear el peso para que el mensaje sea amigable (KB o MB)
            if ($maxBytes >= 1048576) {
                $limiteLegible = number_format($maxBytes / 1048576, 1) . " MB";
            } else {
                $limiteLegible = number_format($maxBytes / 1024, 0) . " KB";
            }
            throw new Exception("El archivo es demasiado pesado. El límite máximo es de " . $limiteLegible . ".");
        }

        // 3. Validar Formato (MIME Type real, no solo la extensión)
        $tipo = mime_content_type($archivo["tmp_name"]);
        if (!in_array($tipo, ["image/png", "image/jpeg", "image/jpg"])) {
            throw new Exception("Formato inválido. Solo se permiten imágenes JPG y PNG.");
        }

        // 4. Asegurar que el directorio exista
        $dirDestino = rtrim($dirDestino, '/') . '/'; // Normaliza la barra final
        if (!file_exists($dirDestino)) {
            mkdir($dirDestino, 0755, true);
        }

        // Derivar la extensión del contenido. La ruta anterior se conserva hasta confirmar la escritura en BD.
        $info = getimagesize($archivo['tmp_name']);
        if (!$info || $info[0]*$info[1] > 16000000 || !is_uploaded_file($archivo['tmp_name'])) {
            throw new Exception('El archivo no es una imagen válida o supera los 16 megapíxeles.');
        }
        $extension = $tipo === 'image/png' ? 'png' : 'jpg';
        $nombreFinal = bin2hex(random_bytes(20)).'.'.$extension;
        $rutaFinal = $dirDestino . $nombreFinal;

        if (!move_uploaded_file($archivo["tmp_name"], $rutaFinal)) {
            throw new Exception("Error interno al mover el archivo al servidor.");
        }

        return $rutaFinal;
    }
}