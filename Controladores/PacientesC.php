<?php

class PacientesC {

    // =========================================================================
    // MÉTODOS DE CONSULTA Y LECTURA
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
    // CREAR PACIENTE (SECRETARÍA/ADMIN)
    // =========================================================================

    public function CrearPacienteC() {
        if (isset($_POST["crear_paciente"])) {
            
            // 1. Recolección de datos y limpieza (Sanitización básica)
            $id_obra_social = !empty($_POST["id_obra_social"]) ? (int)$_POST["id_obra_social"] : null;
            $plan = !empty($_POST["plan"]) ? trim($_POST["plan"]) : null;
            $numero_afiliado = !empty($_POST["numero_afiliado"]) ? trim($_POST["numero_afiliado"]) : null;

            // 2. Validación de campos obligatorios
            if (empty($_POST['nombre']) || empty($_POST['apellido']) || empty($_POST['numero_documento']) || 
                empty($_POST['usuario']) || empty($_POST['clave'])) {
                AlertasHelper::redirigir("pacientes", "Error: Faltan campos obligatorios.", "danger", "mensaje_pacientes");
                return;
            }

            // 3. Validación de Obra Social (Si no es Particular/ID 1, el nro de afiliado suele ser requerido)
            if ($id_obra_social && $id_obra_social != 1 && empty($numero_afiliado)) {
                AlertasHelper::redirigir("pacientes", "Atención: El número de afiliado es obligatorio para Obras Sociales.", "warning", "mensaje_pacientes");
                return;
            }

            // 4. Preparación de datos para el modelo
            $datos = [
                "nombre"           => trim($_POST['nombre']),
                "apellido"         => trim($_POST['apellido']),
                "tipo_documento"   => $_POST['tipo_documento'],
                "numero_documento" => trim($_POST['numero_documento']),
                "usuario"          => trim($_POST['usuario']),
                "clave"            => password_hash(trim($_POST['clave']), PASSWORD_DEFAULT),
                "correo"           => trim($_POST['correo'] ?? ""),
                "rol"              => "Paciente",
                "id_obra_social"   => $id_obra_social,
                "plan"             => $plan,
                "numero_afiliado"  => $numero_afiliado
            ];

            // 5. Ejecución
            if (PacientesM::CrearPacienteM($datos)) {
                AlertasHelper::redirigir("pacientes", "¡Paciente creado correctamente!", "success", "mensaje_pacientes");
            } else {
                AlertasHelper::redirigir("pacientes", "Error: El DNI o el nombre de usuario ya existen en el sistema.", "danger", "mensaje_pacientes");
            }
        }
    }

    // =========================================================================
    // ACTUALIZAR PACIENTE (SECRETARÍA/ADMIN)
    // =========================================================================

