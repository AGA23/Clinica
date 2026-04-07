<?php

class ControladorGlobal {

    /**
     * Tarea automática (Pseudo-Cron) que marca citas como ausentes.
     * Se ejecuta en las cargas de página normales (HTML),
     * pero se bloquea en peticiones AJAX/API para no ralentizar respuestas JSON.
     */
    public static function MarcarCitasAusentesAutomatico() {
        
        // 1. Detección robusta de AJAX (jQuery) y peticiones JSON (Fetch API)
        $es_Ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        $es_json = isset($_SERVER['HTTP_ACCEPT']) && strpos(strtolower($_SERVER['HTTP_ACCEPT']), 'application/json') !== false;

        // Si el sistema detecta que es una petición invisible, cancela la ejecución
        if ($es_Ajax || $es_json) {
            return; 
        }

        // 2. Ejecutar la tarea de fondo de forma segura
        try {
            // SOLUCIÓN: Instanciar el modelo primero
            $citasModelo = new CitasM();
            $citasModelo->MarcarAusentesAutomaticoM();
            
        } catch (Exception $e) {
            // SILENCIADOR DE ERRORES FRONTEND:
            // Si la tarea falla (ej. base de datos caída), el usuario no verá el error
            // en pantalla, pero nosotros lo atrapamos en el log del servidor.
            error_log("Error crítico en Tarea Global (Marcar Ausentes): " . $e->getMessage());
        }
    }
}