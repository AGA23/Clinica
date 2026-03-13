<?php

class PlantillasCorreoC {

    // =========================================================================
    // LECTURA DE PLANTILLA (Con Fallback a HTML por Defecto)
    // =========================================================================
    public static function ObtenerPlantillaC($identificador) {
        
        // 1. Intentamos traerla de la Base de Datos
        $plantilla = PlantillasCorreoM::ObtenerPlantillaPorIdentificador($identificador);
        
        // 2. Si existe en la BD, la devolvemos tal cual
        if ($plantilla) {
            return $plantilla;
        }

        // 3. Si no existe, buscamos el archivo HTML por defecto
        // Limpiamos la variable para evitar Inyección de Directorios
        $identificador_seguro = preg_replace('/[^a-zA-Z0-9_-]/', '', $identificador);
        $rutaArchivo = ROOT_PATH . "Vistas/plantillas_default/" . $identificador_seguro . ".html";
        
        $cuerpo_html = '';
        if (file_exists($rutaArchivo)) {
            $cuerpo_html = file_get_contents($rutaArchivo);
        }

        // Devolvemos una estructura válida para que la vista no se rompa
        return [
            'identificador'      => $identificador,
            'asunto'             => 'Recordatorio de Cita Médica',
            'cuerpo_html'        => $cuerpo_html,
            'tiempo_envio_horas' => 24,
            'descripcion'        => 'Plantilla por defecto cargada desde archivo.'
        ];
    }

    // =========================================================================
    // ACTUALIZAR PLANTILLA DE CORREO
    // =========================================================================
    public function ActualizarPlantillaC() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['identificador'])) {
            
            // Seguridad: Verificar que el usuario tiene permisos para esta acción.
            if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Secretario', 'Administrador'])) {
                AlertasHelper::redirigir("plantillas-correo", "Acción no permitida. No tiene los permisos necesarios.", "danger", "mensaje_plantillas");
            }

            // Recopilar y limpiar los datos del formulario.
            $datos = [
                'identificador'      => $_POST['identificador'],
                'asunto'             => trim($_POST['asunto']),
                'cuerpo_html'        => $_POST['cuerpo_html'], 
                'tiempo_envio_horas' => filter_input(INPUT_POST, 'tiempo_envio_horas', FILTER_VALIDATE_INT)
            ];

            // Validar campos obligatorios.
            if (empty($datos['asunto']) || empty($datos['cuerpo_html']) || $datos['tiempo_envio_horas'] === false) {
                AlertasHelper::redirigir("plantillas-correo", "Error: Faltan campos obligatorios o el tiempo de envío no es válido.", "danger", "mensaje_plantillas");
            } 
            
            // Llamar al modelo y procesar respuesta.
            if (PlantillasCorreoM::ActualizarPlantillaM($datos)) {
                AlertasHelper::redirigir("plantillas-correo", "Plantilla de correo actualizada correctamente.", "success", "mensaje_plantillas");
            } else {
                AlertasHelper::redirigir("plantillas-correo", "Error: No se pudo actualizar la plantilla en la base de datos.", "danger", "mensaje_plantillas");
            }
        }
    }
}