<?php

class TratamientosC {

    // =========================================================================
    //  LECTURA DE DATOS (VISTAS)
    // =========================================================================

    public function ListarTratamientosC() {
        $id_consultorio_secretario = null;
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Secretario') {
            $id_consultorio_secretario = $_SESSION['id_consultorio'] ?? null;
        }
        
        return (new TratamientosM())->ListarTratamientosM($id_consultorio_secretario);
    }

    
    public function ObtenerPorConsultorioC($id_consultorio) {
        if (!$id_consultorio) return [];
        return (new TratamientosM())->ObtenerTratamientosPorConsultorioM($id_consultorio);
    }

    public function ListarTratamientosPorDoctorC($id_doctor) {
        if (empty($id_doctor)) {
            return [];
        }
        return TratamientosM::ListarTratamientosPorDoctorM($id_doctor);
    }
    // =========================================================================
    //  ESCRITURA (CREAR/EDITAR)
    // =========================================================================

    public function CrearTratamientoC() {
        if (isset($_POST["crear_tratamiento"])) {
            $nombre = trim(filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_SPECIAL_CHARS));
            
            if (!empty($nombre)) {
                $id_consultorio_secretario = null;
                if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Secretario') {
                    $id_consultorio_secretario = $_SESSION['id_consultorio'] ?? null;
                }

                $respuesta = (new TratamientosM())->CrearTratamientoM($nombre, $id_consultorio_secretario);
                
                if ($respuesta) {
                    AlertasHelper::redirigir("tratamientos", "¡Tratamiento creado correctamente!", "success", "mensaje_tratamientos");
                } else {
                    AlertasHelper::redirigir("tratamientos", "Error al crear. Es posible que el tratamiento ya exista.", "danger", "mensaje_tratamientos");
                }
            } else {
                AlertasHelper::redirigir("tratamientos", "El nombre no puede estar vacío.", "warning", "mensaje_tratamientos");
            }
        }
    }

    public function ActualizarTratamientoC() {
        if (isset($_POST["editar_tratamiento"])) {
            $id = filter_input(INPUT_POST, 'id_tratamiento_editar', FILTER_VALIDATE_INT);
            $nombre = trim(filter_input(INPUT_POST, 'nombre_editar', FILTER_SANITIZE_SPECIAL_CHARS));

            if (!$id) {
                AlertasHelper::redirigir("tratamientos", "ID de tratamiento no válido.", "danger", "mensaje_tratamientos");
                return;
            }

            $rol = $_SESSION['rol'] ?? '';
            $id_consultorio = $_SESSION['id_consultorio'] ?? null;
            $tratamientosM = new TratamientosM();

            if (!$tratamientosM->VerificarPertenenciaTratamientoM($id, $rol, $id_consultorio)) {
                 AlertasHelper::redirigir("tratamientos", "Error: Permiso denegado para editar este tratamiento.", "danger", "mensaje_tratamientos");
                 return;
            }

            if (!empty($nombre)) {
                $respuesta = $tratamientosM->ActualizarTratamientoM($id, $nombre);
                
                if ($respuesta) {
                    AlertasHelper::redirigir("tratamientos", "¡Tratamiento actualizado exitosamente!", "success", "mensaje_tratamientos");
                } else {
                    AlertasHelper::redirigir("tratamientos", "Error al guardar los cambios en la base de datos.", "danger", "mensaje_tratamientos");
                }
            } else {
                AlertasHelper::redirigir("tratamientos", "El nombre no puede estar vacío.", "warning", "mensaje_tratamientos");
            }
        }
    }

    // =========================================================================
    //  MÉTODOS PARA PETICIONES AJAX
    // =========================================================================
    
    public function ObtenerTratamientoAjaxC($id) {
        if (!$id) {
            return ['success' => false, 'error' => 'ID de tratamiento inválido.'];
        }
        
        $rol = $_SESSION['rol'] ?? '';
        $id_consultorio = $_SESSION['id_consultorio'] ?? null;
        $tratamientosM = new TratamientosM();

        if (!$tratamientosM->VerificarPertenenciaTratamientoM($id, $rol, $id_consultorio)) {
            return ['success' => false, 'error' => 'Permiso denegado sobre este tratamiento.'];
        }

        $tratamiento = $tratamientosM->ObtenerTratamientoM($id);
        
        if ($tratamiento) {
            return ['success' => true, 'datos' => $tratamiento];
        } else {
            return ['success' => false, 'error' => 'El tratamiento no existe en la base de datos.'];
        }
    }

    public function BorrarTratamientoAjaxC($id) {
        if (!$id) {
            return ['success' => false, 'error' => 'ID de tratamiento inválido.'];
        }

        $rol = $_SESSION['rol'] ?? '';
        $id_consultorio = $_SESSION['id_consultorio'] ?? null;
        $tratamientosM = new TratamientosM();

        if (!$tratamientosM->VerificarPertenenciaTratamientoM($id, $rol, $id_consultorio)) {
            return ['success' => false, 'error' => 'Permiso denegado para eliminar este tratamiento.'];
        }

        $resultado = $tratamientosM->BorrarTratamientoM($id);
        
        if ($resultado) {
            return ['success' => true];
        } else {
            return ['success' => false, 'error' => 'No se pudo eliminar. Es posible que ya esté asignado a una cita o consultorio.'];
        }
    }
}