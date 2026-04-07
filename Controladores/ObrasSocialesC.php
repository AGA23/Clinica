<?php


class ObrasSocialesC {

    // =========================================================================
    // OBTENER DATOS (LECTURA)
    // =========================================================================
    
    static public function ObtenerTodasC() {
        return ObrasSocialesM::ObtenerTodasM("obras_sociales");
    }
    
    static public function ObtenerNombrePorCitaC($idCita) {
        return ObrasSocialesM::ObtenerNombrePorCitaM("citas", "obras_sociales", $idCita);
    }

   static public function ObtenerPlanesPorOSC($id_os) {
    // Validamos que el ID sea numérico antes de ir al modelo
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

                if (ObrasSocialesM::CrearObraSocialM("obras_sociales", $datos)) {
                    AlertasHelper::redirigir("obras-sociales", "Obra social guardada correctamente.", "success", "mensaje_obras");
                } else {
                    AlertasHelper::redirigir("obras-sociales", "Error al guardar en la base de datos.", "danger", "mensaje_obras");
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

                if (ObrasSocialesM::EditarObraSocialM("obras_sociales", $datos)) {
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

            // Proteger ID 1 ("Particular")
            if ($id == 1) { 
                AlertasHelper::redirigir("obras-sociales", "No se puede eliminar la opción Particular.", "danger", "mensaje_obras");
            }

            if (ObrasSocialesM::BorrarObraSocialM("obras_sociales", $id)) {
                AlertasHelper::redirigir("obras-sociales", "Obra social borrada correctamente.", "success", "mensaje_obras");
            } else {
                AlertasHelper::redirigir("obras-sociales", "Error al borrar. Puede que tenga planes o pacientes asociados.", "danger", "mensaje_obras");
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
                AlertasHelper::redirigir("obras-sociales", "Plan borrado correctamente.", "success", "mensaje_obras");
            } else {
                AlertasHelper::redirigir("obras-sociales", "Error al borrar el plan.", "danger", "mensaje_obras");
            }
        }
    }
}