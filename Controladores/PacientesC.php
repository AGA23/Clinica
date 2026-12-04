<?php
declare(strict_types=1);

class PacientesC {

    // =========================================================================
    // HELPERS INTERNOS
    // =========================================================================
    
    private function ObtenerIdPacientePorUsuario(int $id_usuario): ?int {
        $stmt = ConexionBD::getInstancia()->prepare("SELECT id FROM pacientes WHERE id_usuario = :id LIMIT 1");
        $stmt->execute([':id' => $id_usuario]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : null;
    }

    private function ObtenerIdDoctorPorUsuario(int $id_usuario): ?int {
        $stmt = ConexionBD::getInstancia()->prepare("SELECT id FROM doctores WHERE id_usuario = :id LIMIT 1");
        $stmt->execute([':id' => $id_usuario]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : null;
    }

    private function validarCSRF(): bool {
        if (!empty($_SESSION['csrf_token'])) {
            $tokenEnviado = $_POST['csrf_token'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'], $tokenEnviado)) {
                return false;
            }
        }
        return true;
    }

    // =========================================================================
    // MÉTODOS DE CONSULTA Y LECTURA
    // =========================================================================

    public function ListarPacientesC(): array {
        try {
            return PacientesM::ListarPacientesM();
        } catch (PacienteException $e) {
            error_log('[PacientesC::ListarPacientesC] ' . $e->getMessage());
            return [];
        }
    }
    
    public function ObtenerPacienteC($id): ?array {
        try {
            return PacientesM::ObtenerPacienteM((int)$id);
        } catch (PacienteException $e) {
            return null;
        }
    }

    public function ListarTodosLosPacientesC(): array {
        try {
            return PacientesM::ListarPacientesSimpleM();
        } catch (PacienteException $e) {
            return [];
        }
    }

    public function VerPerfilPacienteC(): ?array {
        if (isset($_SESSION["id"]) && $_SESSION['rol'] === 'Paciente') {
            $id_paciente = $this->ObtenerIdPacientePorUsuario((int)$_SESSION["id"]);
            if ($id_paciente) {
                try {
                    return PacientesM::ObtenerPacienteM($id_paciente);
                } catch (PacienteException $e) {
                    return null;
                }
            }
        }
        return null;
    }

    // =========================================================================
    // CREAR PACIENTE
    // =========================================================================

    public function CrearPacienteC(): void {
        if (!isset($_POST["crear_paciente"])) return;

        if (!$this->validarCSRF()) {
            AlertasHelper::redirigir("pacientes", "Token CSRF inválido. Recargue la página.", "danger", "mensaje_pacientes");
            return;
        }
        
        $id_obra_social = !empty($_POST["id_obra_social"]) ? (int)$_POST["id_obra_social"] : null;
        $plan = !empty($_POST["plan"]) ? (int)$_POST["plan"] : null;
        $numero_afiliado = !empty($_POST["numero_afiliado"]) ? trim($_POST["numero_afiliado"]) : null;

        if (empty($_POST['nombre']) || empty($_POST['apellido']) || empty($_POST['numero_documento']) || empty($_POST['usuario']) || empty($_POST['clave'])) {
            AlertasHelper::redirigir("pacientes", "Error: Faltan campos obligatorios.", "danger", "mensaje_pacientes");
            return;
        }

        if ($id_obra_social && $id_obra_social != 1 && empty($numero_afiliado)) {
            AlertasHelper::redirigir("pacientes", "Atención: El número de afiliado es obligatorio.", "warning", "mensaje_pacientes");
            return;
        }

        $datos = [
            "nombre"           => trim($_POST['nombre']),
            "apellido"         => trim($_POST['apellido']),
            "tipo_documento"   => $_POST['tipo_documento'],
            "numero_documento" => trim($_POST['numero_documento']),
            "usuario"          => trim($_POST['usuario']),
            "clave"            => password_hash(trim($_POST['clave']), PASSWORD_DEFAULT),
            "correo"           => trim($_POST['correo'] ?? ""),
            "id_obra_social"   => $id_obra_social,
            "plan"             => $plan,
            "numero_afiliado"  => $numero_afiliado
        ];

        try {
            PacientesM::CrearPacienteM($datos);
            AlertasHelper::redirigir("pacientes", "¡Paciente creado correctamente!", "success", "mensaje_pacientes");
        } catch (PacienteDuplicadoException $e) {
            AlertasHelper::redirigir("pacientes", $e->getMessage(), "warning", "mensaje_pacientes");
        } catch (PacienteException $e) {
            error_log('[PacientesC::CrearPacienteC] ' . $e->getMessage());
            AlertasHelper::redirigir("pacientes", "Error al crear el paciente.", "danger", "mensaje_pacientes");
        }
    }

    // =========================================================================
    // ACTUALIZAR PACIENTE
    // =========================================================================

    public function ActualizarPacienteC(): void {
        if (!isset($_POST["id"])) return;

        if (!$this->validarCSRF()) {
            AlertasHelper::redirigir("pacientes", "Token CSRF inválido. Recargue la página.", "danger", "mensaje_pacientes");
            return;
        }
        
        $id_paciente = (int)$_POST["id"];

        $rutaFoto = $_POST["fotoActual"] ?? "";
        if (isset($_FILES["foto_editar"]["tmp_name"]) && !empty($_FILES["foto_editar"]["tmp_name"])) {
            $rutaFoto = ArchivosHelper::procesarImagen(
                $_FILES["foto_editar"], 
                "Vistas/img/pacientes/", 
                "paciente_" . $id_paciente, 
                $rutaFoto
            );
        }

        $datos = [
            "id"               => $id_paciente,
            "nombre"           => trim($_POST['nombre']),
            "apellido"         => trim($_POST['apellido']),
            "tipo_documento"   => $_POST['tipo_documento'],
            "numero_documento" => trim($_POST['numero_documento']),
            "usuario"          => trim($_POST['usuario']),
            "correo"           => trim($_POST['correo'] ?? ""),
            "telefono"         => trim($_POST['telefono'] ?? ""),
            "direccion"        => trim($_POST['direccion'] ?? ""),
            "foto"             => $rutaFoto,
            "id_obra_social"   => !empty($_POST["id_obra_social"]) ? (int)$_POST["id_obra_social"] : null,
            "plan"             => !empty($_POST["plan"]) ? (int)$_POST["plan"] : null,
            "numero_afiliado"  => !empty($_POST["numero_afiliado"]) ? trim($_POST["numero_afiliado"]) : null,
            "clave"            => !empty($_POST['clave']) ? password_hash(trim($_POST['clave']), PASSWORD_DEFAULT) : null
        ];
        
        try {
            PacientesM::ActualizarPacienteM($datos);
            AlertasHelper::redirigir("pacientes", "¡Datos actualizados con éxito!", "success", "mensaje_pacientes");
        } catch (PacienteDuplicadoException $e) {
            AlertasHelper::redirigir("pacientes", $e->getMessage(), "warning", "mensaje_pacientes");
        } catch (PacienteException $e) {
            error_log('[PacientesC::ActualizarPacienteC] ' . $e->getMessage());
            AlertasHelper::redirigir("pacientes", "Error al actualizar el paciente.", "danger", "mensaje_pacientes");
        }
    }

    // =========================================================================
    // ACTUALIZAR PERFIL (PACIENTE)
    // =========================================================================

    public function ActualizarPerfilPacienteC(): void {
        if (!isset($_POST["actualizarPerfilPaciente"])) return;

        if (!$this->validarCSRF()) {
            AlertasHelper::redirigir("inicio", "Token CSRF inválido.", "danger", "mensaje_perfil");
            return;
        }

        $id_paciente = (int)$_POST["idPaciente"];
        $id_paciente_sesion = $this->ObtenerIdPacientePorUsuario((int)$_SESSION['id']);

        if ($_SESSION['rol'] !== 'Paciente' || $id_paciente_sesion !== $id_paciente) {
            AlertasHelper::redirigir("inicio", "Acción no permitida o inconsistencia de datos.", "danger", "mensaje_perfil");
            return;
        }

        try {
            $claveActualizada = !empty(trim($_POST["claveE"])) ? 
                    password_hash(trim($_POST["claveE"]), PASSWORD_DEFAULT) : 
                    null;

            $rutaFoto = ArchivosHelper::procesarImagen($_FILES["fotoE"] ?? [], "Vistas/img/pacientes/", "paciente_" . $id_paciente, $_POST["fotoActual"]);

            $datosC = [
                "id"        => $id_paciente,
                "nombre"    => trim($_POST["nombreE"]),
                "apellido"  => trim($_POST["apellidoE"]),
                "usuario"   => trim($_POST["usuarioE"]),
                "correo"    => trim($_POST["correoE"] ?? null),
                "telefono"  => trim($_POST["telefonoE"] ?? null),
                "direccion" => trim($_POST["direccionE"] ?? null),
                "clave"     => $claveActualizada,
                "foto"      => $rutaFoto
            ];

            PacientesM::ActualizarPerfilPacienteM($datosC);
            
            $_SESSION["nombre"]  = $datosC["nombre"];
            $_SESSION["apellido"] = $datosC["apellido"];
            $_SESSION["usuario"]  = $datosC["usuario"];
            $_SESSION["foto"]     = $datosC["foto"];
            
            AlertasHelper::redirigir("perfil-Paciente", "¡Perfil actualizado con éxito!", "success", "mensaje_perfil");
        } catch (PacienteException $e) {
            error_log('[PacientesC::ActualizarPerfilPacienteC] ' . $e->getMessage());
            AlertasHelper::redirigir("perfil-Paciente", "Error al actualizar: " . $e->getMessage(), "danger", "mensaje_perfil");
        }
    }

    public function ActualizarInfoClinicaC(): void {
        if (!isset($_POST["actualizar_info_clinica"])) return;

        if (!$this->validarCSRF()) {
            AlertasHelper::redirigir("inicio", "Token CSRF inválido.", "danger", "mensaje_info");
            return;
        }

        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Paciente') {
            AlertasHelper::redirigir("inicio", "Acceso denegado.", "danger", "mensaje_info");
            return;
        }

        $id_paciente = $this->ObtenerIdPacientePorUsuario((int)$_SESSION["id"]);
        $alergias     = isset($_POST["alergias"]) ? (array)$_POST["alergias"] : [];
        $enfermedades = isset($_POST["enfermedades"]) ? (array)$_POST["enfermedades"] : [];

        try {
            PacientesM::ActualizarCondicionesClinicasM($id_paciente, $alergias, 'alergia');
            PacientesM::ActualizarCondicionesClinicasM($id_paciente, $enfermedades, 'enfermedad');
            AlertasHelper::redirigir("mi-historia-clinica", "Información guardada.", "success", "mensaje_info");
        } catch (PacienteException $e) {
            error_log('[PacientesC::ActualizarInfoClinicaC] ' . $e->getMessage());
            AlertasHelper::redirigir("mi-historia-clinica", "Hubo un error al guardar la información.", "danger", "mensaje_info");
        }
    }

    // =========================================================================
    // MÉTODOS AJAX (RESPUESTAS JSON)
    // =========================================================================
    
    public function ObtenerPacienteAjaxC($id): array {
        $idPac = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idPac === false) return ['success' => false, 'error' => 'ID inválido.'];
        
        try {
            return ['success' => true, 'datos' => PacientesM::ObtenerPacienteM((int)$idPac)];
        } catch (PacienteNoEncontradoException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (PacienteException $e) {
            error_log('[PacientesC::ObtenerPacienteAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno.'];
        }
    }

    public function BorrarPacienteAjaxC($id, $rutaFoto = ''): array {
        $idPac = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idPac === false) return ['success' => false, 'error' => 'ID inválido.'];

        try {
            PacientesM::BorrarPacienteM((int)$idPac);
            
            // Borrar foto segura
            if (!empty($rutaFoto)) {
                $rutaRelativa = str_replace('\\', '/', $rutaFoto);
                if (strpos($rutaRelativa, 'Vistas/img/pacientes/') === 0 && strpos($rutaRelativa, '..') === false) {
                    $baseDir = realpath(__DIR__ . '/../Vistas/img/pacientes/');
                    $ruta    = realpath(__DIR__ . '/../' . $rutaRelativa);
                    if ($baseDir !== false && $ruta !== false && strpos($ruta, $baseDir . DIRECTORY_SEPARATOR) === 0) {
                        if (is_file($ruta)) { @unlink($ruta); }
                    }
                }
            }
            return ['success' => true];
        } catch (PacienteNoEncontradoException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (PacienteException $e) {
            error_log('[PacientesC::BorrarPacienteAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al eliminar.'];
        }
    }

    public function ValidarCondicionClinicaDoctorAjaxC($id_condicion, $id_usuario_doctor): array {
        try {
            $id_doctor = $this->ObtenerIdDoctorPorUsuario((int)$id_usuario_doctor);
            if (!$id_doctor) {
                return ['success' => false, 'error' => 'No se encontró el perfil del doctor.'];
            }
            PacientesM::ValidarCondicionClinicaM((int)$id_condicion, $id_doctor);
            return ['success' => true, 'mensaje' => 'Condición verificada correctamente.'];
        } catch (PacienteException $e) {
            error_log('[PacientesC::ValidarCondicionClinicaDoctorAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error al verificar la condición.'];
        }
    }

    public function EliminarCondicionClinicaAjaxC($id_condicion): array {
        try {
            PacientesM::EliminarCondicionRelacionM((int)$id_condicion);
            return ['success' => true, 'mensaje' => 'Condición eliminada correctamente.'];
        } catch (PacienteException $e) {
            error_log('[PacientesC::EliminarCondicionClinicaAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error al eliminar la condición.'];
        }
    }

    public function VerificarUsuarioAjaxC($usuario): array {
        $usr = is_string($usuario) ? trim($usuario) : '';
        if ($usr === '') return ['existe' => false];
        
        try {
            return ['existe' => PacientesM::VerificarUsuarioM($usr)];
        } catch (PacienteException $e) {
            error_log('[PacientesC::VerificarUsuarioAjaxC] ' . $e->getMessage());
            return ['existe' => false, 'error' => 'Error al verificar usuario.'];
        }
    }

    public function ObtenerPlanesAjaxC($id_obra_social): array {
        if ($id_obra_social <= 0) return ['success' => false, 'planes' => []];
        
        require_once __DIR__ . '/../Modelos/ObrasSocialesM.php';
        if (class_exists('ObrasSocialesM')) {
            $planes = ObrasSocialesM::VerPlanesM((int)$id_obra_social);
            return ['success' => true, 'planes' => $planes];
        }
        return ['success' => false, 'planes' => []];
    }

    // NUEVO MÉTODO (Faltaba y el endpoint lo llamaba)
    public function GuardarSugerenciaCambioAjaxC($id_paciente, $campo, $sugerencia): array {
        try {
            PacientesM::GuardarSugerenciaM((int)$id_paciente, (string)$campo, (string)$sugerencia);
            return ['success' => true];
        } catch (PacienteException $e) {
            error_log('[PacientesC::GuardarSugerenciaCambioAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'No se pudo guardar la sugerencia.'];
        }
    }
}