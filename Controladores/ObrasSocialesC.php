<?php

class ObrasSocialesC {

    // =========================================================================
    // OBTENER DATOS (LECTURA)
    // =========================================================================
    
    static public function ObtenerTodasC() {
        // Llama al modelo directamente sin pasar el nombre de la tabla
        return ObrasSocialesM::ObtenerTodasM();
    }
    
    // NOTA: ObtenerNombrePorCitaC se ha eliminado.
    // La tabla 'citas' ahora guarda el 'obra_social_snapshot' directamente.

    static public function ObtenerPlanesPorOSC($id_os) {
        if (!is_numeric($id_os) || $id_os <= 0) return [];
        return ObrasSocialesM::VerPlanesM($id_os);
    }

    // =========================================================================
    // GESTIÓN DE OBRAS SOCIALES
    // =========================================================================

    public function CrearObraSocialC() {
        if (isset($_POST["nombre_nuevo"])) {
            
            // Validacion regex para evitar caracteres peligrosos
            if (preg_match('/^[a-zA-Z0-9ñÑáéíóúÁÉÍÓÚ .-]+$/', $_POST["nombre_nuevo"])) {
                
                $datos = array(
                    "nombre" => trim($_POST["nombre_nuevo"]),
                    "sigla"  => trim($_POST["sigla_nuevo"]),
                    "tipo"   => trim($_POST["tipo_nuevo"]),
                    "cuit"   => trim($_POST["cuit_nuevo"])
                );

                if (ObrasSocialesM::CrearObraSocialM($datos)) {
                    AlertasHelper::redirigir("obras-sociales", "Obra social guardada correctamente.", "success", "mensaje_obras");
                } else {
                    AlertasHelper::redirigir("obras-sociales", "Error al guardar. Puede que el nombre ya exista.", "danger", "mensaje_obras");
                }
            } else {
                AlertasHelper::redirigir("obras-sociales", "El nombre no puede llevar caracteres especiales.", "warning", "mensaje_obras");
            }
        }
    }

    public function EditarObraSocialC() {
        if (isset($_POST["id_editar"])) {
            
            if (preg_match('/^[a-zA-Z0-9ñÑáéíóúÁÉÍÓÚ .-]+$/', $_POST["nombre_editar"])) {
                
                $datos = array(
                    "id"     => $_POST["id_editar"],
                    "nombre" => trim($_POST["nombre_editar"]),
                    "sigla"  => trim($_POST["sigla_editar"]),
                    "tipo"   => trim($_POST["tipo_editar"]),
                    "cuit"   => trim($_POST["cuit_editar"])
                );

                if (ObrasSocialesM::EditarObraSocialM($datos)) {
                    AlertasHelper::redirigir("obras-sociales", "Obra social actualizada correctamente.", "success", "mensaje_obras");
                } else {
                    AlertasHelper::redirigir("obras-sociales", "Error al actualizar en la base de datos.", "danger", "mensaje_obras");
                }
            } else {
                AlertasHelper::redirigir("obras-sociales", "Error en los datos ingresados.", "warning", "mensaje_obras");
            }
        }
    }

    public function BorrarObraSocialC() {
        if (isset($_GET["idObraSocial"])) {
            $id = filter_var($_GET["idObraSocial"], FILTER_VALIDATE_INT);

            // Proteger ID 1 ("Particular") asumiendo que es vital para el sistema
            if ($id == 1) { 
                AlertasHelper::redirigir("obras-sociales", "No se puede eliminar la opción Particular.", "danger", "mensaje_obras");
                return;
            }

            if (ObrasSocialesM::BorrarObraSocialM($id)) {
                AlertasHelper::redirigir("obras-sociales", "Acción realizada con éxito.", "success", "mensaje_obras");
            } else {
                // Mensaje ajustado por el Soft-Delete
                AlertasHelper::redirigir("obras-sociales", "No se pudo eliminar. Si está en uso, ha sido desactivada.", "warning", "mensaje_obras");
            }
        }
    }

    // =========================================================================
    // GESTIÓN DE PLANES ASOCIADOS
    // =========================================================================

    public function CrearPlanC() {
        if (isset($_POST["nuevo_plan_nombre"])) {
            
            if (preg_match('/^[a-zA-Z0-9ñÑáéíóúÁÉÍÓÚ .-]+$/', $_POST["nuevo_plan_nombre"])) {
                
                $datos = array(
                    "id_obra_social" => $_POST["id_os_plan"], 
                    "nombre_plan"    => trim($_POST["nuevo_plan_nombre"])
                );

                if (ObrasSocialesM::CrearPlanM($datos)) {
                    AlertasHelper::redirigir("obras-sociales", "Plan agregado correctamente.", "success", "mensaje_obras");
                } else {
                    AlertasHelper::redirigir("obras-sociales", "Error al guardar el plan.", "danger", "mensaje_obras");
                }
            } else {
                AlertasHelper::redirigir("obras-sociales", "El nombre del plan contiene caracteres inválidos.", "warning", "mensaje_obras");
            }
        }
    }

    public function BorrarPlanC() {
        if (isset($_GET["idPlan"])) {
            $id_plan = filter_var($_GET["idPlan"], FILTER_VALIDATE_INT);

            if (ObrasSocialesM::BorrarPlanM($id_plan)) {
                AlertasHelper::redirigir("obras-sociales", "Plan borrado/desactivado correctamente.", "success", "mensaje_obras");
            } else {
                AlertasHelper::redirigir("obras-sociales", "Error al procesar la acción.", "danger", "mensaje_obras");
            }
        }
    }
}