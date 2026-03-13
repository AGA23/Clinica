<?php


class LoginC
{
    // =========================================================================
    //  PROCESAR LOGIN
    // =========================================================================
    public function procesarLogin()
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            return;
        }

        // Usamos trim() para evitar que espacios en blanco accidentales arruinen el login
        $usuario_ingresado = trim($_POST['usuario-Ing'] ?? '');
        $clave_ingresada = trim($_POST['clave-Ing'] ?? '');

        if (empty($usuario_ingresado) || empty($clave_ingresada)) {
            $this->redireccionarConError('2');
        }

        $datosUsuario = LoginM::ObtenerUsuarioPorUsername($usuario_ingresado);

        // Validación de hash (Excelente práctica)
        if ($datosUsuario && password_verify($clave_ingresada, $datosUsuario['clave'])) {
            $this->crearSesionUsuario($datosUsuario);
            header("Location: " . BASE_URL . "inicio");
            exit();
        } else {
            $this->redireccionarConError('1');
        }
    }

    // =========================================================================
    //  CREAR SESIÓN SEGURA
    // =========================================================================
    private function crearSesionUsuario(array $datosUsuario)
    {
        // Regenerar ID previene ataques de fijación de sesión (Session Fixation)
        session_regenerate_id(true);

        $_SESSION["Ingresar"] = true;
        $_SESSION["id"]       = (int)$datosUsuario["id"];
        $_SESSION["rol"]      = $datosUsuario["rol"];
        $_SESSION["nombre"]   = $datosUsuario["nombre"];
        $_SESSION["apellido"] = $datosUsuario["apellido"];
        $_SESSION["usuario"]  = $datosUsuario["usuario"];
        $_SESSION["foto"]     = $datosUsuario["foto"];

         
        //  incluimos al 'Doctor' para tener su consultorio a mano en la sesión.
        if (in_array($datosUsuario['rol'], ['Secretario', 'Doctor']) && isset($datosUsuario['id_consultorio'])) {
            $_SESSION["id_consultorio"] = (int)$datosUsuario["id_consultorio"];
        } else {
            $_SESSION["id_consultorio"] = null;
        }
    }

    // =========================================================================
    //  MANEJO DE ERRORES
    // =========================================================================
    private function redireccionarConError(string $codigoError)
    {
        // El sleep(1) es una excelente defensa básica contra ataques de fuerza bruta
        sleep(1);
        header("Location: " . BASE_URL . "index.php?error=" . $codigoError);
        exit();
    }
}