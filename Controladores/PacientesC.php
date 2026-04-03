<?php

class PacientesC {

    // =========================================================================
    // METODOS DE CONSULTA Y LECTURA
    // =========================================================================

    public function ListarPacientesC() {
        return PacientesM::ListarPacientesM();
    }
    
    public function ObtenerPacienteC($id) {
        return PacientesM::ObtenerPacienteM($id);
    }

    public function VerificarUsuarioC($usuario) {
        return PacientesM::VerificarUsuarioM($usuario);
    }

    public function ListarTodosLosPacientesC() {
        return PacientesM::ListarPacientesSimpleM();
    }

    public function VerPacientePorIdC($id_paciente) {
        if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Doctor', 'Secretario', 'Administrador'])) {
            return false;
        }
        if (!is_numeric($id_paciente) || $id_paciente <= 0) {
            return false;
        }
        return PacientesM::ObtenerPacienteM($id_paciente);
    }

    public function VerPerfilPacienteC() {
        if (isset($_SESSION["id"]) && $_SESSION['rol'] === 'Paciente') {
            return PacientesM::ObtenerPacienteM($_SESSION["id"]);
        }
        return null;
    }

    // =========================================================================
    // CREAR PACIENTE (SECRETARIA/ADMIN)
    // =========================================================================

    public function CrearPacienteC() {
        if (isset($_POST["crear_paciente"])) {
            
            $id_obra_social = !empty($_POST["nuevoIdObraSocial"]) ? $_POST["nuevoIdObraSocial"] : null;
            $plan = !empty($_POST["nuevoPlan"]) ? trim($_POST["nuevoPlan"]) : null;
            $numero_afiliado = !empty($_POST["nuevoNumeroAfiliado"]) ? trim($_POST["nuevoNumeroAfiliado"]) : null;

            // Validacion de campos obligatorios para obras sociales
            if ($id_obra_social && $id_obra_social != 1 && empty($numero_afiliado)) {
                AlertasHelper::redirigir("pacientes", "Error: El numero de afiliado es obligatorio para Obras Sociales o Prepagas.", "warning", "mensaje_pacientes");
                return;
            }

            if (empty($_POST['nombre']) || empty($_POST['apellido']) || empty($_POST['numero_documento']) || empty($_POST['usuario']) || empty($_POST['clave'])) {
                AlertasHelper::redirigir("pacientes", "Error: Faltan campos obligatorios.", "danger", "mensaje_pacientes");
                return;
            }

            $datos = [
                "nombre" => trim($_POST['nombre']),
                "apellido" => trim($_POST['apellido']),
                "tipo_documento" => $_POST['tipo_documento'],
                "numero_documento" => trim($_POST['numero_documento']),
                "usuario" => trim($_POST['usuario']),
                "clave" => password_hash(trim($_POST['clave']), PASSWORD_DEFAULT),
                "correo" => trim($_POST['correo']),
                "rol" => "Paciente",
                "id_obra_social" => $id_obra_social,
                "plan" => $plan,
                "numero_afiliado" => $numero_afiliado
            ];

            if (PacientesM::CrearPacienteM($datos)) {
                AlertasHelper::redirigir("pacientes", "¡Paciente creado correctamente!", "success", "mensaje_pacientes");
            } else {
                AlertasHelper::redirigir("pacientes", "Error al crear paciente. El DNI o usuario ya podria existir.", "danger", "mensaje_pacientes");
            }
        }
    }

    // =========================================================================
    // ACTUALIZAR PACIENTE (SECRETARIA/ADMIN)
    // =========================================================================

    public function ActualizarPacienteC() {
        if (isset($_POST["id_paciente_editar"])) {
            
            // 1. Procesar la foto (si se subio una nueva)
            $rutaFoto = $_POST["fotoActual"];
            if (isset($_FILES["foto_editar"]["tmp_name"]) && !empty($_FILES["foto_editar"]["tmp_name"])) {
                $rutaFoto = ArchivosHelper::procesarImagen(
                    $_FILES["foto_editar"], 
                    "Vistas/img/pacientes/", 
                    "paciente_" . $_POST["id_paciente_editar"], 
                    $_POST["fotoActual"]
                );
            }

            $datos = [
                "id" => $_POST['id_paciente_editar'],
                "nombre" => trim($_POST['nombre_editar']),
                "apellido" => trim($_POST['apellido_editar']),
                "tipo_documento" => $_POST['tipo_documento_editar'],
                "numero_documento" => trim($_POST['numero_documento_editar']),
                "usuario" => trim($_POST['usuario_editar']),
                "correo" => trim($_POST['correo_editar']),
                "telefono" => trim($_POST['telefono_editar']),
                "direccion" => trim($_POST['direccion_editar']),
                "foto" => $rutaFoto,
                "id_obra_social" => !empty($_POST["id_obra_social_editar"]) ? $_POST["id_obra_social_editar"] : null,
                "plan" => !empty($_POST["plan_editar"]) ? $_POST["plan_editar"] : null,
                "numero_afiliado" => !empty($_POST["numero_afiliado_editar"]) ? $_POST["numero_afiliado_editar"] : null,
                "clave" => !empty($_POST['clave_editar']) ? password_hash($_POST['clave_editar'], PASSWORD_DEFAULT) : null
            ];
            
            if (PacientesM::ActualizarPacienteM($datos)) {
                AlertasHelper::redirigir("pacientes", "¡Los datos del paciente han sido actualizados con exito!", "success", "mensaje_pacientes");
            }
        }
    }

    // =========================================================================
    // ACTUALIZAR PERFIL (POR EL PROPIO PACIENTE)
    // =========================================================================

    public function ActualizarPerfilPacienteC() {
        if (isset($_POST["actualizarPerfilPaciente"])) {
            $id_paciente = $_POST["idPaciente"];

            if ($_SESSION['id'] != $id_paciente || $_SESSION['rol'] !== 'Paciente') {
                AlertasHelper::redirigir("inicio", "Accion no permitida.", "danger", "mensaje_perfil");
                return;
            }

            try {
                $claveActualizada = !empty(trim($_POST["claveE"])) ? password_hash(trim($_POST["claveE"]), PASSWORD_DEFAULT) : $_POST["claveActual"];

                $rutaFoto = ArchivosHelper::procesarImagen(
                    $_FILES["fotoE"] ?? [], 
                    "Vistas/img/pacientes/", 
                    "paciente_" . $id_paciente, 
                    $_POST["fotoActual"], 
                    ArchivosHelper::MAX_FOTO_MB 
                );

                $datosC = [
                    "id" => $id_paciente,
                    "nombre" => trim($_POST["nombreE"]),
                    "apellido" => trim($_POST["apellidoE"]),
                    "usuario" => trim($_POST["usuarioE"]),
                    "correo" => trim($_POST["correoE"] ?? null),
                    "telefono" => trim($_POST["telefonoE"] ?? null),
                    "direccion" => trim($_POST["direccionE"] ?? null),
                    "clave" => $claveActualizada,
                    "foto" => $rutaFoto
                ];

                if (PacientesM::ActualizarPerfilPacienteM($datosC)) {
                    $_SESSION["nombre"] = $datosC["nombre"];
                    $_SESSION["apellido"] = $datosC["apellido"];
                    $_SESSION["usuario"] = $datosC["usuario"];
                    $_SESSION["foto"] = $datosC["foto"];
                    
                    AlertasHelper::redirigir("perfil-Paciente", "¡Perfil actualizado correctamente!", "success", "mensaje_perfil");
                } else {
                    AlertasHelper::redirigir("perfil-Paciente", "Error al actualizar el perfil en la BD.", "danger", "mensaje_perfil");
                }
            } catch (Exception $e) {
                AlertasHelper::redirigir("perfil-Paciente", $e->getMessage(), "danger", "mensaje_perfil");
            }
        }
    }

    // =========================================================================
    // HISTORIA CLINICA (PACIENTE)
    // =========================================================================

    public function ActualizarInfoClinicaC() {
        if (isset($_POST['actualizar_info_clinica']) && $_SESSION['rol'] === 'Paciente') {
            
            $alergias = $_POST['alergias'] ?? [];
            $enfermedades = $_POST['enfermedades'] ?? [];
            
            $resultado1 = PacientesM::ActualizarCondicionesClinicasM($_SESSION['id'], $alergias, 'alergia');
            $resultado2 = PacientesM::ActualizarCondicionesClinicasM($_SESSION['id'], $enfermedades, 'enfermedad');
            
            if ($resultado1 && $resultado2) {
                AlertasHelper::redirigir("mi-historia-clinica", "¡Su informacion clinica ha sido actualizada!", "success", "mensaje_historia_clinica");
            } else {
                AlertasHelper::redirigir("mi-historia-clinica", "Error al guardar los cambios.", "danger", "mensaje_historia_clinica");
            }
        }
    }

    // =========================================================================
    // METODOS AJAX (RESPUESTAS JSON)
    // =========================================================================
    
    public function ObtenerPacienteAjaxC($id) {
        if (!$id || $id <= 0) return ['success' => false, 'error' => 'ID invalido.'];
        $res = PacientesM::ObtenerPacienteM($id);
        return ['success' => (bool)$res, 'datos' => $res];
    }

    public function BorrarPacienteAjaxC($id, $rutaFoto = '') {
        if ($id > 0) {
            if (PacientesM::BorrarPacienteM($id)) {
                
                // Si la base de datos se borro, intentamos eliminar el archivo fisico
                if (!empty($rutaFoto) && file_exists(__DIR__ . '/../' . $rutaFoto)) {
                    unlink(__DIR__ . '/../' . $rutaFoto);
                }
                
                return ['success' => true];
            } else {
                return ['success' => false, 'error' => 'No se pudo eliminar. Verifique que el paciente no tenga citas vinculadas.'];
            }
        }
        return ['success' => false, 'error' => 'ID de paciente invalido.'];
    }

    public function VerificarUsuarioAjaxC($usuario) {
        if (empty($usuario)) return ['existe' => false];
        $res = PacientesM::VerificarUsuarioM($usuario);
        return ['existe' => (bool)$res];
    }

    public function ObtenerPlanesAjaxC($id_obra_social) {
        if ($id_obra_social > 0) {
            require_once __DIR__ . '/../Modelos/ObrasSocialesM.php';
            if (class_exists('ObrasSocialesM')) {
                $planes = ObrasSocialesM::VerPlanesM($id_obra_social);
                return ['success' => true, 'planes' => $planes];
            }
            return ['success' => false, 'error' => 'Modulo de obras sociales no disponible.'];
        }
        return ['success' => false, 'planes' => []];
    }

    public function GuardarSugerenciaCambioAjaxC($id_paciente, $campo, $sugerencia) {
        if ($id_paciente > 0 && !empty($campo) && !empty($sugerencia)) {
            if (PacientesM::GuardarSugerenciaM($id_paciente, $campo, $sugerencia)) {
                return ['success' => true];
            }
        }
        return ['success' => false, 'error' => 'No se pudo guardar la sugerencia.'];
    }

    public function ValidarCondicionClinicaDoctorAjaxC($id_relacion) {
        $id_doctor = $_SESSION['id'] ?? 0;
        if ($id_relacion > 0 && $id_doctor > 0 && $_SESSION['rol'] === 'Doctor') {
            if (PacientesM::ValidarCondicionClinicaM($id_relacion, $id_doctor)) {
                return ['success' => true];
            }
        }
        return ['success' => false, 'error' => 'Datos invalidos para la validacion.'];
    }

    public function EliminarCondicionClinicaAjaxC($id_relacion) {
        if ($id_relacion > 0 && ($_SESSION['rol'] === 'Doctor' || $_SESSION['rol'] === 'Administrador')) {
            if (PacientesM::EliminarCondicionRelacionM($id_relacion)) {
                return ['success' => true];
            }
        }
        return ['success' => false, 'error' => 'No se pudo eliminar la condicion.'];
    }
}