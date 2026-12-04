<?php
declare(strict_types=1);

class AdminC
{
    // =========================================================================
    //  PERFIL PROPIO
    // =========================================================================

    public function ObtenerPerfilAdminC(): ?array
    {
        if (($_SESSION['rol'] ?? '') !== 'Administrador' || empty($_SESSION['id'])) {
            return null;
        }
        try {
            return AdminM::ObtenerPerfilAdminPorUsuarioIdM((int) $_SESSION['id']);
        } catch (AdminException $e) {
            error_log('[AdminC::ObtenerPerfilAdminC] ' . $e->getMessage());
            return null;
        }
    }

    public function ActualizarPerfilAdminC(): void
    {
        if (!isset($_POST['actualizarPerfilAdmin']) || empty($_SESSION['id'])) {
            return;
        }

        try {
            $clave = !empty(trim($_POST['claveE'] ?? ''))
                ? password_hash(trim($_POST['claveE']), PASSWORD_DEFAULT)
                : null;

            $rutaFoto = ArchivosHelper::procesarImagen(
                $_FILES['fotoE'] ?? [],
                "Vistas/img/admins/",
                "admin_" . $_SESSION['id'],
                $_POST['fotoActual'] ?? '',
                ArchivosHelper::MAX_FOTO_MB
            );

            $datos = [
                'id_usuario' => (int) $_SESSION['id'],
                'nombre'     => trim($_POST['nombreE']   ?? ''),
                'apellido'   => trim($_POST['apellidoE'] ?? ''),
                'usuario'    => trim($_POST['usuarioE']  ?? ''),
                'clave'      => $clave,
                'foto'       => $rutaFoto,
            ];

            AdminM::ActualizarAdminM($datos);

            $_SESSION['nombre']   = $datos['nombre'];
            $_SESSION['apellido'] = $datos['apellido'];
            $_SESSION['usuario']  = $datos['usuario'];
            $_SESSION['foto']     = $datos['foto'];

            AlertasHelper::redirigir("perfil-Administrador", "Perfil actualizado correctamente.", "success", "mensaje_perfil");
        } catch (AdminDuplicadoException $e) {
            AlertasHelper::redirigir("perfil-Administrador", $e->getMessage(), "warning", "mensaje_perfil");
        } catch (AdminDatosInvalidosException | AdminNoEncontradoException $e) {
            AlertasHelper::redirigir("perfil-Administrador", $e->getMessage(), "danger", "mensaje_perfil");
        } catch (AdminException $e) {
            error_log('[AdminC::ActualizarPerfilAdminC] ' . $e->getMessage());
            AlertasHelper::redirigir("perfil-Administrador", "Error al actualizar el perfil.", "danger", "mensaje_perfil");
        }
    }

    // =========================================================================
    //  GESTIÓN DE OTROS ADMINISTRADORES
    // =========================================================================

    public function ListarAdminsC(): array
    {
        if (($_SESSION['rol'] ?? '') !== 'Administrador' || empty($_SESSION['id'])) {
            return [];
        }
        try {
            return AdminM::ListarAdminsM((int) $_SESSION['id']);
        } catch (AdminException $e) {
            error_log('[AdminC::ListarAdminsC] ' . $e->getMessage());
            return [];
        }
    }

    public function CrearAdminC(): void
    {
        if (!isset($_POST['crear_admin'])) {
            return;
        }
        if (($_SESSION['rol'] ?? '') !== 'Administrador') {
            return;
        }

        try {
            $datos = [
                'nombre'   => trim($_POST['nombre']   ?? ''),
                'apellido' => trim($_POST['apellido'] ?? ''),
                'usuario'  => trim($_POST['usuario']  ?? ''),
                'email'    => trim($_POST['usuario']  ?? '') . '@clinic.local',
                'clave'    => password_hash(trim($_POST['clave'] ?? ''), PASSWORD_DEFAULT),
            ];

            AdminM::CrearAdminM($datos);
            AlertasHelper::redirigir("admins", "Administrador creado con éxito.", "success", "mensaje_admins");
        } catch (AdminDuplicadoException $e) {
            AlertasHelper::redirigir("admins", $e->getMessage(), "warning", "mensaje_admins");
        } catch (AdminDatosInvalidosException $e) {
            AlertasHelper::redirigir("admins", $e->getMessage(), "warning", "mensaje_admins");
        } catch (AdminException $e) {
            error_log('[AdminC::CrearAdminC] ' . $e->getMessage());
            AlertasHelper::redirigir("admins", "Error al crear el administrador.", "danger", "mensaje_admins");
        }
    }

