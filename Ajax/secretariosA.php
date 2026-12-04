<?php

declare(strict_types=1);

// --- Errores: visibles solo en desarrollo ---
$appEnv = $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production';
$isDev  = in_array($appEnv, ['development', 'dev', 'local'], true);

error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('log_errors', '1');

// --- Autoload ---
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}
require_once __DIR__ . '/../loader.php';

// --- Sesión ---
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// --- Respuesta JSON consistente ---
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

/**
 * Termina la ejecución enviando un JSON.
 * Limpia cualquier salida previa para no romper el JSON.
 */
function responder(int $httpCode, array $payload): never
{
    http_response_code($httpCode);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

// --- 1) Método HTTP ---
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['success' => false, 'error' => 'Método no permitido.']);
}

// --- 2) Autorización ---
if (($_SESSION['rol'] ?? null) !== 'Administrador') {
    responder(403, ['success' => false, 'error' => 'Acceso no autorizado.']);
}

// --- 3) CSRF (si hay token en sesión, se exige) ---
$csrfSession = $_SESSION['csrf_token'] ?? null;
if (is_string($csrfSession) && $csrfSession !== '') {
    $csrfEnviado = $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? '';
    if (!is_string($csrfEnviado) || !hash_equals($csrfSession, $csrfEnviado)) {
        responder(403, ['success' => false, 'error' => 'Token CSRF inválido.']);
    }
}

// --- 4) Acción: whitelist ---
$accion = $_POST['action'] ?? $_POST['accion'] ?? '';
if (!is_string($accion) || $accion === '') {
    responder(400, ['success' => false, 'error' => 'Acción no especificada.']);
}

$accionesValidas = ['verSecretario'];
if (!in_array($accion, $accionesValidas, true)) {
    responder(400, ['success' => false, 'error' => 'Acción no reconocida.']);
}

// --- 5) Dispatch ---
try {
    if (!class_exists('SecretariosC')) {
        throw new RuntimeException('Controlador no disponible.');
    }
    $controlador = new SecretariosC();

    switch ($accion) {
        case 'verSecretario':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id <= 0) {
                responder(400, ['success' => false, 'error' => 'ID de secretario inválido.']);
            }

            $respuesta = $controlador->ObtenerSecretarioAjaxC((int) $id);

            // Éxito o "no encontrado" → HTTP 200 con success=false (contrato del JS actual)
            responder(200, $respuesta);
            break;
    }

    // Inalcanzable si el whitelist está sincronizado con el switch
    responder(500, ['success' => false, 'error' => 'Acción no implementada.']);
} catch (Throwable $e) {
    error_log(sprintf(
        '[ajax/secretariosA] %s | %s | %s:%d | action=%s',
        get_class($e),
        $e->getMessage(),
        basename($e->getFile()),
        $e->getLine(),
        $accion
    ));

    responder(500, [
        'success' => false,
        'error'   => 'Error interno del servidor.',
        // Solo en desarrollo se incluye detalle; en prod el campo no existe
        ...($isDev ? ['debug' => $e->getMessage()] : []),
    ]);
}