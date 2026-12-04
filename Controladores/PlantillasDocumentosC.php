<?php

class PlantillasDocumentosC {

    // =========================================================================
    // LECTURA DE DATOS
    // =========================================================================
    
    public function ListarPlantillasC() {
        $listaFinal = [];

        // 1. Inyectamos las plantillas base del sistema (Archivos HTML)
        $listaFinal[] = [
            "id" => "def_receta", 
            "titulo" => "Plantilla Original", 
            "tipo" => "receta", 
            "origen" => "sistema"
        ];
        $listaFinal[] = [
            "id" => "def_certificado", 
            "titulo" => "Plantilla Original", 
            "tipo" => "certificado", 
            "origen" => "sistema"
        ];
        $listaFinal[] = [
            "id" => "def_orden", 
            "titulo" => "Plantilla Original", 
            "tipo" => "orden", 
            "origen" => "sistema"
        ];
        // ADAPTACIÓN: Nueva plantilla base para la Hoja de Servicio
        $listaFinal[] = [
            "id" => "def_hoja_servicio", 
            "titulo" => "Plantilla Original", 
            "tipo" => "hoja_servicio", 
            "origen" => "sistema"
        ];

        // 2. Obtenemos las de la base de datos
        $plantillasDB = PlantillasDocumentosM::ListarPlantillasM();
        if (is_array($plantillasDB)) {
            foreach ($plantillasDB as $fila) {
                $fila["origen"] = "bd";
                $listaFinal[] = $fila;
            }
        }

        return $listaFinal;
    }

    public function ObtenerPlantillaPorIdC($id) {
        // Si el ID empieza con "def_", es un archivo físico del sistema
        if (strpos($id, 'def_') === 0) {
            $tipo = str_replace('def_', '', $id);
            return [
                'id' => $id,
                'titulo' => 'Plantilla Original',
                'tipo' => $tipo,
                'contenido' => $this->ObtenerEjemploPlantillaC($tipo)
            ];
        }
        
        // Si no, es un ID numérico de la Base de Datos
        return PlantillasDocumentosM::ObtenerPlantillaPorIdM($id);
    }

    public function ObtenerEjemploPlantillaC($tipo) {
        // Limpiamos la variable para evitar Inyección de Directorios
        $tipo_seguro = preg_replace('/[^a-zA-Z0-9_-]/', '', $tipo);
        $rutaArchivo = ROOT_PATH . "Vistas/plantillas_default/" . $tipo_seguro . ".html";
        
        if (file_exists($rutaArchivo)) {
            return file_get_contents($rutaArchivo);
        }
        
        return '<div class="alert alert-warning">Plantilla predeterminada no encontrada. Se creará un documento en blanco.</div>';
    }

    public function ObtenerPlaceholdersC($tipo) {
        // Estas son las variables mágicas que el usuario puede usar en el editor
        $placeholders = [
            "receta" => [
                '{URL_LOGO_CLINICA}', '{CLINICA_NOMBRE}','{CLINICA_CUIT}','{SEDE_DIRECCION}','{SEDE_TELEFONO}','{SEDE_EMAIL}',
                '{DOCTOR_NOMBRE}','{MATRICULA_NACIONAL}','{MATRICULA_PROVINCIAL}','{URL_FIRMA_DOCTOR}',
                '{PACIENTE_NOMBRE}','{PACIENTE_DNI}', '{OBRA_SOCIAL}', '{AFILIADO_NUMERO}', '{AFILIADO_PLAN}',
                '{FECHA_EMISION}','{DIAGNOSTICO}','{LISTA_MEDICAMENTOS}','{INDICACIONES_ADICIONALES}'
            ],
            "certificado" => [
                '{URL_LOGO_CLINICA}', '{CLINICA_NOMBRE}','{CLINICA_CUIT}','{SEDE_DIRECCION}','{SEDE_TELEFONO}','{SEDE_EMAIL}',
                '{DOCTOR_NOMBRE}','{MATRICULA_NACIONAL}','{MATRICULA_PROVINCIAL}','{URL_FIRMA_DOCTOR}',
                '{PACIENTE_NOMBRE}','{PACIENTE_DNI}', '{OBRA_SOCIAL}', '{AFILIADO_NUMERO}', '{AFILIADO_PLAN}',
                '{FECHA_EMISION}','{DIAGNOSTICO}','{DIAS_REPOSO}','{FECHA_INICIO_REPOSO}','{FECHA_FIN_REPOSO}'
            ],
            "orden" => [
                '{URL_LOGO_CLINICA}', '{CLINICA_NOMBRE}','{CLINICA_CUIT}','{SEDE_DIRECCION}','{SEDE_TELEFONO}','{SEDE_EMAIL}',
                '{DOCTOR_NOMBRE}','{MATRICULA_NACIONAL}','{MATRICULA_PROVINCIAL}','{URL_FIRMA_DOCTOR}',
                '{PACIENTE_NOMBRE}','{PACIENTE_DNI}', '{OBRA_SOCIAL}', '{AFILIADO_NUMERO}', '{AFILIADO_PLAN}',
                '{FECHA_EMISION}','{DIAGNOSTICO}','{DETALLE_ORDEN}', '{LISTA_ESTUDIOS_SOLICITADOS}'
            ],
            // CORRECCIÓN: Actualizado con las variables exactas de tu diseño HTML
            "hoja_servicio" => [
                '{LOGO_CLINICA}', '{CLINICA_NOMBRE}', '{CLINICA_CUIT}', '{SEDE_DIRECCION}', '{SEDE_TELEFONO}', '{SEDE_EMAIL}',
                '{NUMERO_SERVICIO}', '{FECHA_SERVICIO}', 
                '{PACIENTE_NOMBRE}', '{PACIENTE_DNI}', '{OBRA_SOCIAL}', '{AFILIADO_NUMERO}', '{AFILIADO_PLAN}',
                '{TIPO_ATENCION}', '{LISTA_TRATAMIENTOS}', '{DETALLE_ATENCION}', '{OBSERVACIONES}',
                '{DOCTOR_NOMBRE}', '{MATRICULA_NACIONAL}', '{MATRICULA_PROVINCIAL}', '{URL_FIRMA_DOCTOR}'
            ]
        ];
        return $placeholders[$tipo] ?? [];
    }

