<?php

class AdminC {

    // =========================================================================
    // LOGIN
    // =========================================================================
    public function IngresarAdminC() {
        if (isset($_POST["usuario-Ing"]) && isset($_POST["clave-Ing"])) {
            
            $datosC = ["usuario" => $_POST["usuario-Ing"]];
            $resultado = AdminM::IngresarAdminM("administradores", $datosC);

            $passwordValida = false;
            
            if ($resultado) {
                // Se verifica el hash moderno, con soporte temporal para contraseñas en texto plano
                if (password_verify($_POST["clave-Ing"], $resultado["clave"]) || $_POST["clave-Ing"] === $resultado["clave"]) {
                    $passwordValida = true;
                }
            }

            if ($passwordValida) {
                $_SESSION["Ingresar"] = true;
                $_SESSION["id"] = $resultado["id"];
                $_SESSION["usuario"] = $resultado["usuario"];
                $_SESSION["nombre"] = $resultado["nombre"];
                $_SESSION["apellido"] = $resultado["apellido"];
                $_SESSION["foto"] = $resultado["foto"];
                $_SESSION["rol"] = $resultado["rol"];
                
                header("Location: " . BASE_URL . "inicio");
                exit();
            } else {
                // Se delega el error a la vista mediante la sesión
                AlertasHelper::redirigir("", "Usuario o contraseña incorrectos.", "danger", "mensaje_login");
            }
        }
    }

    // =========================================================================
    // PERFIL PROPIO
    // =========================================================================
    public function ObtenerPerfilAdminC() {
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Administrador' && isset($_SESSION['id'])) {
            return AdminM::VerPerfilAdminM("administradores", $_SESSION['id']);
        }
        return false;
    }

    public function ActualizarPerfilAdminC() {
        if (isset($_POST["actualizarPerfilAdmin"]) && $_POST['idAdmin'] == $_SESSION['id']) {

            try {
                // Encriptar la clave si el usuario ingresó una nueva
                if (!empty(trim($_POST["claveE"]))) {
                    $clave = password_hash(trim($_POST["claveE"]), PASSWORD_DEFAULT);
                } else {
                    $clave = $_POST["claveActual"];
                }

                $rutaFoto = ArchivosHelper::procesarImagen(
                    $_FILES["fotoE"] ?? [], 
                    "Vistas/img/admins/", 
                    "admin_" . $_POST["idAdmin"], 
                    $_POST["fotoActual"], 
                    ArchivosHelper::MAX_FOTO_MB 
                );

                $datos = [
                    "id" => $_POST["idAdmin"],
                    "nombre" => trim($_POST["nombreE"]),
                    "apellido" => trim($_POST["apellidoE"]),
                    "usuario" => trim($_POST["usuarioE"]),
                    "clave" => $clave,
                    "foto" => $rutaFoto
                ];

                if (AdminM::ActualizarPerfilAdminM("administradores", $datos)) {
                    $_SESSION['nombre'] = $datos['nombre'];
                    $_SESSION['apellido'] = $datos['apellido'];
                    $_SESSION['usuario'] = $datos['usuario'];
                    $_SESSION['foto'] = $datos['foto'];
                    
                    AlertasHelper::redirigir("perfil-Administrador", "Perfil actualizado correctamente.", "success", "mensaje_perfil");
                } else {
                    AlertasHelper::redirigir("perfil-Administrador", "Error al actualizar el perfil en la base de datos.", "danger", "mensaje_perfil");
                }

            } catch (Exception $e) {
                AlertasHelper::redirigir("perfil-Administrador", $e->getMessage(), "danger", "mensaje_perfil");
            }
        }
    }

    // =========================================================================
    // GESTIÓN DE OTROS ADMINISTRADORES
    // =========================================================================
    public function ListarAdminsC() {
        if (isset($_SESSION['id'])) {
            return AdminM::ListarAdminsM($_SESSION['id']);
        }
        return [];
    }
    
    public function CrearAdminC() {
        if (isset($_POST["crear_admin"])) {
            if ($_SESSION['rol'] !== 'Administrador') { return; }

            $datos = [
                "nombre"   => trim($_POST['nombre']),
                "apellido" => trim($_POST['apellido']),
                "usuario"  => trim($_POST['usuario']),
                "clave"    => password_hash(trim($_POST['clave']), PASSWORD_DEFAULT)
            ];

            if (AdminM::CrearAdminM($datos)) {
                AlertasHelper::redirigir("admins", "Administrador creado con éxito.", "success", "mensaje_admins");
            } else {
                AlertasHelper::redirigir("admins", "Error al crear. El usuario ya existe.", "danger", "mensaje_admins");
            }
        }
    }

    public function ActualizarAdminC() {
        if (isset($_POST["editar_admin"])) {
            if ($_SESSION['rol'] !== 'Administrador') { return; }

            $datos = [
                "id"       => $_POST['id_admin_editar'],
                "nombre"   => trim($_POST['nombre_editar']),
                "apellido" => trim($_POST['apellido_editar']),
                "usuario"  => trim($_POST['usuario_editar']),
                "clave"    => !empty(trim($_POST['clave_editar'])) ? password_hash(trim($_POST['clave_editar']), PASSWORD_DEFAULT) : null
            ];
            
            if (AdminM::ActualizarAdminM($datos)) {
                AlertasHelper::redirigir("admins", "Administrador actualizado.", "success", "mensaje_admins");
            } else {
                AlertasHelper::redirigir("admins", "Error al actualizar. El usuario ya existe.", "danger", "mensaje_admins");
            }
        }
    } 

    // =========================================================================
    // MÉTODOS PARA PETICIONES AJAX
    // =========================================================================

    public function ObtenerAdminAjaxC($id_admin) {
        if (!$id_admin) {
            return ['success' => false, 'error' => 'ID de administrador inválido.'];
        }

        $admin = AdminM::ObtenerPerfilAdminM($id_admin);
        
        if ($admin) {
            unset($admin['clave']);
            return ['success' => true, 'datos' => $admin];
        } else {
            return ['success' => false, 'error' => 'Administrador no encontrado.'];
        }
    }

    public function BorrarAdminAjaxC($id_admin, $id_sesion) {
        if ($id_admin == $id_sesion) {
            return ['success' => false, 'error' => 'No puede eliminar su propia cuenta.'];
        }

        if (!$id_admin) {
            return ['success' => false, 'error' => 'ID de administrador inválido.'];
        }

        $resultado = AdminM::BorrarAdminM($id_admin);
        
        if ($resultado) {
            return ['success' => true];
        } else {
            return ['success' => false, 'error' => 'No se pudo eliminar al administrador.'];
        }
    }

    public function VerificarUsuarioAjaxC($usuario) {
        $usuario = trim($usuario);
        if (!empty($usuario)) {
            $existe = AdminM::IngresarAdminM("administradores", ["usuario" => $usuario]);
            return ['existe' => (bool)$existe];
        }
        return ['existe' => false];
    }
}