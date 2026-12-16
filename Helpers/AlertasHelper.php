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
        if (preg_match('/SQLSTATE|PDOException|Stack trace/i', $mensaje)) {
            $mensaje = 'No se pudo completar la operación. Revisá los datos o contactá al administrador.';
        }
        $_SESSION[$nombreVariableSesion] = $mensaje;
        $_SESSION["tipo_" . $nombreVariableSesion] = $tipo;
        if (!preg_match('/^[a-zA-Z0-9-]+$/D', $ruta)) $ruta = 'inicio';
        header('Location: ' . BASE_URL . $ruta, true, 303);
        exit;
    }
}