    // =========================================================================
    // CREAR Y ACTUALIZAR
    // =========================================================================
    
    public function CrearPlantillaC() {
        if (isset($_POST["tituloCrear"])) {
            if (preg_match('/^[a-zA-Z0-9ñÑáéíóúÁÉÍÓÚ \-_]+$/', $_POST["tituloCrear"])) { // Permitir guiones medios y bajos
                $datos = [
                    "titulo"    => trim($_POST["tituloCrear"]),
                    "tipo"      => $_POST["tipoCrear"],
                    "contenido" => $_POST["contenidoCrear"]
                ];

                if (PlantillasDocumentosM::CrearPlantillaM($datos)) {
                    AlertasHelper::redirigir("plantillas-documentos", "¡La plantilla ha sido creada!", "success", "mensaje_documentos");
                } else {
                    AlertasHelper::redirigir("plantillas-documentos", "Error al crear la plantilla.", "danger", "mensaje_documentos");
                }
            } else {
                AlertasHelper::redirigir("plantillas-documentos", "¡El título no admite ciertos caracteres especiales!", "warning", "mensaje_documentos");
            }
        }
    }

    public function ActualizarPlantillaC() {
        if (isset($_POST["idPlantillaEditar"])) {
            
            // Blindaje: Prevenir que alguien intente forzar el guardado de un archivo del sistema
            if (!is_numeric($_POST["idPlantillaEditar"])) {
                AlertasHelper::redirigir("plantillas-documentos", "Las plantillas del sistema son de solo lectura.", "warning", "mensaje_documentos");
                return;
            }

            if (preg_match('/^[a-zA-Z0-9ñÑáéíóúÁÉÍÓÚ \-_]+$/', $_POST["tituloEditar"])) { // Permitir guiones
                $datos = [
                    "id"        => filter_input(INPUT_POST, "idPlantillaEditar", FILTER_VALIDATE_INT),
                    "titulo"    => trim($_POST["tituloEditar"]),
                    "tipo"      => $_POST["tipoEditar"],
                    "contenido" => $_POST["contenidoEditar"] 
                ];

                if (PlantillasDocumentosM::ActualizarPlantillaM($datos)) {
                    AlertasHelper::redirigir("plantillas-documentos", "¡Actualización exitosa!", "success", "mensaje_documentos");
                } else {
                    AlertasHelper::redirigir("plantillas-documentos", "Error al guardar los cambios.", "danger", "mensaje_documentos");
                }
            } else {
                AlertasHelper::redirigir("plantillas-documentos", "¡El título no admite ciertos caracteres especiales!", "warning", "mensaje_documentos");
            }
        }
    }

    // =========================================================================
    // BORRAR (Llamado vía AJAX)
    // =========================================================================
    public function BorrarPlantillaC($id) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $respuesta = PlantillasDocumentosM::BorrarPlantillaM($id);
            // ADAPTACIÓN: Devolvemos el formato ['success' => true/false] que espera el archivo AJAX.
            if ($respuesta) {
                return ['success' => true];
            }
        }
        return ['success' => false, 'error' => 'No se pudo eliminar la plantilla.'];
    }
}