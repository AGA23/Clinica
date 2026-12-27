<?php
declare(strict_types=1);

class DoctoresC {

    // =========================================================================
    // 1. MÉTODOS DE SEGURIDAD Y PREPARACIÓN DE VISTA
    // =========================================================================
    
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

            // Seguridad por sede: el secretario solo puede ver si el doctor pertenece a su sede
            if ($rol_sesion === 'Secretario') {
                $consultorios_del_doctor = array_column(DoctoresM::ObtenerConsultoriosPorDoctorM($id), 'id_consultorio');
                if (!in_array($id_consultorio_sesion, $consultorios_del_doctor)) {
                    throw new Exception("Permiso denegado");
                }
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

        $id_usuario_doctor = (int)$_SESSION['id'];
        
        // ADAPTACIÓN: Buscar el perfil usando el ID de usuario de la sesión
        $perfil = DoctoresM::ObtenerPerfilDoctorPorUsuarioIdM($id_usuario_doctor);
        if (!$perfil) return ['doctor' => false, 'horariosPorSede' => []];
        $id_doctor = $perfil['id']; // Obtenemos el ID real del doctor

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
                // ADAPTACIÓN: Soporte para múltiples consultorios
                $ids_consultorios = $_POST["consultorios"] ?? [];

                // Si es secretario, forzamos su sede de sesión
                if ($_SESSION["rol"] === "Secretario") {
                    $id_cons_ses = (int)($_SESSION["id_consultorio"] ?? 0);
                    if ($id_cons_ses <= 0) {
                        throw new Exception("Su usuario secretario no tiene un consultorio asignado. Contacte al administrador.");
                    }
                    $ids_consultorios = [$id_cons_ses];
                }

                // Separamos los datos para las dos tablas
                $datos_usuario = [
                    "usuario" => trim($_POST["usuario"]),
                    "clave"   => password_hash($_POST["clave"], PASSWORD_DEFAULT),
                    "email"   => trim($_POST["email"])
                ];
                
                $datos_perfil = [
                    "nombre"               => trim($_POST["nombre"]),
                    "apellido"             => trim($_POST["apellido"]),
                    "sexo"                 => $_POST["sexo"],
                    "matricula_nacional"   => trim($_POST["matricula_nacional"]),
                    "matricula_provincial" => trim($_POST["matricula_provincial"])
                ];

                if (!$ids_consultorios || !is_array($ids_consultorios)) throw new Exception('Seleccioná una sede.');
                $datos_usuario['email'] = $datos_usuario['email'] ?: null;
                $datos_perfil['matricula_nacional'] = $datos_perfil['matricula_nacional'] ?: null;
                $datos_perfil['matricula_provincial'] = $datos_perfil['matricula_provincial'] ?: null;
                DoctoresM::CrearDoctorM($datos_usuario, $datos_perfil, $ids_consultorios);
                AlertasHelper::redirigir("doctores", "Profesional creado correctamente.", "success", "mensaje_doctores");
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
                $doctor_actual = DoctoresM::ObtenerPerfilDoctorM($id_doctor);

                if (!$doctor_actual) throw new Exception("El doctor no existe.");

                // Validar que el secretario no edite doctores de otra sede
                $ids_consultorios = $_POST['consultorios_editar'] ?? [];
                
                if ($_SESSION["rol"] === "Secretario") {
                    $id_cons_ses = (int)($_SESSION["id_consultorio"] ?? 0);
                    if ($id_cons_ses <= 0) {
                        throw new Exception("Su usuario secretario no tiene un consultorio asignado. Contacte al administrador.");
                    }
                    
                    $consultorios_del_doctor = array_column(DoctoresM::ObtenerConsultoriosPorDoctorM($id_doctor), 'id_consultorio');
                    if (!in_array($id_cons_ses, $consultorios_del_doctor)) {
                        throw new Exception("No tiene permisos para modificar profesionales de otras sedes.");
                    }
                    // Forzamos que solo se guarde en la sede del secretario
                    $ids_consultorios = [$id_cons_ses]; 
                }

                $datos_usuario = [
                    "usuario" => trim($_POST['usuario_editar']),
                    "email"   => trim($_POST['email_editar'] ?? ''),
                    "clave"   => ($_POST['clave_editar'] ?? '') !== '' ? password_hash($_POST['clave_editar'], PASSWORD_DEFAULT) : null
                ];

                $datos_perfil = [
                    "nombre"               => trim($_POST['nombre_editar']),
                    "apellido"             => trim($_POST['apellido_editar']),
                    "sexo"                 => $_POST['sexo_editar'],
                    "matricula_nacional"   => trim($_POST["matricula_nacional_editar"]),
                    "matricula_provincial" => trim($_POST["matricula_provincial_editar"])
                ];

                if (!$ids_consultorios || !is_array($ids_consultorios)) throw new Exception('Seleccioná una sede.');
                $datos_usuario['email'] = $datos_usuario['email'] ?: null;
                $datos_perfil['matricula_nacional'] = $datos_perfil['matricula_nacional'] ?: null;
                $datos_perfil['matricula_provincial'] = $datos_perfil['matricula_provincial'] ?: null;
                DoctoresM::ActualizarDoctorM($id_doctor, $datos_usuario, $datos_perfil, $ids_consultorios);

                AlertasHelper::redirigir("doctores", "Información actualizada correctamente.", "success", "mensaje_doctores");
                
            } catch (Exception $e) {
                AlertasHelper::redirigir("doctores", $e->getMessage(), "danger", "mensaje_doctores");
            }
        }
    }

    public function ActualizarPerfilDoctorC(array $datosPost, array $archivos) {
        $id_usuario_doctor = (int)($_SESSION['id'] ?? 0);
        
        if (!isset($datosPost["actualizarPerfilDoctor"]) || !$id_usuario_doctor) {
            return;
        }

        try {
            // Obtenemos el perfil para validar y conseguir las rutas actuales
            $perfil_actual = DoctoresM::ObtenerPerfilDoctorPorUsuarioIdM($id_usuario_doctor);
            if (!$perfil_actual) throw new Exception("Perfil no encontrado.");
            $idDoctor = $perfil_actual['id'];

            if ($datosPost['idDoctor'] != $idDoctor) throw new Exception("Inconsistencia de datos.");

            $clave = !empty(trim($datosPost["claveE"])) ? password_hash(trim($datosPost["claveE"]), PASSWORD_DEFAULT) : null;

            $rutaFoto = ArchivosHelper::procesarImagen($archivos["fotoE"] ?? [], "Vistas/img/doctores/", "doctor_" . $idDoctor, $datosPost["fotoActual"], ArchivosHelper::MAX_FOTO_MB);
            $rutaFirma = ArchivosHelper::procesarImagen($archivos["firmaE"] ?? [], "Vistas/img/firmas/", "firma_" . $idDoctor, $datosPost["firmaActual"], ArchivosHelper::MAX_FIRMA_KB);

            $datos_usuario = [
                "email" => trim($datosPost["emailE"]),
                "clave" => $clave
            ];
            
            $datos_perfil = [
                "nombre"        => trim($datosPost["nombreE"]),
                "apellido"      => trim($datosPost["apellidoE"]),
                "foto"          => $rutaFoto,
                "firma_digital" => $rutaFirma 
            ];

            if (DoctoresM::ActualizarPerfilPropioM($idDoctor, $datos_usuario, $datos_perfil)) {
                $_SESSION['nombre']   = $datos_perfil['nombre'];
                $_SESSION['apellido'] = $datos_perfil['apellido'];
                $_SESSION['foto']     = $datos_perfil['foto'];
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
            $doctor = DoctoresM::ObtenerPerfilDoctorM($id);
            if (!$doctor) throw new Exception('No encontrado.');
            
            // ADAPTACIÓN: Validación multi-sede para secretarios
            if ($rol_sesion === 'Secretario') {
                $consultorios_del_doctor = array_column(DoctoresM::ObtenerConsultoriosPorDoctorM($id), 'id_consultorio');
                if (!in_array($id_consultorio_sesion, $consultorios_del_doctor)) {
                    throw new Exception('Permiso denegado.');
                }
            }
            
            // Devolvemos arrays de relaciones para que el JS pueda llenar los <select multiple>
            $doctor['consultorios'] = array_column(DoctoresM::ObtenerConsultoriosPorDoctorM($id), 'id_consultorio');
            $doctor['tratamientos'] = array_column(DoctoresM::ObtenerTratamientosPorDoctorM($id), 'id');
            
            return ['success' => true, 'datos' => $doctor];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function ObtenerHorariosConLimitesAjaxC($id_doctor, $id_consultorio) {
        try {
            if (!$id_doctor || !$id_consultorio) throw new Exception("Datos insuficientes.");

            $sede = ConsultoriosM::ObtenerConsultorioPorIdM($id_consultorio);
            if (!$sede) throw new Exception("La sede no existe o no tiene horarios configurados.");
            
            $horariosDoctor = DoctoresM::ObtenerHorariosDoctorM($id_doctor);
            
            return [
                "success" => true,
                "limites_sede" => $sede['horarios'],
                "horarios" => $horariosDoctor
            ];
        } catch (Exception $e) {
            return ["success" => false, "error" => $e->getMessage()];
        }
    }

    public function GuardarHorariosDoctorAjaxC($id_doctor, $id_consultorio_objetivo, $horarios, $rol_sesion, $id_consultorio_sesion) {
        try {
            if ($rol_sesion === 'Secretario') {
                $consultorios_del_doctor = array_column(DoctoresM::ObtenerConsultoriosPorDoctorM($id_doctor), 'id_consultorio');
                if (!in_array($id_consultorio_sesion, $consultorios_del_doctor)) {
                    throw new Exception('Permiso denegado.');
                }
            }
            
            DoctoresM::GuardarHorariosDoctorM($id_doctor, $id_consultorio_objetivo, $horarios);
            return ['success' => true];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function ObtenerTratamientosParaAsignarAjaxC($id_doctor, $rol_sesion, $id_consultorio_sesion) {
        try {
            if ($rol_sesion !== 'Administrador') throw new Exception('Permiso denegado.');
            $doctor = DoctoresM::ObtenerPerfilDoctorM($id_doctor);
            if (!$doctor) throw new Exception('El profesional no existe.');
            
            if ($rol_sesion === 'Secretario') {
                $consultorios_del_doctor = array_column(DoctoresM::ObtenerConsultoriosPorDoctorM($id_doctor), 'id_consultorio');
                if (!in_array($id_consultorio_sesion, $consultorios_del_doctor)) {
                    throw new Exception('Permiso denegado.');
                }
            }
            
            require_once __DIR__ . '/../Modelos/TratamientosM.php';
            // CORREGIDO: Llamada estática correcta
            $todos = TratamientosM::ObtenerTratamientosActivosM();
            
            // FIX DEUDA TÉCNICA: Si el modelo lanza excepción (fallo de BD),
            // el catch general de este método la atrapa y devuelve success: false.
            $asignados = DoctoresM::ObtenerTratamientosAsignadosM($id_doctor);
            
            return ['success' => true, 'todos' => $todos, 'asignados' => $asignados];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function GuardarTratamientosAsignadosAjaxC($id_doctor, $ids_tratamientos, $rol_sesion, $id_consultorio_sesion, array $esperados) {
        try {
            if ($rol_sesion !== 'Administrador') throw new Exception('Permiso denegado.');
            if ($rol_sesion === 'Secretario') {
                $consultorios_del_doctor = array_column(DoctoresM::ObtenerConsultoriosPorDoctorM($id_doctor), 'id_consultorio');
                if (!in_array($id_consultorio_sesion, $consultorios_del_doctor)) {
                    throw new Exception('Permiso denegado.');
                }
            }
            DoctoresM::GuardarTratamientosAsignadosM($id_doctor, $ids_tratamientos, $esperados);
            return ['success' => true];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function BorrarDoctorAjaxC($id_doctor, $rol_sesion, $id_usuario_sesion) {
        try {
            if ($rol_sesion !== 'Administrador') throw new Exception('Solo Administradores.');
            DoctoresM::GuardarTratamientosAsignadosM($id_doctor, []); 
            // ADAPTACIÓN: Pasamos el ID del usuario de la sesión para la auditoría (eliminado_por)
            DoctoresM::BorrarDoctorM($id_doctor, $id_usuario_sesion);
            return ['success' => true];
        } catch (Exception $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    // EL MÉTODO QUE FALTABA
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