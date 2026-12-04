<?php

class LogCitasC {

    // =========================================================================
    //  1) VER LOGS
    // =========================================================================
    public function VerLogsCitasC() {

        $rol = $_SESSION['rol'] ?? null;

        // Sanity check defensivo: si por alguna razón llegara un rol distinto,
        // el modelo devuelve vacío. No es autorización (eso ya pasó en el router),
        // es coherencia del contrato entre controlador y modelo.
        return (new LogCitasM())->VerLogsCitasM($rol);
    }

    // =========================================================================
    //  2) REGISTRAR UN CAMBIO EN EL HISTORIAL
    // =========================================================================
    /**
     * @param int         $id_cita
     * @param string      $campo
     * @param mixed       $valor_anterior
     * @param mixed       $valor_nuevo
     * @param string|null $motivo_cambio   Motivo declarado (obligatorio en cambios manuales)
     * @return bool
     */
    public function RegistrarCambioCitaC(
        $id_cita,
        $campo,
        $valor_anterior,
        $valor_nuevo,
        $motivo_cambio = null
    ) {

        // --- Snapshot de identidad (desde la sesión) --------------------------
        $nombre   = $_SESSION['nombre']   ?? 'Sistema';
        $apellido = $_SESSION['apellido'] ?? '';
        $usuario_nombre_completo = trim($nombre . ' ' . $apellido);
        if ($usuario_nombre_completo === '') {
            $usuario_nombre_completo = 'Sistema';
        }

        $id_usuario  = $_SESSION['id']  ?? 0;
        $rol_usuario = $_SESSION['rol'] ?? 'Automatizado';

        // --- Forense (desde el request) ---------------------------------------
        $ip_usuario = $_SERVER['REMOTE_ADDR'] ?? 'Desconocida';
        $navegador  = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? 'Desconocido', 0, 255);
        $id_sesion  = session_id() ?: null;

        // --- Advertencia por cambio manual sin motivo -------------------------
        if ($campo !== 'estado' && empty($motivo_cambio)) {
            error_log("[AUDIT_WARN][CLINICA] Cambio '{$campo}' en cita {$id_cita} sin motivo declarado (usuario {$id_usuario})");
        }

        // --- Delegar al modelo ------------------------------------------------
        $ok = (new LogCitasM())->RegistrarCambioCitaM(
            $id_cita, $campo, $valor_anterior, $valor_nuevo,
            $usuario_nombre_completo, $id_usuario, $rol_usuario,
            $ip_usuario, $navegador, $id_sesion, $motivo_cambio
        );

        // --- La auditoría NO falla en silencio --------------------------------
        if (!$ok) {
            $_SESSION['audit_error'] = 'No se pudo registrar el cambio en la auditoría clínica. Contacte al administrador.';
            error_log("[AUDIT_FAIL][CLINICA] Falló registro. Cita: {$id_cita}, Campo: {$campo}, Usuario: {$id_usuario}");
        }

        return $ok;
    }

    // =========================================================================
    //  3) VERIFICAR INTEGRIDAD DE UNA CITA
    // =========================================================================
    public function VerificarIntegridadC($id_cita) {
        return (new LogCitasM())->VerificarIntegridadM($id_cita);
    }

    // =========================================================================
    //  4) OBTENER TRAZA COMPLETA DE UNA CITA
    // =========================================================================
    public function ObtenerLogsPorCitaC($id_cita) {
        return (new LogCitasM())->ObtenerLogsPorCitaM($id_cita);
    }
}