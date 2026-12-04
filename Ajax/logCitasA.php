<?php
/**
 * Endpoint AJAX — Traza completa de auditoría de una cita
 *
 * Patrón: mismo estilo que ajax/citasA.php
 * Autorización: solo Administrador (defensa en profundidad; el router
 * no aplica a endpoints AJAX, así que la protección vive acá).
 */

// Bootstrap: cargar entorno
require_once __DIR__ . '/../loader.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

// -----------------------------------------------------------------------------
// AUTORIZACIÓN (endpoint AJAX no pasa por plantilla.php)
// -----------------------------------------------------------------------------
if (($_SESSION['rol'] ?? '') !== 'Administrador') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Acceso denegado'
    ]);
    exit;
}

// -----------------------------------------------------------------------------
// VALIDACIÓN DE ENTRADA
// -----------------------------------------------------------------------------
$action  = $_POST['action'] ?? $_GET['action'] ?? '';
$id_cita = isset($_POST['id_cita']) ? (int)$_POST['id_cita']
         : (isset($_GET['id_cita'])  ? (int)$_GET['id_cita']  : 0);

if ($id_cita <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID de cita inválido'
    ]);
    exit;
}

// -----------------------------------------------------------------------------
// DELEGACIÓN AL CONTROLADOR
// -----------------------------------------------------------------------------
try {
    $controller = new LogCitasC();

    switch ($action) {

        // ---- Traza completa de una cita -------------------------------------
        case 'obtenerTrazaCita':
            $traza = $controller->ObtenerLogsPorCitaC($id_cita);

            // Contexto de la cita (para el header del modal)
            $contexto = null;
            if (!empty($traza[0])) {
                $primera  = $traza[0];
                $contexto = [
                    'id_cita'          => $id_cita,
                    'paciente'         => trim(($primera['paciente_apellido'] ?? '') . ', ' . ($primera['paciente_nombre'] ?? ''), ', '),
                    'paciente_doc'     => $primera['paciente_documento'] ?? '',
                    'doctor'           => trim(($primera['doctor_apellido'] ?? '') . ', ' . ($primera['doctor_nombre'] ?? ''), ', '),
                    'consultorio'      => $primera['consultorio'] ?? '',
                    'cita_inicio'      => $primera['cita_inicio'] ?? null,
                    'cita_estado'      => $primera['cita_estado_actual'] ?? null
                ];
            }

            echo json_encode([
                'success'  => true,
                'contexto' => $contexto,
                'traza'    => $traza
            ]);
            break;

        // ---- Verificar integridad de todos los registros de la cita ---------
        case 'verificarIntegridad':
            $resultado = $controller->VerificarIntegridadC($id_cita);
            echo json_encode([
                'success' => true,
                'data'    => $resultado
            ]);
            break;

        default:
            echo json_encode([
                'success' => false,
                'message' => 'Acción no reconocida'
            ]);
    }

} catch (Throwable $e) {
    error_log("[logCitasA] " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor'
    ]);
}