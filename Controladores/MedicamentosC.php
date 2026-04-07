<?php


class MedicamentosC {

    // =========================================================================
    //  LECTURA DE DATOS
    // =========================================================================
    
    public function ListarMedicamentosC() {
        return (new MedicamentosM())->ListarFarmacosM();
    }

    
    public function ObtenerAprobadosC() {
        return (new MedicamentosM())->ObtenerTodasPresentacionesAprobadasM();
    }

    public function ObtenerPresentacionesAgrupadasC() {
        return MedicamentosM::ObtenerPresentacionesAprobadasAgrupadasM();
    }
    // =========================================================================
    //  CREAR FÁRMACO (Solo Administrador)
    // =========================================================================
    public function CrearFarmacoC() {
        if (isset($_POST["crear_farmaco"])) {
            
            if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
                AlertasHelper::redirigir("medicamentos", "Acción no permitida.", "danger", "mensaje_medicamentos");
            }

            $nombre_generico = trim($_POST['nombre_generico']);

            if (empty($nombre_generico)) {
                AlertasHelper::redirigir("medicamentos", "Error: El nombre del fármaco no puede estar vacío.", "warning", "mensaje_medicamentos");
            }

            $resultado = (new MedicamentosM())->CrearFarmacoM($nombre_generico);

            if ($resultado === true) {
                AlertasHelper::redirigir("medicamentos", "Fármaco genérico creado correctamente.", "success", "mensaje_medicamentos");
            } elseif ($resultado === 'duplicado') {
                AlertasHelper::redirigir("medicamentos", "Error: Ya existe un fármaco con ese nombre.", "warning", "mensaje_medicamentos");
            } else {
                AlertasHelper::redirigir("medicamentos", "Ocurrió un error al crear el fármaco.", "danger", "mensaje_medicamentos");
            }
        }
    }
    
    // =========================================================================
    //  MÉTODOS AJAX (Eliminar)
    // =========================================================================
    public function EliminarFarmacoC($id_farmaco) {
        if (empty($id_farmaco) || !is_numeric($id_farmaco)) {
            return ['success' => false, 'error' => 'ID de fármaco no proporcionado.'];
        }

        if ((new MedicamentosM())->EliminarFarmacoM($id_farmaco)) {
            return ['success' => true];
        }
        return ['success' => false, 'error' => 'No se pudo eliminar. Es posible que ya esté siendo usado en recetas.'];
    }
}