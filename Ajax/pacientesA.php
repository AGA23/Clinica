<?php
/**
 * Ajax/pacientesA.php
 * Endpoint para la gestión de pacientes y sus datos clínicos.
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) require_once $autoloadPath;

require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');


/* =====================================================
   SEGURIDAD: SESION REQUERIDA
===================================================== */

if (!isset($_SESSION['rol'])) {

    if (ob_get_length()) ob_clean();

    http_response_code(403);

    exit(json_encode([
        'success' => false,
        'error' => 'Acceso no autorizado.'
    ]));
}



try {

    $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';

    if (!class_exists('PacientesC')) {
        throw new Exception("El controlador PacientesC no está disponible.");
    }

    $controlador = new PacientesC();

    $respuesta = [
        'success' => false,
        'error' => 'Acción no definida.'
    ];


    switch ($accion) {


        /* =====================================================
           OBTENER PACIENTE
        ===================================================== */

        case 'obtener':

            $id = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);

            if ($id) {

                $respuesta = $controlador->ObtenerPacienteAjaxC($id);

            } else {

                $respuesta = [
                    'success' => false,
                    'error' => 'ID de paciente inválido.'
                ];

            }

        break;



        /* =====================================================
           ELIMINAR PACIENTE
        ===================================================== */

        case 'eliminar':

            if (!in_array($_SESSION['rol'], ['Administrador','Secretario'])) {

                $respuesta = [
                    'success' => false,
                    'error' => 'Permiso denegado para eliminar.'
                ];

                break;
            }

            $id = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);

            if ($id) {

                $respuesta = $controlador->BorrarPacienteAjaxC($id);

            } else {

                $respuesta = [
                    'success' => false,
                    'error' => 'ID de paciente inválido.'
                ];

            }

        break;



        /* =====================================================
           VERIFICAR USUARIO
        ===================================================== */

        case 'verificarUsuario':

            $usuario = filter_input(INPUT_POST,'usuario',FILTER_SANITIZE_SPECIAL_CHARS);

            if (!empty($usuario)) {

                $respuesta = $controlador->VerificarUsuarioAjaxC($usuario);

            } else {

                $respuesta = [
                    'success'=>false,
                    'error'=>'Usuario no proporcionado.'
                ];

            }

        break;



        /* =====================================================
           OBTENER PLANES DE OBRA SOCIAL
        ===================================================== */

        case 'obtenerPlanes':

            $id_obra_social = filter_input(INPUT_POST,'id_obra_social',FILTER_VALIDATE_INT);

            if ($id_obra_social) {

                $respuesta = $controlador->ObtenerPlanesAjaxC($id_obra_social);

            } else {

                $respuesta = [
                    'success'=>false,
                    'error'=>'Obra social inválida.'
                ];

            }

        break;



        /* =====================================================
           SUGERIR CAMBIO DE DATOS
        ===================================================== */

        case 'sugerirCambio':

            $id_paciente = filter_input(INPUT_POST,'id_paciente',FILTER_VALIDATE_INT);
            $campo = filter_input(INPUT_POST,'campo',FILTER_SANITIZE_SPECIAL_CHARS);
            $sugerencia = filter_input(INPUT_POST,'sugerencia',FILTER_SANITIZE_SPECIAL_CHARS);

            if ($id_paciente && $campo && $sugerencia) {

                $respuesta = $controlador->GuardarSugerenciaCambioAjaxC(
                    $id_paciente,
                    $campo,
                    $sugerencia
                );

            } else {

                $respuesta = [
                    'success'=>false,
                    'error'=>'Faltan datos para la sugerencia.'
                ];

            }

        break;



        /* =====================================================
           VALIDAR CONDICION CLINICA (DOCTOR)
        ===================================================== */

        case 'validarCondicionDoctor':

            if ($_SESSION['rol'] !== 'Doctor') {

                $respuesta = [
                    'success'=>false,
                    'error'=>'Permiso denegado. Solo doctores pueden validar.'
                ];

                break;
            }

            $id_condicion = filter_input(INPUT_POST,'id_condicion',FILTER_VALIDATE_INT);

            $id_doctor = $_SESSION['id'] ?? 0;

            if ($id_condicion && $id_doctor) {

                $respuesta = $controlador->ValidarCondicionClinicaDoctorAjaxC(
                    $id_condicion,
                    $id_doctor
                );

            } else {

                $respuesta = [
                    'success'=>false,
                    'error'=>'Datos incompletos para validación.'
                ];

            }

        break;



        /* =====================================================
           ELIMINAR CONDICION CLINICA
        ===================================================== */

        case 'eliminarCondicionClinica':

            if (!in_array($_SESSION['rol'], ['Administrador','Doctor'])) {

                $respuesta = [
                    'success'=>false,
                    'error'=>'Permiso denegado.'
                ];

                break;
            }

            $id_condicion = filter_input(INPUT_POST,'id_condicion',FILTER_VALIDATE_INT);

            if ($id_condicion) {

                $respuesta = $controlador->EliminarCondicionClinicaAjaxC($id_condicion);

            } else {

                $respuesta = [
                    'success'=>false,
                    'error'=>'ID de condición inválido.'
                ];

            }

        break;



        /* =====================================================
           ACCION DESCONOCIDA
        ===================================================== */

        default:

            http_response_code(400);

            $respuesta = [
                'success'=>false,
                'error'=>'Acción desconocida: '.htmlspecialchars($accion)
            ];

        break;

    }



    if (ob_get_length()) ob_clean();

    echo json_encode($respuesta);

} catch (Throwable $e) {

    if (ob_get_length()) ob_clean();

    http_response_code(500);

    echo json_encode([
        'success'=>false,
        'error'=>'Error interno del servidor.',
        'message'=>$e->getMessage(),
        'file'=>basename($e->getFile()),
        'line'=>$e->getLine()
    ]);

}