    /**
     * Actualiza los datos de OTRO administrador (no el propio).
     * Recibe por POST: id_admin_editar (que ahora contiene id_usuario),
     * nombre_editar, apellido_editar, usuario_editar, clave_editar (opcional).
     */
    public function ActualizarAdminC(): void
    {
        if (!isset($_POST['editar_admin'])) {
            return;
        }
        if (($_SESSION['rol'] ?? '') !== 'Administrador') {
            return;
        }

        try {
            $idUsuario = filter_var($_POST['id_admin_editar'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idUsuario === false) {
                throw new AdminDatosInvalidosException('ID de administrador inválido.');
            }

            // No permitir editarse a sí mismo por este flujo (usar perfil propio)
            if ($idUsuario === (int) $_SESSION['id']) {
                AlertasHelper::redirigir("admins", "Use su perfil para editar sus propios datos.", "warning", "mensaje_admins");
                return;
            }

            // Traer el perfil actual para conservar la foto
            $perfilActual = AdminM::ObtenerPerfilAdminPorUsuarioIdM((int) $idUsuario);

            $clave = !empty(trim($_POST['clave_editar'] ?? ''))
                ? password_hash(trim($_POST['clave_editar']), PASSWORD_DEFAULT)
                : null;

            $datos = [
                'id_usuario' => (int) $idUsuario,
                'nombre'     => trim($_POST['nombre_editar']   ?? ''),
                'apellido'   => trim($_POST['apellido_editar'] ?? ''),
                'usuario'    => trim($_POST['usuario_editar']  ?? ''),
                'clave'      => $clave,
                'foto'       => $perfilActual['foto'] ?? null,
            ];

            AdminM::ActualizarAdminM($datos);
            AlertasHelper::redirigir("admins", "Administrador actualizado correctamente.", "success", "mensaje_admins");

        } catch (AdminDuplicadoException $e) {
            AlertasHelper::redirigir("admins", $e->getMessage(), "warning", "mensaje_admins");
        } catch (AdminDatosInvalidosException | AdminNoEncontradoException $e) {
            AlertasHelper::redirigir("admins", $e->getMessage(), "danger", "mensaje_admins");
        } catch (AdminException $e) {
            error_log('[AdminC::ActualizarAdminC] ' . $e->getMessage());
            AlertasHelper::redirigir("admins", "Error al actualizar el administrador.", "danger", "mensaje_admins");
        }
    }

    // =========================================================================
    //  MÉTODOS AJAX
    // =========================================================================

    public function ObtenerAdminAjaxC($id_usuario): array
    {
        $id = filter_var($id_usuario, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return ['success' => false, 'error' => 'ID de administrador inválido.'];
        }

        try {
            $admin = AdminM::ObtenerPerfilAdminPorUsuarioIdM((int) $id);
            unset($admin['clave']);
            return ['success' => true, 'datos' => $admin];
        } catch (AdminNoEncontradoException $e) {
            return ['success' => false, 'error' => 'Administrador no encontrado.'];
        } catch (AdminException $e) {
            error_log('[AdminC::ObtenerAdminAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al buscar el administrador.'];
        }
    }

    public function BorrarAdminAjaxC($id_usuario_a_borrar, $id_sesion): array
    {
        $id = filter_var($id_usuario_a_borrar, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return ['success' => false, 'error' => 'ID de administrador inválido.'];
        }

        $idSesion = filter_var($id_sesion, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idSesion === false) {
            return ['success' => false, 'error' => 'Sesión inválida.'];
        }

        if ((int) $id === (int) $idSesion) {
            return ['success' => false, 'error' => 'No puede eliminar su propia cuenta.'];
        }

        try {
            AdminM::BorrarAdminM((int) $id, (int) $idSesion);
            return ['success' => true, 'message' => 'Administrador eliminado correctamente.'];
        } catch (AdminUltimoException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (AdminNoEncontradoException $e) {
            return ['success' => false, 'error' => 'Administrador no encontrado.'];
        } catch (AdminDatosInvalidosException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (AdminException $e) {
            error_log('[AdminC::BorrarAdminAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al eliminar el administrador.'];
        }
    }

    public function VerificarUsuarioAjaxC($usuario, $id_excluir = null): array
    {
        $usuario = is_string($usuario) ? trim($usuario) : '';
        if ($usuario === '') {
            return ['existe' => false];
        }

        $excluir = $id_excluir !== null
            ? filter_var($id_excluir, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : null;
        if ($excluir === false) {
            $excluir = null;
        }

        try {
            return ['existe' => AdminM::VerificarUsuarioExistenteM($usuario, $excluir)];
        } catch (AdminException $e) {
            error_log('[AdminC::VerificarUsuarioAjaxC] ' . $e->getMessage());
            return ['existe' => false, 'error' => 'No se pudo verificar el usuario.'];
        }
    }
}