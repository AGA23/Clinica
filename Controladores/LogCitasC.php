<?php

class LogCitasC {

    // =========================================================================
    //  VER LOGS
    // =========================================================================
    public function VerLogsCitasC() {
        return (new LogCitasM())->VerLogsCitasM();
    }

    // =========================================================================
    //  REGISTRAR UN CAMBIO EN EL HISTORIAL
    // =========================================================================
    public function RegistrarCambioCitaC($id_cita, $campo, $valor_anterior, $valor_nuevo) {
        
        // 1. Datos del Usuario
        $nombre = $_SESSION["nombre"] ?? 'Sistema';
        $apellido = $_SESSION["apellido"] ?? '';
        $usuario_nombre_completo = trim($nombre . ' ' . $apellido);
        
        $id_usuario = $_SESSION["id"] ?? 0;
        $rol_usuario = $_SESSION["rol"] ?? 'Automatizado';

        // 2. Datos de Auditoría Forense (IP y Navegador)
        $ip_usuario = $_SERVER['REMOTE_ADDR'] ?? 'Desconocida';
        $navegador = $_SERVER['HTTP_USER_AGENT'] ?? 'Desconocido';

        // 3. Envío al Modelo (MVC Estricto)
        return (new LogCitasM())->RegistrarCambioCitaM(
            $id_cita,
            $campo,
            $valor_anterior,
            $valor_nuevo,
            $usuario_nombre_completo,
            $id_usuario,
            $rol_usuario,
            $ip_usuario,
            $navegador
        );
    }
}