    public function ActualizarPacienteC() {
        if (isset($_POST["id"])) {
            
            $id_paciente = (int)$_POST["id"];

            // 1. Procesar la foto (si se subió una nueva)
            $rutaFoto = $_POST["fotoActual"] ?? "";
            if (isset($_FILES["foto_editar"]["tmp_name"]) && !empty($_FILES["foto_editar"]["tmp_name"])) {
                $rutaFoto = ArchivosHelper::procesarImagen(
                    $_FILES["foto_editar"], 
                    "Vistas/img/pacientes/", 
                    "paciente_" . $id_paciente, 
                    $rutaFoto
                );
            }

            // 2. Preparación de datos (la clave solo se procesa si no viene vacía)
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
                "plan"             => !empty($_POST["plan"]) ? trim($_POST["plan"]) : null,
                "numero_afiliado"  => !empty($_POST["numero_afiliado"]) ? trim($_POST["numero_afiliado"]) : null,
                "clave"            => !empty($_POST['clave']) ? password_hash(trim($_POST['clave']), PASSWORD_DEFAULT) : null
            ];
            
            // 3. Ejecución
            if (PacientesM::ActualizarPacienteM($datos)) {
                AlertasHelper::redirigir("pacientes", "¡Datos actualizados con éxito!", "success", "mensaje_pacientes");
            } else {
                AlertasHelper::redirigir("pacientes", "Error al actualizar: verifique que el usuario o DNI no estén duplicados.", "danger", "mensaje_pacientes");
            }
        }
    }

    // =========================================================================
    // ACTUALIZAR PERFIL (POR EL PROPIO PACIENTE)
    // =========================================================================

    public function ActualizarPerfilPacienteC() {
        if (isset($_POST["actualizarPerfilPaciente"])) {
            $id_paciente = (int)$_POST["idPaciente"];

            // Validación de identidad de sesión
            if ($_SESSION['id'] != $id_paciente || $_SESSION['rol'] !== 'Paciente') {
                AlertasHelper::redirigir("inicio", "Acción no permitida.", "danger", "mensaje_perfil");
                return;
            }

            try {
                // Si la clave viene vacía, conservamos la actual
                $claveActualizada = !empty(trim($_POST["claveE"])) ? 
                                    password_hash(trim($_POST["claveE"]), PASSWORD_DEFAULT) : 
                                    $_POST["claveActual"];

                $rutaFoto = ArchivosHelper::procesarImagen(
                    $_FILES["fotoE"] ?? [], 
                    "Vistas/img/pacientes/", 
                    "paciente_" . $id_paciente, 
                    $_POST["fotoActual"]
                );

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

                if (PacientesM::ActualizarPerfilPacienteM($datosC)) {
                    // Actualizamos variables de sesión para reflejar cambios visuales inmediatos
                    $_SESSION["nombre"]  = $datosC["nombre"];
                    $_SESSION["apellido"] = $datosC["apellido"];
                    $_SESSION["usuario"]  = $datosC["usuario"];
                    $_SESSION["foto"]     = $datosC["foto"];
                    
                    AlertasHelper::redirigir("perfil-Paciente", "¡Perfil actualizado con éxito!", "success", "mensaje_perfil");
                } else {
                    AlertasHelper::redirigir("perfil-Paciente", "Error crítico al guardar en la base de datos.", "danger", "mensaje_perfil");
                }
            } catch (Exception $e) {
                AlertasHelper::redirigir("perfil-Paciente", "Error: " . $e->getMessage(), "danger", "mensaje_perfil");
            }
        }
    }

    public function ActualizarInfoClinicaC() {
        if (isset($_POST["actualizar_info_clinica"])) {
            
            // BLINDAJE: Solo un paciente logueado puede proponer su historia clínica
            if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Paciente') {
                AlertasHelper::redirigir("inicio", "Acceso denegado. Solo los pacientes pueden subir su información.", "danger", "mensaje_info");
                return;
            }

            // Tomamos el ID directamente de la sesión por seguridad
            $id_paciente = (int)$_SESSION["id"];

            $alergias     = isset($_POST["alergias"]) ? (array)$_POST["alergias"] : [];
            $enfermedades = isset($_POST["enfermedades"]) ? (array)$_POST["enfermedades"] : [];

            // El modelo las insertará como NO verificadas (fecha_verificacion IS NULL)
            $okAlergias     = PacientesM::ActualizarCondicionesClinicasM($id_paciente, $alergias, 'Alergia');
            $okEnfermedades = PacientesM::ActualizarCondicionesClinicasM($id_paciente, $enfermedades, 'Enfermedad');

            if ($okAlergias !== false && $okEnfermedades !== false) {
                AlertasHelper::redirigir("mi-historia-clinica", "Información guardada. Un médico la verificará en tu próxima consulta.", "success", "mensaje_info");
            } else {
                AlertasHelper::redirigir("mi-historia-clinica", "Hubo un error al guardar la información.", "danger", "mensaje_info");
            }
        }
    }

    // =========================================================================
    // MÉTODOS AJAX (RESPUESTAS JSON)
    // =========================================================================
    
    public function ObtenerPacienteAjaxC($id) {
        if (!$id || $id <= 0) return ['success' => false, 'error' => 'ID inválido.'];
        $res = PacientesM::ObtenerPacienteM($id);
        return ['success' => (bool)$res, 'datos' => $res];
    }

    public function BorrarPacienteAjaxC($id, $rutaFoto = '') {
        if ($id > 0) {
            if (PacientesM::BorrarPacienteM($id)) {
                // Eliminación física del archivo de imagen si existe
                if (!empty($rutaFoto) && file_exists(__DIR__ . '/../' . $rutaFoto)) {
                    unlink(__DIR__ . '/../' . $rutaFoto);
                }
                return ['success' => true];
            } else {
                return ['success' => false, 'error' => 'No se puede eliminar el paciente porque tiene historial o citas vinculadas.'];
            }
        }
        return ['success' => false, 'error' => 'ID de paciente no válido.'];
    }


    // =========================================================================
    // VERIFICAR Y ELIMINAR CONDICIONES CLÍNICAS (AJAX)
    // =========================================================================

    public function ValidarCondicionClinicaDoctorAjaxC($id_condicion, $id_doctor) {
        // Validamos que el modelo exista y lo ejecutamos
        if (PacientesM::ValidarCondicionClinicaM($id_condicion, $id_doctor)) {
            return ['success' => true, 'mensaje' => 'Condición verificada correctamente.'];
        } else {
            return ['success' => false, 'error' => 'Error al verificar la condición en la base de datos.'];
        }
    }

    public function EliminarCondicionClinicaAjaxC($id_condicion) {
        // Eliminamos la relación de la base de datos
        if (PacientesM::EliminarCondicionRelacionM($id_condicion)) {
            return ['success' => true, 'mensaje' => 'Condición eliminada correctamente.'];
        } else {
            return ['success' => false, 'error' => 'Error al eliminar la condición de la base de datos.'];
        }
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
        }
        return ['success' => false, 'planes' => []];
    }

    
}