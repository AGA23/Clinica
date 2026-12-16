<?php


class ClinicaC {

    // =========================================================================
    //  OBTENER DATOS
    // =========================================================================
    public static function VerClinicaC() {
        return ClinicaM::ObtenerDatosGlobalesM();
    }

    // =========================================================================
    //  ACTUALIZAR CONFIGURACIÓN GENERAL
    // =========================================================================
    public function ActualizarClinicaC() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_clinica'])) {
            
            // Seguridad: Solo el administrador puede modificar la clínica
            if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
                AlertasHelper::redirigir("inicio", "Acción no permitida.", "danger", "mensaje_clinica");
            }

            try {
                // 1. Procesar el logo con el Helper Universal
                $rutaLogo = ArchivosHelper::procesarImagen(
                    $_FILES['logoNuevo'] ?? [], 
                    "Vistas/img/plantilla/", 
                    "logo_" . time(), 
                    ClinicaM::ObtenerDatosGlobalesM()['logo_clinica'] ?? '',
                    ArchivosHelper::MAX_FOTO_MB 
                );

                // 2. Empaquetar los datos
                $datos = [
                    "intro"  => trim($_POST["nombre_clinica"]),
                    "cuit"   => trim($_POST["cuit_clinica"]),
                    "correo" => trim($_POST["correo_clinica"]),
                    "logo"   => $rutaLogo
                ];

                // 3. Guardar y Notificar
                if (ClinicaM::ActualizarDatosGlobalesM($datos)) {
                    AlertasHelper::redirigir("clinica", "¡Los datos de la clínica han sido actualizados!", "success", "mensaje_clinica");
                } else {
                    AlertasHelper::redirigir("clinica", "Error: No se pudieron actualizar los datos.", "danger", "mensaje_clinica");
                }

            } catch (Exception $e) {
                // Atrapa errores del ArchivosHelper (ej. "Solo se permiten JPG y PNG")
                AlertasHelper::redirigir("clinica", $e->getMessage(), "danger", "mensaje_clinica");
            }
        }
    }
}