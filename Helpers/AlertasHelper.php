<?php

class AlertasHelper {

    /**
     * Guarda un mensaje en una variable de sesión y redirige a una ruta específica.
     * * @param string $ruta                 La URL a la que se va a redirigir (ej: "admins")
     * @param string $mensaje              El texto de la alerta
     * @param string $tipo                 El color/tipo de alerta (success, danger, warning, info)
     * @param string $nombreVariableSesion El nombre base de la variable de sesión (ej: "mensaje_admins")
     */
    public static function redirigir($ruta, $mensaje, $tipo, $nombreVariableSesion) {
        $_SESSION[$nombreVariableSesion] = $mensaje;
        $_SESSION["tipo_" . $nombreVariableSesion] = $tipo;
        
        // Redirección por JS (como lo tienes en tu sistema actual)
        echo '<script>window.location = "' . BASE_URL . $ruta . '";</script>';
        exit();
    }
}