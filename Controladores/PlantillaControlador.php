<?php

class PlantillaControlador {
    
    /**
     * Carga la vista principal (plantilla base) del sistema.
     */
    public function LlamarPlantilla() {
        
        // Si tienes una constante como ROOT_PATH en tu loader, úsala. 
        // Si no, __DIR__ es perfectamente válido.
        $ruta_absoluta = __DIR__ . "/../Vistas/plantilla.php";

        if (file_exists($ruta_absoluta)) {
            include $ruta_absoluta;
        } else {
            // En lugar de un 'echo', lanzamos una excepción para que el sistema 
            // maneje el error de forma centralizada y no rompa el diseño visual.
            throw new Exception("Error de Arquitectura: No se encuentra el archivo de la plantilla principal.");
        }
    }
}