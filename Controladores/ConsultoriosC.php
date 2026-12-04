<?php
declare(strict_types=1);

class ConsultoriosC {

    // =========================================================================
    // VISTAS Y LISTADOS GENERALES
    // =========================================================================

    public function ObtenerListaConsultoriosC() {
        try {
            return ConsultoriosM::VerConsultoriosM(null, null);
        } catch (Exception $e) {
            error_log("Error en ObtenerListaConsultoriosC: " . $e->getMessage());
            return [];
        }
    }

    public function VerConsultoriosC($columna, $valor) {
        try {
            return ConsultoriosM::VerConsultoriosM($columna, $valor);
        } catch (Exception $e) {
            error_log("Error en VerConsultoriosC: " . $e->getMessage());
            return [];
        }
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
        $datos_sedes   = ConsultoriosM::ObtenerDatosParaDirectorioPublico();

        return [
            'clinica' => $datos_clinica,
            'sedes'   => $datos_sedes
        ];
    }

    // =========================================================================
    // OPERACIONES CRUD (POST)
    // =========================================================================

    public function CrearConsultorioC() {
        if (isset($_POST["crear_consultorio"])) {

            if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
                AlertasHelper::redirigir("consultorios", "Acción no permitida.", "danger", "mensaje_consultorios");
                return;
            }

            $datos = [
                "nombre"    => trim($_POST["nombre"] ?? ''),
                "direccion" => trim($_POST["direccion"] ?? ''),
                "telefono"  => trim($_POST["telefono"] ?? ''),
                "email"     => trim($_POST["email"] ?? '')
            ];

            if (empty($datos['nombre'])) {
                AlertasHelper::redirigir("consultorios", "El nombre de la sede es obligatorio.", "danger", "mensaje_consultorios");
                return;
            }

            try {
                ConsultoriosM::CrearConsultorioM($datos);
                AlertasHelper::redirigir("consultorios", "Nueva sede creada correctamente.", "success", "mensaje_consultorios");
            } catch (Exception $e) {
                error_log("Error en CrearConsultorioC: " . $e->getMessage());
                AlertasHelper::redirigir("consultorios", "Error: " . $e->getMessage(), "danger", "mensaje_consultorios");
            }
        }
    }

    public function ActualizarConsultorioC() {
        if (isset($_POST["editar_consultorio"])) {
            $id = $_POST["id_consultorio_editar"] ?? null;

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
                "nombre"    => trim($_POST["nombre_editar"] ?? ''),
                "direccion" => trim($_POST["direccion_editar"] ?? ''),
                "telefono"  => trim($_POST["telefono_editar"] ?? ''),
                "email"     => trim($_POST["email_editar"] ?? '')
            ];

            if ($_SESSION['rol'] !== 'Administrador') {
                unset($datos['nombre']);
            }

            $horarios = $_POST["horario"] ?? [];

            try {
                ConsultoriosM::ActualizarConsultorioM($datos);
                ConsultoriosM::ActualizarHorariosM($id, $horarios);

                AlertasHelper::redirigir("consultorios", "Sede actualizada correctamente.", "success", "mensaje_consultorios");
            } catch (Exception $e) {
                error_log("Error en ActualizarConsultorioC: " . $e->getMessage());
                AlertasHelper::redirigir("consultorios", "Error al actualizar la sede: " . $e->getMessage(), "danger", "mensaje_consultorios");
            }
        }
    }

    // =========================================================================
    // MÉTODOS DE PROCESAMIENTO DE DATOS
    // =========================================================================

    public function ObtenerDatosAgrupadosParaDirectorioC() {
        $directorio_completo = ConsultoriosM::ObtenerInformacionCompletaConsultorios();
        $consultorios_agrupados = [];

        if (is_array($directorio_completo)) {
            foreach ($directorio_completo as $doctor) {
                $nombre_consultorio = $doctor['nombre_consultorio'];

                $estado_manual = $doctor['estado_consultorio'] ?? 'Disponible';
                $motivo_manual = $doctor['motivo_estado'] ?? null;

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
                }

                if (!empty($doctor['id_doctor'])) {
                    $consultorios_agrupados[$nombre_consultorio]['doctores'][] = $doctor;
                }
            }
        }

        $horarios_consultorios_raw = ConsultoriosM::ObtenerHorariosDeConsultorios();
        $horarios_por_consultorio = [];

        if (is_array($horarios_consultorios_raw)) {
            foreach ($horarios_consultorios_raw as $horario) {
                $nombre = $horario['nombre_consultorio'];
                $dia    = $horario['dia_semana'];
                $hora_formateada = date("g:i A", strtotime($horario['hora_apertura'])) . ' - ' . date("g:i A", strtotime($horario['hora_cierre']));
                $horarios_por_consultorio[$nombre][$dia] = $hora_formateada;
            }
        }

        return [
            'directorio'    => $consultorios_agrupados,
            'horarios_grid' => $horarios_por_consultorio
        ];
    }

    public function ObtenerConsultorioPorIdC($id) {
        if (!$id) return false;
        try {
            return ConsultoriosM::VerConsultorioPorId($id);
        } catch (Exception $e) {
            error_log("Error en ObtenerConsultorioPorIdC: " . $e->getMessage());
            return false;
        }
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

        try {
            $consultorio = ConsultoriosM::VerConsultorioPorId($id);
            $horarios    = ConsultoriosM::ObtenerHorariosParaEdicionM($id);

            return [
                'success'  => true,
                'datos'    => $consultorio,
                'horarios' => $horarios
            ];
        } catch (ConsultorioNoEncontradoException $e) {
            return ['success' => false, 'error' => 'Consultorio no encontrado.'];
        } catch (ConsultorioDatosInvalidosException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (Exception $e) {
            error_log("Error en ObtenerParaEditarAjaxC: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al buscar el consultorio.'];
        }
    }

    public function BorrarConsultorioAjaxC($id, $rol_sesion) {
        if ($rol_sesion !== 'Administrador') {
            return ['success' => false, 'error' => 'Solo los administradores pueden eliminar consultorios.'];
        }

        if (!is_numeric($id) || $id <= 0) {
            return ['success' => false, 'error' => 'ID inválido.'];
        }

        try {
            ConsultoriosM::BorrarConsultorioM($id);
            return ['success' => true];
        } catch (Exception $e) {
            error_log("Error en BorrarConsultorioAjaxC: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function CambiarEstadoAjaxC($id_consultorio, $estado, $motivo, $rol_sesion, $id_usuario, $fecha) {
        if ($rol_sesion !== 'Administrador') {
            return ['success' => false, 'error' => 'Solo los administradores pueden cambiar el estado.'];
        }

        if ($id_consultorio <= 0) {
            return ['success' => false, 'error' => 'ID de consultorio inválido.'];
        }

        $estadosPermitidos = ['Disponible', 'Ocupado', 'Mantenimiento', 'Inactivo'];
        if (!in_array($estado, $estadosPermitidos, true)) {
            return ['success' => false, 'error' => 'Estado inválido.'];
        }

        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $fecha);
        if ($dt === false || $dt->format('Y-m-d') !== $fecha) {
            return ['success' => false, 'error' => 'Fecha inválida.'];
        }

        try {
            ConsultoriosM::ActualizarEstadoManualM($id_consultorio, $estado, $motivo, $id_usuario, $fecha);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function ObtenerTratamientosParaAsignarAjaxC($id_consultorio, $rol_sesion) {
        if ($rol_sesion !== 'Administrador') {
            return ['success' => false, 'error' => 'Solo los administradores pueden asignar tratamientos.'];
        }

        if ($id_consultorio <= 0) {
            return ['success' => false, 'error' => 'ID de consultorio inválido.'];
        }

        require_once __DIR__ . '/../Modelos/TratamientosM.php';

        try {
            $todos_los_tratamientos = TratamientosM::ListarTratamientosM();
            $tratamientos_asignados = ConsultoriosM::ObtenerTratamientosAsignadosM($id_consultorio);

            return [
                'success'   => true,
                'todos'     => $todos_los_tratamientos,
                'asignados' => $tratamientos_asignados
            ];
        } catch (Exception $e) {
            error_log("Error en ObtenerTratamientosParaAsignarAjaxC: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error al cargar los tratamientos.'];
        }
    }

    public function GuardarTratamientosAsignadosAjaxC($id_consultorio, $ids_tratamientos, $rol_sesion) {
        if ($rol_sesion !== 'Administrador') {
            return ['success' => false, 'error' => 'Solo los administradores pueden asignar tratamientos.'];
        }

        if ($id_consultorio <= 0) {
            return ['success' => false, 'error' => 'ID de consultorio inválido.'];
        }

        $ids = [];
        foreach ((array) $ids_tratamientos as $v) {
            $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($n !== false) {
                $ids[] = (int) $n;
            }
        }
        $ids = array_values(array_unique($ids));

        try {
            ConsultoriosM::GuardarTratamientosAsignadosM($id_consultorio, $ids);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}