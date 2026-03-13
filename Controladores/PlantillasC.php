<?php

class PlantillasC {

    // =========================================================================
    //  MÉTODOS DE CONSULTA PARA VISTAS
    // =========================================================================
    
    /*
     * Obtiene la lista de plantillas para los selectores según su tipo.
     */
    public function MostrarPlantillasC($tipo) {
        if (empty($tipo)) {
            return [];
        }
        return PlantillasM::ObtenerPlantillasPorTipoM($tipo);
    }

    // =========================================================================
    //  MÉTODOS AJAX
    // =========================================================================
    
    /*
     * Obtiene el contenido HTML/Texto de una plantilla para inyectarlo en el editor.
     */
    public function ObtenerContenidoAjaxC($id_plantilla) {
        if (!$id_plantilla || $id_plantilla <= 0) {
            return ['success' => false, 'error' => 'ID de plantilla inválido.'];
        }
        
        $plantilla = PlantillasM::ObtenerContenidoPlantillaM($id_plantilla);
        
        if ($plantilla && isset($plantilla['contenido'])) {
            return ['success' => true, 'contenido' => $plantilla['contenido']];
        } else {
            return ['success' => false, 'error' => 'Contenido de plantilla no encontrado.'];
        }
    }
}