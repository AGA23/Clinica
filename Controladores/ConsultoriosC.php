<?php

class ConsultoriosC {

    public function ObtenerListaConsultoriosC() {
        return ConsultoriosM::VerConsultoriosM("consultorios", null, null);
    }

    public function VerConsultoriosC($columna, $valor) {
        return ConsultoriosM::VerConsultoriosM("consultorios", $columna, $valor);
    }

    public function VerParaAdminC() {
        $id_consultorio_sesion = null;
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Secretario') {
            $id_consultorio_sesion = $_SESSION['id_consultorio'] ?? null;
        }
        return ConsultoriosM::VerConsultoriosParaAdmin($id_consultorio_sesion);
    }

    public function VerHorariosConsultoriosC() {
        return ConsultoriosM::ObtenerHorariosDeConsultorios();
    }

    public function VerDirectorioMedicoC() {
        return ConsultoriosM::ObtenerInformacionCompletaConsultorios();
    }

    public function VerDirectorioPublicoC() {
        $datos_clinica = InicioM::ObtenerDatosParaDocumentosM(); 
        $datos_sedes = ConsultoriosM::ObtenerDatosParaDirectorioPublico();
        
        return [
            'clinica' => $datos_clinica,
            'sedes' => $datos_sedes
        ];
    }

    public function CrearConsultorioC() {
        if (isset($_POST["crear_consultorio"])) {
            
            if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
                AlertasHelper::redirigir("consultorios", "Acción no permitida.", "danger", "mensaje_consultorios");
                return;
            }

            $datos = [
                "nombre"    => trim($_POST["nombre"]),
                "direccion" => trim($_POST["direccion"]),
                "telefono"  => trim($_POST["telefono"]),
                "email"     => trim($_POST["email"])
            ];

            if (empty($datos['nombre'])) {
                AlertasHelper::redirigir("consultorios", "El nombre de la sede es obligatorio.", "danger", "mensaje_consultorios");
                return;
            }

            if (ConsultoriosM::CrearConsultorioM("consultorios", $datos)) {
                AlertasHelper::redirigir("consultorios", "Nueva sede creada correctamente.", "success", "mensaje_consultorios");
            } else {
                AlertasHelper::redirigir("consultorios", "Error al crear la sede.", "danger", "mensaje_consultorios");
            }
        }
    }

    public function ActualizarConsultorioC() {
        if (isset($_POST["editar_consultorio"])) {
            $id = $_POST["id_consultorio_editar"];

            if (empty($id)) {
                AlertasHelper::redirigir("consultorios", "El ID no puede estar vacío.", "danger", "mensaje_consultorios");
                return;
            }

            if ($_SESSION['rol'] === 'Secretario' && $id != $_SESSION['id_consultorio']) {
                AlertasHelper::redirigir("consultorios", "Permiso denegado.", "danger", "mensaje_consultorios");
                return;
            }

            $datos = [
                "id"        => $id,
                "nombre"    => trim($_POST["nombre_editar"]),
                "direccion" => trim($_POST["direccion_editar"]),
                "telefono"  => trim($_POST["telefono_editar"]),
                "email"     => trim($_POST["email_editar"])
            ];

            if ($_SESSION['rol'] !== 'Administrador') {
                unset($datos['nombre']); 
            }
            
            $horarios = $_POST["horario"] ?? [];

            $actualizado = ConsultoriosM::ActualizarConsultorioM("consultorios", $datos);
            ConsultoriosM::ActualizarHorariosM($id, $horarios);

            if ($actualizado) {
                AlertasHelper::redirigir("consultorios", "Sede actualizada correctamente.", "success", "mensaje_consultorios");
            } else {
                AlertasHelper::redirigir("consultorios", "Error al actualizar la sede.", "danger", "mensaje_consultorios");
            }
        }
    }

    public function ObtenerDatosAgrupadosParaDirectorioC() {
        $directorio_completo = ConsultoriosM::ObtenerInformacionCompletaConsultorios();
        $consultorios_agrupados = [];

        if (is_array($directorio_completo)) {
            foreach ($directorio_completo as $doctor) {
                $nombre_consultorio = $doctor['nombre_consultorio'];

                $estado_motivo_raw = $doctor['estado_motivo_manual_hoy'] ?? null;
                $estado_manual = null;
                $motivo_manual = null;
                
                if ($estado_motivo_raw) {
                    $partes = explode('|', $estado_motivo_raw, 2);
                    $estado_manual = trim($partes[0]);
                    $motivo_manual = isset($partes[1]) ? trim($partes[1]) : null;
                }

                if (!isset($consultorios_agrupados[$nombre_consultorio])) {
                    $consultorios_agrupados[$nombre_consultorio] = [
                        'nombre'         => $nombre_consultorio,
                        'direccion'      => $doctor['direccion_consultorio'],
                        'telefono'       => $doctor['telefono_consultorio'],
                        'email'          => $doctor['email_consultorio'],
                        'estado_manual'  => $estado_manual,
                        'motivo_manual'  => $motivo_manual,
                        'doctores'       => []
                    ];
                } else {
                    if (empty($consultorios_agrupados[$nombre_consultorio]['estado_manual']) && $estado_manual) {
                        $consultorios_agrupados[$nombre_consultorio]['estado_manual'] = $estado_manual;
                        $consultorios_agrupados[$nombre_consultorio]['motivo_manual'] = $motivo_manual;
                    }
                }

                $consultorios_agrupados[$nombre_consultorio]['doctores'][] = $doctor;
            }
        }

        $horarios_consultorios_raw = ConsultoriosM::ObtenerHorariosDeConsultorios();
        $horarios_por_consultorio = [];
        
        if (is_array($horarios_consultorios_raw)) {
            foreach ($horarios_consultorios_raw as $horario) {
                $nombre = $horario['nombre_consultorio'];
                $dia = $horario['dia_semana'];
                $hora_formateada = date("g:i A", strtotime($horario['hora_apertura'])) . ' - ' . date("g:i A", strtotime($horario['hora_cierre']));
                $horarios_por_consultorio[$nombre][$dia] = $hora_formateada;
            }
        }

        return [
            'directorio' => $consultorios_agrupados,
            'horarios_grid' => $horarios_por_consultorio
        ];
    }

    public function ObtenerConsultorioPorIdC($id) {
        if (!$id) return false;
        return ConsultoriosM::VerConsultorioPorId($id);
    }

    // =========================================================================
    // MÉTODOS AJAX
    // =========================================================================

    public function ObtenerParaEditarAjaxC($id, $rol_sesion, $id_consultorio_sesion) {
        if ($id <= 0) {
            return ['success' => false, 'error' => 'ID de consultorio inválido.'];
        }

        if ($rol_sesion === 'Secretario' && $id != $id_consultorio_sesion) {
            return ['success' => false, 'error' => 'Permiso denegado.'];
        }

        $consultorio = ConsultoriosM::VerConsultorioPorId($id);
        $horarios = ConsultoriosM::ObtenerHorariosParaEdicionM($id);

        if ($consultorio) {
            return ['success' => true, 'datos' => $consultorio, 'horarios' => $horarios];
        } else {
            return ['success' => false, 'error' => 'Consultorio no encontrado.'];
        }
    }

    public function BorrarConsultorioAjaxC($id, $rol_sesion) {
        if ($rol_sesion !== 'Administrador') {
            return ['success' => false, 'error' => 'Solo los administradores pueden eliminar consultorios.'];
        }
        
        if (!is_numeric($id) || $id <= 0) {
            return ['success' => false, 'error' => 'ID inválido.'];
        }

        if (ConsultoriosM::BorrarConsultorioM("consultorios", $id)) {
            return ['success' => true];
        } else {
            return ['success' => false, 'error' => 'No se pudo eliminar. Puede tener doctores o citas asociadas.'];
        }
    }

    public function CambiarEstadoAjaxC($id, $estado, $motivo, $rol_sesion, $id_usuario) {
        if ($rol_sesion !== 'Administrador') {
            return ['success' => false, 'error' => 'Solo los administradores pueden cambiar el estado manual.'];
        }

        if ($id <= 0) {
            return ['success' => false, 'error' => 'ID de consultorio inválido.'];
        }

        $resultado = ConsultoriosM::ActualizarEstadoManualM($id, $estado, $motivo, $id_usuario);
        return ['success' => $resultado];
    }

    public function ObtenerTratamientosParaAsignarAjaxC($id_consultorio, $rol_sesion) {
        if ($rol_sesion !== 'Administrador') {
            return ['success' => false, 'error' => 'Solo los administradores pueden asignar tratamientos.'];
        }

        if ($id_consultorio <= 0) {
            return ['success' => false, 'error' => 'ID de consultorio inválido.'];
        }

        require_once __DIR__ . '/../Modelos/TratamientosM.php';
        $todos_los_tratamientos = TratamientosM::ListarTratamientosM();
        $tratamientos_asignados = TratamientosM::ObtenerTratamientosAsignadosAConsultorioM($id_consultorio);
        
        return ['success' => true, 'todos' => $todos_los_tratamientos, 'asignados' => $tratamientos_asignados];
    }

    public function GuardarTratamientosAsignadosAjaxC($id_consultorio, $ids_tratamientos, $rol_sesion) {
        if ($rol_sesion !== 'Administrador') {
            return ['success' => false, 'error' => 'Solo los administradores pueden asignar tratamientos.'];
        }

        if ($id_consultorio <= 0) {
            return ['success' => false, 'error' => 'ID de consultorio inválido.'];
        }

        require_once __DIR__ . '/../Modelos/TratamientosM.php';
        $resultado = TratamientosM::GuardarAsignacionConsultorioM($id_consultorio, $ids_tratamientos);
        return ['success' => $resultado];
    }
}