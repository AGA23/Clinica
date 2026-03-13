<?php

class SecretariosC {

    // =========================================================================
    //  GESTIÓN DEL PROPIO PERFIL (Para el Secretario)
    // =========================================================================
    public function ObtenerPerfilSecretarioC() {
        if (isset($_SESSION['id']) && $_SESSION['rol'] === 'Secretario') {
            return SecretariosM::ObtenerPerfilSecretarioM($_SESSION['id']);
        }
        return null;
    }

    public function ActualizarPerfilSecretarioC() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['idSecretario'])) {
            $id_secretario = filter_input(INPUT_POST, 'idSecretario', FILTER_VALIDATE_INT);

            if ($_SESSION['id'] != $id_secretario || $_SESSION['rol'] !== 'Secretario') {
                AlertasHelper::redirigir("inicio", "Acción no permitida.", "danger", "mensaje_perfil");
                return;
            }
            
            try {
                $rutaFoto = ArchivosHelper::procesarImagen(
                    $_FILES["fotoE"] ?? [], 
                    "Vistas/img/secretarios/", 
                    $id_secretario . "-" . time(), 
                    $_POST["fotoActual"], 
                    ArchivosHelper::MAX_FOTO_MB 
                );

                $clave = !empty(trim($_POST['claveE'])) 
                         ? password_hash(trim($_POST['claveE']), PASSWORD_DEFAULT) 
                         : $_POST['claveActual'];

                $datos = [
                    "id"       => $id_secretario,
                    "nombre"   => trim($_POST['nombreE']),
                    "apellido" => trim($_POST['apellidoE']),
                    "usuario"  => trim($_POST['usuarioE']),
                    "clave"    => $clave,
                    "foto"     => $rutaFoto
                ];

                if (SecretariosM::ActualizarPerfilSecretarioM($datos)) {
                    $_SESSION['nombre'] = $datos['nombre'];
                    $_SESSION['apellido'] = $datos['apellido'];
                    $_SESSION['foto'] = $datos['foto'];
                    
                    AlertasHelper::redirigir("perfil-secretario", "Perfil actualizado correctamente.", "success", "mensaje_perfil");
                } else {
                    AlertasHelper::redirigir("perfil-secretario", "Error: No se pudo actualizar el perfil.", "danger", "mensaje_perfil");
                }
            } catch (Exception $e) {
                AlertasHelper::redirigir("perfil-secretario", $e->getMessage(), "danger", "mensaje_perfil");
            }
        }
    }

    // =========================================================================
    //  GESTIÓN GENERAL (Solo para Administradores)
    // =========================================================================
    
    public function VerSecretariosC() {
        return SecretariosM::VerSecretariosM();
    }

    public function CrearSecretarioC() {
        if (isset($_POST["crearSecretario"])) {
            if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
                AlertasHelper::redirigir("secretarios", "Acción no permitida.", "danger", "mensaje_secretarios");
                return;
            }

            $datosC = [
                "nombre"   => trim($_POST["nombre"]),
                "apellido" => trim($_POST["apellido"]),
                "usuario"  => trim($_POST["usuario"]),
                "clave"    => password_hash($_POST["clave"], PASSWORD_DEFAULT),
                "rol"      => "Secretario"
            ];
            
            if (SecretariosM::CrearSecretarioM($datosC)) {
                AlertasHelper::redirigir("secretarios", "Perfil de secretario creado correctamente.", "success", "mensaje_secretarios");
            } else {
                AlertasHelper::redirigir("secretarios", "Error al crear el perfil. (Verifique que el usuario no exista).", "danger", "mensaje_secretarios");
            }
        }
    }

    public function ActualizarSecretarioC() {
        if (isset($_POST["editarSecretario"])) {
            if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
                AlertasHelper::redirigir("secretarios", "Acción no permitida.", "danger", "mensaje_secretarios");
                return;
            }

            $datosC = [
                "id"             => filter_input(INPUT_POST, 'idSecretario', FILTER_VALIDATE_INT),
                "apellido"       => trim($_POST["apellidoE"]),
                "nombre"         => trim($_POST["nombreE"]),
                "usuario"        => trim($_POST["usuarioE"]),
                "id_consultorio" => empty($_POST["consultorioE"]) ? null : filter_input(INPUT_POST, 'consultorioE', FILTER_VALIDATE_INT),
                "clave"          => null 
            ];

            if (!empty($_POST["claveE"])) {
                $datosC["clave"] = password_hash($_POST["claveE"], PASSWORD_DEFAULT);
            }

            if (SecretariosM::ActualizarSecretarioAdminM($datosC)) {
                AlertasHelper::redirigir("secretarios", "Perfil actualizado correctamente.", "success", "mensaje_secretarios");
            } else {
                AlertasHelper::redirigir("secretarios", "Error al actualizar el perfil.", "danger", "mensaje_secretarios");
            }
        }
    }
    
    public function BorrarSecretarioC() {
        if (isset($_GET["borrar_id"])) {
            if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
                AlertasHelper::redirigir("secretarios", "Acción no permitida.", "danger", "mensaje_secretarios");
                return;
            }

            $id = filter_input(INPUT_GET, 'borrar_id', FILTER_VALIDATE_INT);
            
            if (isset($_GET['foto']) && !empty($_GET['foto']) && $_GET['foto'] !== 'Vistas/img/defecto.png') {
                // Validación para evitar Path Traversal
                $foto_limpia = str_replace(['../', '..\\'], '', $_GET['foto']);
                $rutaFoto = ROOT_PATH . $foto_limpia;
                if (file_exists($rutaFoto)) {
                    unlink($rutaFoto);
                }
            }

            if (SecretariosM::BorrarSecretarioM($id)) {
                AlertasHelper::redirigir("secretarios", "Perfil eliminado correctamente.", "success", "mensaje_secretarios");
            } else {
                AlertasHelper::redirigir("secretarios", "Error al eliminar el perfil.", "danger", "mensaje_secretarios");
            }
        }
    }

    // =========================================================================
    //  MÉTODOS PARA PETICIONES AJAX
    // =========================================================================
    
    public function ObtenerSecretarioAjaxC($id) {
        if (!$id || $id <= 0) {
            return ['success' => false, 'error' => 'ID inválido.'];
        }

        $secretario = SecretariosM::VerUnSecretarioM($id);
        
        if ($secretario) {
            unset($secretario['clave']); // Por seguridad, nunca enviar la contraseña al frontend
            return ['success' => true, 'datos' => $secretario];
        } else {
            return ['success' => false, 'error' => 'Secretario no encontrado.'];
        }
    }
}