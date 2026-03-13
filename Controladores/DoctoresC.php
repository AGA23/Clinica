<?php

class DoctoresC {

    // =========================================================================
    //  MÉTODOS PARA OBTENER DATOS (VISTAS)
    // =========================================================================
    
    public function ListarDoctoresC() { 
        $id_consultorio_filtro = null;
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Secretario') {
            $id_consultorio_filtro = $_SESSION['id_consultorio'] ?? null;
        }
        return (new DoctoresM())->ListarDoctoresM($id_consultorio_filtro); 
    }
    
    public function ObtenerDoctorC($id) { 
        return (new DoctoresM())->ObtenerDoctorM($id); 
    }

    public function ObtenerPerfilDoctorC() {
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Doctor' && isset($_SESSION['id'])) {
            return (new DoctoresM())->ObtenerPerfilDoctorM($_SESSION['id']);
        }
        return false;
    }

    // 🟢 NUEVO MÉTODO: Soluciona el error en la vista del calendario
    public function ObtenerConsultorioDeDoctorC($id_doctor) {
        return (new DoctoresM())->ObtenerConsultorioDeDoctor($id_doctor);
    }

    // =========================================================================
    //  CREAR Y ACTUALIZAR
    // =========================================================================
    
    public function CrearDoctorC() {
        if (isset($_POST["crear_doctor"])) {
            
            $datosC = [
                "nombre" => trim($_POST["nombre"]),
                "apellido" => trim($_POST["apellido"]),
                "email" => trim($_POST["email"]),
                "sexo" => $_POST["sexo"],
                "usuario" => trim($_POST["usuario"]),
                "clave" => password_hash($_POST["clave"], PASSWORD_DEFAULT),
                "id_consultorio" => $_POST["id_consultorio"],
                "rol" => "Doctor",
                "matricula_nacional" => trim($_POST["matricula_nacional"]),
                "matricula_provincial" => trim($_POST["matricula_provincial"])
            ];

            if ((new DoctoresM())->CrearDoctorM($datosC)) {
                AlertasHelper::redirigir("doctores", "Doctor creado correctamente.", "success", "mensaje_doctores");
            } else {
                AlertasHelper::redirigir("doctores", "Error al crear. Verifique que el usuario o matrículas no existan.", "danger", "mensaje_doctores");
            }
        }
    }

    public function ActualizarDoctorC() {
        if (isset($_POST["editar_doctor"])) {
            
            $datos = [
                "id" => $_POST['id_doctor_editar'],
                "nombre" => trim($_POST['nombre_editar']),
                "apellido" => trim($_POST['apellido_editar']),
                "email" => trim($_POST['email_editar'] ?? ''),
                "usuario" => trim($_POST['usuario_editar']),
                "id_consultorio" => $_POST['id_consultorio_editar'],
                "sexo" => $_POST['sexo_editar'],
                "matricula_nacional" => trim($_POST["matricula_nacional_editar"]),
                "matricula_provincial" => trim($_POST["matricula_provincial_editar"])
            ];

            $datos["clave"] = !empty(trim($_POST['clave_editar'])) 
                              ? password_hash(trim($_POST['clave_editar']), PASSWORD_DEFAULT) 
                              : null;
            
            if ((new DoctoresM())->ActualizarDoctorM($datos)) {
                AlertasHelper::redirigir("doctores", "Doctor actualizado correctamente.", "success", "mensaje_doctores");
            } else {
                AlertasHelper::redirigir("doctores", "Error al actualizar el doctor.", "danger", "mensaje_doctores");
            }
        }
    }

    public function ActualizarPerfilDoctorC() {
        if (isset($_POST["actualizarPerfilDoctor"]) && $_POST['idDoctor'] == $_SESSION['id']) {
            try {
                $clave = !empty(trim($_POST["clave"])) 
                         ? password_hash(trim($_POST["clave"]), PASSWORD_DEFAULT) 
                         : $_POST["passwordActual"];

                $rutaFoto = ArchivosHelper::procesarImagen(
                    $_FILES["foto"] ?? [], 
                    "Vistas/img/doctores/", 
                    "doctor_" . $_POST["idDoctor"], 
                    $_POST["fotoActual"], 
                    ArchivosHelper::MAX_FOTO_MB 
                );

                $rutaFirma = ArchivosHelper::procesarImagen(
                    $_FILES["firma_digital"], 
                    "Vistas/img/firmas/", 
                    "firma_" . $_POST["idDoctor"], 
                    $_POST["firmaActual"], 
                    ArchivosHelper::MAX_FIRMA_KB 
                );

                $datos = [
                    "id" => $_POST["idDoctor"],
                    "nombre" => trim($_POST["nombreE"]),
                    "apellido" => trim($_POST["apellidoE"]),
                    "email" => trim($_POST["emailE"]),
                    "clave" => $clave,
                    "foto" => $rutaFoto,
                    "firma_digital" => $rutaFirma 
                ];

                if ((new DoctoresM())->ActualizarPerfilM($datos)) {
                    $_SESSION['nombre'] = $datos['nombre'];
                    $_SESSION['apellido'] = $datos['apellido'];
                    $_SESSION['foto'] = $datos['foto'];
                    
                    AlertasHelper::redirigir("perfil-Doctor", "Perfil actualizado correctamente.", "success", "mensaje_perfil");
                } else {
                    AlertasHelper::redirigir("perfil-Doctor", "Error al actualizar la base de datos.", "danger", "mensaje_perfil");
                }

            } catch (Exception $e) {
                AlertasHelper::redirigir("perfil-Doctor", $e->getMessage(), "danger", "mensaje_perfil");
            }
        }
    }

    // =========================================================================
    //  MÉTODOS PARA PETICIONES AJAX
    // =========================================================================

    private function verificarPermisoDoctorAjax($id_doctor, $rol_sesion, $id_consultorio_sesion) {
        if ($rol_sesion === 'Secretario') {
            $doctor = (new DoctoresM())->ObtenerDoctorM($id_doctor);
            if (!$doctor || $doctor['id_consultorio'] != $id_consultorio_sesion) {
                return false;
            }
        }
        return true;
    }

    public function ObtenerDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion) {
        if (!$id) return ['success' => false, 'error' => 'ID inválido.'];
        if (!$this->verificarPermisoDoctorAjax($id, $rol_sesion, $id_consultorio_sesion)) {
            return ['success' => false, 'error' => 'Permiso denegado sobre este doctor.'];
        }
        
        $doctor = (new DoctoresM())->ObtenerDoctorM($id);
        return $doctor ? ['success' => true, 'datos' => $doctor] : ['success' => false, 'error' => 'Doctor no encontrado.'];
    }

    public function BorrarDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion) {
        if (!$id) return ['success' => false, 'error' => 'ID inválido.'];
        if (!$this->verificarPermisoDoctorAjax($id, $rol_sesion, $id_consultorio_sesion)) {
            return ['success' => false, 'error' => 'Permiso denegado sobre este doctor.'];
        }

        // Antes de borrar, eliminamos sus tratamientos asociados
        require_once __DIR__ . '/../Modelos/TratamientosM.php';
        (new DoctoresM())->GuardarTratamientosAsignadosM($id, []); 

        $resultado = (new DoctoresM())->BorrarDoctorM($id);
        return ['success' => $resultado, 'error' => $resultado ? '' : 'No se pudo eliminar. El doctor puede tener citas asociadas.'];
    }

    public function ObtenerHorariosDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion) {
        if (!$id) return ['success' => false, 'error' => 'ID inválido.'];
        if (!$this->verificarPermisoDoctorAjax($id, $rol_sesion, $id_consultorio_sesion)) {
            return ['success' => false, 'error' => 'Permiso denegado.'];
        }
        
        $horarios = (new DoctoresM())->ObtenerHorariosDoctorM($id);
        return ['success' => true, 'horarios' => $horarios];
    }

    public function GuardarHorariosDoctorAjaxC($id, $horarios, $rol_sesion, $id_consultorio_sesion) {
        if (!$id) return ['success' => false, 'error' => 'ID inválido.'];
        if (!$this->verificarPermisoDoctorAjax($id, $rol_sesion, $id_consultorio_sesion)) {
            return ['success' => false, 'error' => 'Permiso denegado.'];
        }
        
        $resultado = (new DoctoresM())->GuardarHorariosDoctorM($id, $horarios);
        
        if ($resultado === true) {
            return ['success' => true];
        } else {
            return ['success' => false, 'error' => 'Error en BD: ' . $resultado];
        }
    }

    public function ObtenerTratamientosParaAsignarAjaxC($id_doctor, $rol_sesion, $id_consultorio_sesion) {
        if (!$id_doctor) return ['success' => false, 'error' => 'ID inválido.'];
        if (!$this->verificarPermisoDoctorAjax($id_doctor, $rol_sesion, $id_consultorio_sesion)) {
            return ['success' => false, 'error' => 'Permiso denegado.'];
        }
        
        $doctor = (new DoctoresM())->ObtenerDoctorM($id_doctor);

        if (!$doctor || empty($doctor['id_consultorio'])) {
            return [
                'success' => true,
                'todos' => [], 
                'asignados' => [],
                'error_message' => 'Este doctor no tiene un consultorio asignado.'
            ];
        }
        
        $id_consultorio_del_doctor = $doctor['id_consultorio'];
        
        require_once __DIR__ . '/../Modelos/TratamientosM.php';
        $tratamientos_disponibles = (new TratamientosM())->ObtenerTratamientosPorConsultorioM($id_consultorio_del_doctor);
        $tratamientos_asignados = (new DoctoresM())->ObtenerTratamientosAsignadosM($id_doctor);
        
        return [
            'success' => true, 
            'todos' => $tratamientos_disponibles, 
            'asignados' => $tratamientos_asignados
        ];
    }

    public function GuardarTratamientosAsignadosAjaxC($id_doctor, $ids_tratamientos, $rol_sesion, $id_consultorio_sesion) {
        if (!$id_doctor) return ['success' => false, 'error' => 'ID inválido.'];
        if (!$this->verificarPermisoDoctorAjax($id_doctor, $rol_sesion, $id_consultorio_sesion)) {
            return ['success' => false, 'error' => 'Permiso denegado.'];
        }
        
        $resultado = (new DoctoresM())->GuardarTratamientosAsignadosM($id_doctor, $ids_tratamientos);
        return ['success' => $resultado];
    }

    public function ObtenerHorarioDoctorPorFechaAjaxC($id_doctor, $fecha) {
        if (!$id_doctor || empty($fecha)) {
            return ['existe' => false, 'error' => 'Faltan datos requeridos.'];
        }

        $dia_semana = date('N', strtotime($fecha));
        $horario = (new DoctoresM())->ObtenerHorarioDoctorPorDiaM($id_doctor, $dia_semana);

        if ($horario) {
            return [
                'existe' => true,
                'hora_inicio' => substr($horario['hora_inicio'], 0, 5),
                'hora_fin' => substr($horario['hora_fin'], 0, 5)
            ];
        } else {
            return ['existe' => false];
        }
    }
}