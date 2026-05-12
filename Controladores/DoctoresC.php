<?php

class DoctoresC {

    // =========================================================================
    // 1. MÉTODOS DE SEGURIDAD Y PREPARACIÓN DE VISTA
    // =========================================================================
    
    /**
     * Valida que el usuario sea administrativo.
     * Sustituye la lógica que eliminamos de la vista para mantener la arquitectura.
     */

    private function ValidarAccesoAdministrativo() {
        if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario", "Administrador"])) {
            header("Location: " . BASE_URL . "inicio");
            exit();
        }
    }


   public function ObtenerPerfilCompletoAjaxC($id, $rol_sesion, $id_consultorio_sesion) {
    try {
        if (!$id) throw new Exception("ID inválido");

        $doctor = DoctoresM::ObtenerPerfilDoctorM($id);
        if (!$doctor) throw new Exception("Doctor no encontrado");

        // Seguridad por sede
        if ($rol_sesion === 'Secretario' && $doctor['id_consultorio'] != $id_consultorio_sesion) {
            throw new Exception("Permiso denegado");
        }

        $horarios = DoctoresM::ObtenerHorariosCompletosDoctorM($id);
        $tratamientos = DoctoresM::ObtenerTratamientosPorDoctorM($id);

        return [
            'success' => true,
            'data' => [
                'doctor' => $doctor,
                'horarios' => $horarios,
                'tratamientos' => $tratamientos
            ]
        ];

    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}



    public function PrepararVistaPerfilC() {
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Doctor' || !isset($_SESSION['id'])) {
            header("Location: " . BASE_URL . "inicio");
            exit();
        }

        $id_doctor = (int)$_SESSION['id'];
        $perfil = DoctoresM::ObtenerPerfilDoctorM($id_doctor);
        
        if (!$perfil) return ['doctor' => false, 'horariosPorSede' => []];

        $horariosRaw = DoctoresM::ObtenerHorariosCompletosDoctorM($id_doctor);
        
        $nombresDias = [
            1 => "Lunes", 2 => "Martes", 3 => "Miércoles", 
            4 => "Jueves", 5 => "Viernes", 6 => "Sábado", 7 => "Domingo"
        ];

        $horariosAgrupados = [];

        if (is_array($horariosRaw)) {
            foreach ($horariosRaw as $h) {
                $id_con = !empty($h['id_consultorio']) ? $h['id_consultorio'] : 'sin_sede';
                
                if (!isset($horariosAgrupados[$id_con])) {
                    $horariosAgrupados[$id_con] = [
                        'nombre' => $h['nombre_consultorio'] ?? 'Sede Principal',
                        'dias'   => []
                    ];
                }
                
                $diaTexto = $nombresDias[$h['dia_semana']] ?? "Día";
                $horariosAgrupados[$id_con]['dias'][$diaTexto][] = [
                    'inicio' => date("H:i", strtotime($h['hora_inicio'])),
                    'fin'    => date("H:i", strtotime($h['hora_fin']))
                ];
            }
        }

        return ['doctor' => $perfil, 'horariosPorSede' => $horariosAgrupados];
    }

    // =========================================================================
    // 2. ACCIONES DE PERSISTENCIA (POST) - SEGURIDAD REFORZADA
    // =========================================================================

    public function CrearDoctorC() {
        if (isset($_POST["crear_doctor"])) {
            $this->ValidarAccesoAdministrativo();

            try {
                $id_con = (int)$_POST["id_consultorio"];

                // Si es secretario, forzamos su sede de sesión para evitar datos de otras sedes
                if ($_SESSION["rol"] === "Secretario") {
                    $id_con = (int)$_SESSION["id_consultorio"];
                }

                $datosC = [
                    "nombre"               => trim($_POST["nombre"]),
                    "apellido"             => trim($_POST["apellido"]),
                    "email"                => trim($_POST["email"]),
                    "sexo"                 => $_POST["sexo"],
                    "usuario"              => trim($_POST["usuario"]),
                    "clave"                => password_hash($_POST["clave"], PASSWORD_DEFAULT),
                    "id_consultorio"       => $id_con,
                    "matricula_nacional"   => trim($_POST["matricula_nacional"]),
                    "matricula_provincial" => trim($_POST["matricula_provincial"])
                ];

                if (DoctoresM::CrearDoctorM($datosC)) {
                    AlertasHelper::redirigir("doctores", "Doctor creado correctamente.", "success", "mensaje_doctores");
                }
            } catch (Exception $e) {
                AlertasHelper::redirigir("doctores", $e->getMessage(), "danger", "mensaje_doctores");
            }
        }
    }

    public function ActualizarDoctorC() {
        if (isset($_POST["editar_doctor"])) {
            $this->ValidarAccesoAdministrativo();

            try {
                $id_doctor = (int)$_POST['id_doctor_editar'];
                $doctor_actual = DoctoresM::ObtenerDoctorM($id_doctor);

                if (!$doctor_actual) throw new Exception("El doctor no existe.");

                // Validar que el secretario no edite doctores de otra sede
                if ($_SESSION["rol"] === "Secretario" && $doctor_actual["id_consultorio"] != $_SESSION["id_consultorio"]) {
                    throw new Exception("No tiene permisos para modificar profesionales de otras sedes.");
                }

                $id_con_final = (int)$_POST['id_consultorio_editar'];
                if ($_SESSION["rol"] === "Secretario") {
                    $id_con_final = (int)$_SESSION["id_consultorio"]; 
                }

                $datos = [
                    "id"                   => $id_doctor,
                    "nombre"               => trim($_POST['nombre_editar']),
                    "apellido"             => trim($_POST['apellido_editar']),
                    "email"                => trim($_POST['email_editar'] ?? ''),
                    "usuario"              => trim($_POST['usuario_editar']),
                    "id_consultorio"       => $id_con_final,
                    "sexo"                 => $_POST['sexo_editar'],
                    "matricula_nacional"   => trim($_POST["matricula_nacional_editar"]),
                    "matricula_provincial" => trim($_POST["matricula_provincial_editar"]),
                    "clave"                => !empty(trim($_POST['clave_editar'])) ? password_hash(trim($_POST['clave_editar']), PASSWORD_DEFAULT) : null
                ];

                if (DoctoresM::ActualizarDoctorM($datos)) {
                    AlertasHelper::redirigir("doctores", "Información actualizada correctamente.", "success", "mensaje_doctores");
                }
            } catch (Exception $e) {
                AlertasHelper::redirigir("doctores", $e->getMessage(), "danger", "mensaje_doctores");
            }
        }
    }

    public function ActualizarPerfilDoctorC(array $datosPost, array $archivos) {
        if (!isset($datosPost["actualizarPerfilDoctor"]) || $datosPost['idDoctor'] != $_SESSION['id']) {
            return;
        }

        try {
            $idDoctor = (int)$datosPost["idDoctor"];
            $clave = !empty(trim($datosPost["clave"])) ? password_hash(trim($datosPost["clave"]), PASSWORD_DEFAULT) : $datosPost["passwordActual"];

            $rutaFoto = ArchivosHelper::procesarImagen($archivos["foto"] ?? [], "Vistas/img/doctores/", "doctor_" . $idDoctor, $datosPost["fotoActual"], ArchivosHelper::MAX_FOTO_MB);
            $rutaFirma = ArchivosHelper::procesarImagen($archivos["firma_digital"] ?? [], "Vistas/img/firmas/", "firma_" . $idDoctor, $datosPost["firmaActual"], ArchivosHelper::MAX_FIRMA_KB);

            $datosM = [
                "id"            => $idDoctor,
                "nombre"        => trim($datosPost["nombreE"]),
                "apellido"      => trim($datosPost["apellidoE"]),
                "email"         => trim($datosPost["emailE"]),
                "clave"         => $clave,
                "foto"          => $rutaFoto,
                "firma_digital" => $rutaFirma 
            ];

            if (DoctoresM::ActualizarPerfilM($datosM)) {
                $_SESSION['nombre']   = $datosM['nombre'];
                $_SESSION['apellido'] = $datosM['apellido'];
                $_SESSION['foto']     = $datosM['foto'];
                AlertasHelper::redirigir("perfil-Doctor", "Tu perfil ha sido actualizado correctamente.", "success", "mensaje_perfil");
            }
        } catch (Exception $e) {
            error_log("Error en ActualizarPerfilDoctorC: " . $e->getMessage());
            AlertasHelper::redirigir("perfil-Doctor", $e->getMessage(), "danger", "mensaje_perfil");
        }
    }

    // =========================================================================
    // 3. MÉTODOS AJAX Y SOPORTE
    // =========================================================================

    public function ListarDoctoresC() { 
        try {
            $id_con = (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Secretario') ? ($_SESSION['id_consultorio'] ?? null) : null;
            return DoctoresM::ListarDoctoresM($id_con);
        } catch (Exception $e) { return []; }
    }

    public function ObtenerDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion) {
        try {
            $doctor = DoctoresM::ObtenerDoctorM($id);
            if (!$doctor) throw new Exception('No encontrado.');
            if ($rol_sesion === 'Secretario' && $doctor['id_consultorio'] != $id_consultorio_sesion) throw new Exception('Permiso denegado.');
            return ['success' => true, 'datos' => $doctor];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function ObtenerHorariosConLimitesAjaxC($id_doctor, $id_consultorio) {
        try {
            if (!$id_doctor || !$id_consultorio) throw new Exception("Datos insuficientes.");

            // 1. Obtener la sede con su grilla de horarios completa
            $sede = ConsultoriosM::ObtenerConsultorioPorIdM($id_consultorio);
            if (!$sede) throw new Exception("La sede no existe o no tiene horarios configurados.");
            
            // 2. Obtener horarios actuales del doctor
            $horariosDoctor = DoctoresM::ObtenerHorariosDoctorM($id_doctor);
            
            return [
                "success" => true,
                "limites_sede" => $sede['horarios'], // Enviamos el array de horarios de la sede
                "horarios" => $horariosDoctor
            ];
        } catch (Exception $e) {
            return ["success" => false, "error" => $e->getMessage()];
        }
    }

    public function GuardarHorariosDoctorAjaxC($id, $horarios, $rol_sesion, $id_consultorio_sesion) {
        try {
            $doctor = DoctoresM::ObtenerDoctorM($id);
            if ($rol_sesion === 'Secretario' && $doctor['id_consultorio'] != $id_consultorio_sesion) throw new Exception('Permiso denegado.');
            DoctoresM::GuardarHorariosDoctorM($id, $horarios);
            return ['success' => true];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function ObtenerTratamientosParaAsignarAjaxC($id_doctor, $rol_sesion, $id_consultorio_sesion) {
        try {
            $doctor = DoctoresM::ObtenerDoctorM($id_doctor);
            if ($rol_sesion === 'Secretario' && $doctor['id_consultorio'] != $id_consultorio_sesion) throw new Exception('Permiso denegado.');
            require_once __DIR__ . '/../Modelos/TratamientosM.php';
            $todos = (new TratamientosM())->ObtenerTratamientosPorConsultorioM($doctor['id_consultorio']);
            $asignados = DoctoresM::ObtenerTratamientosAsignadosM($id_doctor);
            return ['success' => true, 'todos' => $todos, 'asignados' => $asignados];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function GuardarTratamientosAsignadosAjaxC($id_doctor, $ids_tratamientos, $rol_sesion, $id_consultorio_sesion) {
        try {
            $doctor = DoctoresM::ObtenerDoctorM($id_doctor);
            if ($rol_sesion === 'Secretario' && $doctor['id_consultorio'] != $id_consultorio_sesion) throw new Exception('Permiso denegado.');
            DoctoresM::GuardarTratamientosAsignadosM($id_doctor, $ids_tratamientos);
            return ['success' => true];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function BorrarDoctorAjaxC($id, $rol_sesion, $id_consultorio_sesion) {
        try {
            if ($rol_sesion !== 'Administrador') throw new Exception('Solo Administradores.');
            DoctoresM::GuardarTratamientosAsignadosM($id, []); 
            DoctoresM::BorrarDoctorM($id);
            return ['success' => true];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function ObtenerAnalisisDoctorAjaxC($id, $desde, $hasta, $rol, $id_consultorio) {

    if (!$id) {
        return ['success' => false, 'error' => 'ID inválido'];
    }

    $data = ReportesM::EficienciaDoctores($desde, $hasta, $id_consultorio);

    foreach ($data as $d) {
        if ($d['id'] == $id) {
            return [
                'success' => true,
                'data' => $d
            ];
        }
    }

    return ['success' => false, 'error' => 'Doctor no encontrado'];
}

    public function ObtenerHorarioDoctorPorFechaAjaxC($id_doctor, $fecha) {
        if (!$id_doctor || empty($fecha)) return ['existe' => false];
        $dia = date('N', strtotime($fecha));
        $horario = DoctoresM::ObtenerHorarioDoctorPorDiaM($id_doctor, $dia);
        return $horario ? ['existe' => true, 'hora_inicio' => substr($horario['hora_inicio'], 0, 5), 'hora_fin' => substr($horario['hora_fin'], 0, 5)] : ['existe' => false];
    }
}