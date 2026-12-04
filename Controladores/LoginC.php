<?php
declare(strict_types=1);

class LoginC
{
    // =========================================================================
    //  PROCESAR LOGIN
    // =========================================================================
    public function procesarLogin(): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            return;
        }

        $usuario_ingresado = trim($_POST['usuario-Ing'] ?? '');
        $clave_ingresada   = trim($_POST['clave-Ing']   ?? '');

        if ($usuario_ingresado === '' || $clave_ingresada === '') {
            $this->redireccionarConError('2');
        }

        $datosUsuario = LoginM::ObtenerUsuarioPorUsername($usuario_ingresado);

        if ($datosUsuario
            && $datosUsuario['estado'] === 'Activo'
            && password_verify($clave_ingresada, $datosUsuario['clave'])) {

            $this->crearSesionUsuario($datosUsuario);
            header("Location: " . BASE_URL . "inicio");
            exit();
        }

        $this->redireccionarConError('1');
    }

    // =========================================================================
    //  CREAR SESIÓN SEGURA
    // =========================================================================
    private function crearSesionUsuario(array $datosUsuario): void
    {
        // Regenerar ID de sesión para evitar session fixation
        session_regenerate_id(true);

        // --- Identidad ---
        $_SESSION["Ingresar"]   = true;
        $_SESSION["id"]         = (int) $datosUsuario["id"];       // alias histórico
        $_SESSION["id_usuario"] = (int) $datosUsuario["id"];       // alias explícito
        $_SESSION["rol"]        = $datosUsuario["rol"];
        $_SESSION["nombre"]     = $datosUsuario["nombre"];
        $_SESSION["apellido"]   = $datosUsuario["apellido"];
        $_SESSION["usuario"]    = $datosUsuario["usuario"];
        $_SESSION["foto"]       = $datosUsuario["foto"];

        // --- Consultorio (solo Secretarios lo tienen) ---
        $_SESSION["id_consultorio"] = isset($datosUsuario["id_consultorio"])
            ? (int) $datosUsuario["id_consultorio"]
            : null;

        // --- CSRF: token nuevo en cada login ---
        // Se activa automáticamente en todos los endpoints nuevos
        // (secretariosA, reportesA, consultoriosA, doctoresA, citasA)
        // porque ellos lo exigen solo si existe en sesión.
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    // =========================================================================
    //  MANEJO DE ERRORES
    // =========================================================================
    private function redireccionarConError(string $codigoError): void
    {
        sleep(1);
        header("Location: " . BASE_URL . "index.php?error=" . $codigoError);
        exit();
    }
}