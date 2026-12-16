<?php
declare(strict_types=1);

require_once __DIR__ . '/../Modelos/SecretariosM.php';

class SecretariosC
{
    // =========================================================================
    //  GESTIÓN DEL PROPIO PERFIL (Secretario)
    // =========================================================================

    /** Perfil del secretario logueado, o null si no hay sesión válida. */
    public function ObtenerPerfilSecretarioC(): ?array
    {
        if (!isset($_SESSION['id'], $_SESSION['rol']) || $_SESSION['rol'] !== 'Secretario') {
            return null;
        }
        try {
            return SecretariosM::obtenerPorId((int) $_SESSION['id']);
        } catch (SecretarioException $e) {
            error_log('[SecretariosC::ObtenerPerfilSecretarioC] ' . $e->getMessage());
            return null;
        }
    }

    /** Actualización self-service. El modelo hashea la clave y valida ownership. */
    public function ActualizarPerfilSecretarioC(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['idSecretario'])) {
            return;
        }

        $idSecretario = filter_input(INPUT_POST, 'idSecretario', FILTER_VALIDATE_INT);
        if ($idSecretario === false || $idSecretario === null) {
            AlertasHelper::redirigir("perfil-secretario", "ID inválido.", "danger", "mensaje_perfil");
            return;
        }

        // Guard de sesión: solo el dueño del perfil
        if (!isset($_SESSION['id'], $_SESSION['rol'])
            || $_SESSION['rol'] !== 'Secretario'
            || (int) $_SESSION['id'] !== $idSecretario) {
            AlertasHelper::redirigir("inicio", "Acción no permitida.", "danger", "mensaje_perfil");
            return;
        }

        try {
            // 1) Foto: sube nueva, mantiene la actual, o queda null (borrar)
            $rutaFoto = ArchivosHelper::procesarImagen(
                $_FILES["fotoE"] ?? [],
                "Vistas/img/secretarios/",
                $idSecretario . "-" . time(),
                $_POST["fotoActual"] ?? null,
                ArchivosHelper::MAX_FOTO_MB
            );

            $datos = [
                "id"       => $idSecretario,
                "nombre"   => trim((string) ($_POST['nombreE']   ?? '')),
                "apellido" => trim((string) ($_POST['apellidoE'] ?? '')),
                "usuario"  => trim((string) ($_POST['usuarioE']  ?? '')),
                "foto"     => $rutaFoto,
            ];

            // 2) Clave: solo si el usuario escribió una nueva (el modelo la hashea)
            $claveNueva = trim((string) ($_POST['claveE'] ?? ''));
            if ($claveNueva !== '') {
                $datos["clave"] = $claveNueva;
            }

            // 3) Defensa en profundidad: pasar id_usuario si está en sesión
            $idUsuarioSesion = isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : null;
            SecretariosM::actualizarPerfil($datos, $idUsuarioSesion);

            $_SESSION['nombre']   = $datos['nombre'];
            $_SESSION['apellido'] = $datos['apellido'];
            $_SESSION['foto']     = $datos['foto'];

            AlertasHelper::redirigir("perfil-secretario", "Perfil actualizado correctamente.", "success", "mensaje_perfil");
        } catch (SecretarioDatosInvalidosException | SecretarioDuplicadoException $e) {
            AlertasHelper::redirigir("perfil-secretario", $e->getMessage(), "warning", "mensaje_perfil");
        } catch (SecretarioNoAutorizadoException | SecretarioNoEncontradoException $e) {
            AlertasHelper::redirigir("perfil-secretario", $e->getMessage(), "danger", "mensaje_perfil");
        } catch (SecretarioPersistenciaException $e) {
            error_log('[SecretariosC::ActualizarPerfilSecretarioC] ' . $e->getMessage());
            AlertasHelper::redirigir("perfil-secretario", "Error al actualizar el perfil.", "danger", "mensaje_perfil");
        } catch (Throwable $e) {
            error_log('[SecretariosC::ActualizarPerfilSecretarioC] ' . $e->getMessage());
            AlertasHelper::redirigir("perfil-secretario", "Error inesperado.", "danger", "mensaje_perfil");
        }
    }

    // =========================================================================
    //  GESTIÓN GENERAL (Administrador)
    // =========================================================================

    public function VerSecretariosC(): array
    {
        try {
            return SecretariosM::listar();
        } catch (SecretarioPersistenciaException $e) {
            error_log('[SecretariosC::VerSecretariosC] ' . $e->getMessage());
            return [];
        }
    }

    public function CrearSecretarioC(): void
    {
        if (!isset($_POST["crearSecretario"])) {
            return;
        }
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
            AlertasHelper::redirigir("secretarios", "Acción no permitida.", "danger", "mensaje_secretarios");
            return;
        }

        $datosC = [
            "nombre"         => trim((string) ($_POST["nombre"]   ?? '')),
            "apellido"       => trim((string) ($_POST["apellido"] ?? '')),
            "usuario"        => trim((string) ($_POST["usuario"]  ?? '')),
            "clave"          => (string) ($_POST["clave"] ?? ''),
            "email"          => !empty($_POST["email"])       ? trim((string) $_POST["email"]) : null,
            "id_consultorio" => !empty($_POST["consultorio"]) ? (int) $_POST["consultorio"]    : null,
        ];

        try {
            SecretariosM::crear($datosC);
            AlertasHelper::redirigir("secretarios", "Perfil de secretario creado correctamente.", "success", "mensaje_secretarios");
        } catch (SecretarioDatosInvalidosException $e) {
            AlertasHelper::redirigir("secretarios", $e->getMessage(), "warning", "mensaje_secretarios");
        } catch (SecretarioDuplicadoException $e) {
            AlertasHelper::redirigir("secretarios", $e->getMessage(), "danger", "mensaje_secretarios");
        } catch (SecretarioPersistenciaException $e) {
            error_log('[SecretariosC::CrearSecretarioC] ' . $e->getMessage());
            AlertasHelper::redirigir("secretarios", "Error al crear el perfil.", "danger", "mensaje_secretarios");
        }
    }

    public function ActualizarSecretarioC(): void
    {
        if (!isset($_POST["editarSecretario"])) {
            return;
        }
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
            AlertasHelper::redirigir("secretarios", "Acción no permitida.", "danger", "mensaje_secretarios");
            return;
        }

        $idSecretario = filter_input(INPUT_POST, 'idSecretario', FILTER_VALIDATE_INT);
        if ($idSecretario === false || $idSecretario === null) {
            AlertasHelper::redirigir("secretarios", "ID inválido.", "danger", "mensaje_secretarios");
            return;
        }

        $datosC = [
            "nombre"         => trim((string) ($_POST["nombreE"]   ?? '')),
            "apellido"       => trim((string) ($_POST["apellidoE"] ?? '')),
            "usuario"        => trim((string) ($_POST["usuarioE"]  ?? '')),
            "id_consultorio" => empty($_POST["consultorioE"]) ? null : (int) $_POST["consultorioE"],
        ];

        // Solo enviar clave si el admin escribió una nueva
        $claveNueva = trim((string) ($_POST["claveE"] ?? ''));
        if ($claveNueva !== '') {
            $datosC["clave"] = $claveNueva; // el modelo la hashea
        }

        try {
            SecretariosM::actualizarDesdeAdmin($idSecretario, $datosC);
            AlertasHelper::redirigir("secretarios", "Perfil actualizado correctamente.", "success", "mensaje_secretarios");
        } catch (SecretarioDatosInvalidosException | SecretarioDuplicadoException $e) {
            AlertasHelper::redirigir("secretarios", $e->getMessage(), "warning", "mensaje_secretarios");
        } catch (SecretarioNoEncontradoException $e) {
            AlertasHelper::redirigir("secretarios", $e->getMessage(), "danger", "mensaje_secretarios");
        } catch (SecretarioPersistenciaException $e) {
            error_log('[SecretariosC::ActualizarSecretarioC] ' . $e->getMessage());
            AlertasHelper::redirigir("secretarios", "Error al actualizar el perfil.", "danger", "mensaje_secretarios");
        }
    }

    public function BorrarSecretarioC(): void
    {
        if (!isset($_POST["borrar_id"])) {
            return;
        }
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
            AlertasHelper::redirigir("secretarios", "Acción no permitida.", "danger", "mensaje_secretarios");
            return;
        }

        $id = filter_input(INPUT_POST, 'borrar_id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            AlertasHelper::redirigir("secretarios", "ID inválido.", "danger", "mensaje_secretarios");
            return;
        }

        try {
            // Soft-delete. El modelo es idempotente si ya estaba eliminado.
            $idUsuarioSesion = isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : null;
            SecretariosM::eliminar($id, $idUsuarioSesion);

            // Borrar foto del disco sólo si el borrado lógico tuvo éxito
            $foto = isset($_GET['foto']) ? (string) $_GET['foto'] : '';
            if ($foto !== '' && $foto !== 'Vistas/img/defecto.png') {
                self::eliminarFotoSeguro($foto);
            }

            AlertasHelper::redirigir("secretarios", "Perfil eliminado correctamente.", "success", "mensaje_secretarios");
        } catch (SecretarioNoEncontradoException $e) {
            AlertasHelper::redirigir("secretarios", $e->getMessage(), "warning", "mensaje_secretarios");
        } catch (SecretarioPersistenciaException $e) {
            error_log('[SecretariosC::BorrarSecretarioC] ' . $e->getMessage());
            AlertasHelper::redirigir("secretarios", "Error al eliminar el perfil.", "danger", "mensaje_secretarios");
        }
    }

    // =========================================================================
    //  AJAX
    // =========================================================================

    /** Devuelve el secretario sin la clave (el modelo ya no la incluye). */
    public function ObtenerSecretarioAjaxC($id): array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return ['success' => false, 'error' => 'ID inválido.'];
        }

        try {
            $secretario = SecretariosM::obtenerPorId((int) $id);
        } catch (SecretarioPersistenciaException $e) {
            error_log('[SecretariosC::ObtenerSecretarioAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno.'];
        }

        if ($secretario === null) {
            return ['success' => false, 'error' => 'Secretario no encontrado.'];
        }

        return ['success' => true, 'datos' => $secretario];
    }

    // =========================================================================
    //  HELPERS PRIVADOS
    // =========================================================================

    /**
     * Borra una foto del disco validando que esté dentro de
     * Vistas/img/secretarios/ (mitiga path traversal).
     */
    private static function eliminarFotoSeguro(string $rutaRelativa): void
    {
        $rutaRelativa = str_replace('\\', '/', $rutaRelativa);

        // Sólo rutas relativas dentro del directorio esperado
        if (strpos($rutaRelativa, 'Vistas/img/secretarios/') !== 0) {
            return;
        }
        if (strpos($rutaRelativa, '..') !== false) {
            return;
        }

        $baseDir = realpath(ROOT_PATH . 'Vistas/img/secretarios/');
        $ruta    = realpath(ROOT_PATH . $rutaRelativa);

        if ($baseDir === false || $ruta === false) {
            return;
        }
        // Verificar que el archivo esté realmente dentro del directorio
        if (strpos($ruta, $baseDir . DIRECTORY_SEPARATOR) !== 0) {
            return;
        }
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}