<?php
declare(strict_types=1);

class TratamientosC
{
    // =========================================================================
    //  LECTURA
    // =========================================================================

    public function ListarTratamientosC(): array
    {
        $id_consultorio_secretario = null;
        if (($_SESSION['rol'] ?? '') === 'Secretario') {
            $id_consultorio_secretario = isset($_SESSION['id_consultorio'])
                ? (int) $_SESSION['id_consultorio']
                : null;
        }

        try {
            return TratamientosM::ListarTratamientosM($id_consultorio_secretario);
        } catch (TratamientoException $e) {
            error_log('[TratamientosC::ListarTratamientosC] ' . $e->getMessage());
            return [];
        }
    }

    public function ObtenerPorConsultorioC($id_consultorio): array
    {
        $id = filter_var($id_consultorio, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !in_array($activo,[0,1],true)) {
            return [];
        }
        try {
            return TratamientosM::ObtenerTratamientosPorConsultorioM((int) $id);
        } catch (TratamientoException $e) {
            error_log('[TratamientosC::ObtenerPorConsultorioC] ' . $e->getMessage());
            return [];
        }
    }

    public function ListarTratamientosPorDoctorC($id_doctor): array
    {
        $id = filter_var($id_doctor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return [];
        }
        try {
            return TratamientosM::ListarTratamientosPorDoctorM((int) $id);
        } catch (TratamientoException $e) {
            error_log('[TratamientosC::ListarTratamientosPorDoctorC] ' . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    //  ESCRITURA (POST tradicionales desde vista)
    // =========================================================================

    public function CrearTratamientoC(): void
    {
        if (!isset($_POST['crear_tratamiento'])) {
            return;
        }

        // --- CSRF ---
        if (!empty($_SESSION['csrf_token'])) {
            $tokenEnviado = $_POST['csrf_token'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'], $tokenEnviado)) {
                AlertasHelper::redirigir("tratamientos", "Token CSRF inválido. Recargue la página.", "danger", "mensaje_tratamientos");
                return;
            }
        }

        // FIX: sin FILTER_SANITIZE_SPECIAL_CHARS (corrompía el nombre)
        $nombre = is_string($_POST['nombre']??null) ? trim($_POST['nombre']) : '';
        $duracion = filter_var(
            $_POST['duracion_minutos'] ?? 30,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 5, 'max_range' => 480]]
        );

        if ($nombre === '' || $duracion === false) {
            AlertasHelper::redirigir("tratamientos", "Completá el nombre y una duración válida (5 a 480 minutos).", "warning", "mensaje_tratamientos");
            return;
        }

        $id_consultorio_secretario = null;
        if (($_SESSION['rol'] ?? '') === 'Secretario') {
            $id_consultorio_secretario = isset($_SESSION['id_consultorio'])
                ? (int) $_SESSION['id_consultorio']
                : null;
        }

        try {
            TratamientosM::CrearTratamientoM($nombre, $id_consultorio_secretario, (int) $duracion);
            AlertasHelper::redirigir("tratamientos", "¡Tratamiento creado correctamente!", "success", "mensaje_tratamientos");
        } catch (TratamientoDuplicadoException $e) {
            AlertasHelper::redirigir("tratamientos", "Ya existe un tratamiento con ese nombre.", "warning", "mensaje_tratamientos");
        } catch (TratamientoDatosInvalidosException $e) {
            AlertasHelper::redirigir("tratamientos", $e->getMessage(), "warning", "mensaje_tratamientos");
        } catch (TratamientoException $e) {
            error_log('[TratamientosC::CrearTratamientoC] ' . $e->getMessage());
            AlertasHelper::redirigir("tratamientos", "Error al crear el tratamiento.", "danger", "mensaje_tratamientos");
        }
    }

    public function ActualizarTratamientoC(): void
    {
        if (!isset($_POST['editar_tratamiento'])) {
            return;
        }

        // --- CSRF ---
        if (!empty($_SESSION['csrf_token'])) {
            $tokenEnviado = $_POST['csrf_token'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'], $tokenEnviado)) {
                AlertasHelper::redirigir("tratamientos", "Token CSRF inválido. Recargue la página.", "danger", "mensaje_tratamientos");
                return;
            }
        }

        $id = filter_var(
            $_POST['id_tratamiento_editar'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        // FIX: sin FILTER_SANITIZE_SPECIAL_CHARS
        $nombre = is_string($_POST['nombre_editar']??null) ? trim($_POST['nombre_editar']) : '';
        $duracion = filter_var(
            $_POST['duracion_minutos_editar'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 5, 'max_range' => 480]]
        );
        $activo = filter_var($_POST['activo_editar'] ?? null,FILTER_VALIDATE_INT);

        if ($id === false) {
            AlertasHelper::redirigir("tratamientos", "ID de tratamiento no válido.", "danger", "mensaje_tratamientos");
            return;
        }
        if ($nombre === '') {
            AlertasHelper::redirigir("tratamientos", "Completá el nombre y una duración válida (5 a 480 minutos).", "warning", "mensaje_tratamientos");
            return;
        }

        $rol = $_SESSION['rol'] ?? '';
        $id_consultorio = isset($_SESSION['id_consultorio']) ? (int) $_SESSION['id_consultorio'] : null;

        try {
            if (!TratamientosM::VerificarPertenenciaTratamientoM((int) $id, $rol, $id_consultorio)) {
                AlertasHelper::redirigir("tratamientos", "Permiso denegado para editar este tratamiento.", "danger", "mensaje_tratamientos");
                return;
            }

            TratamientosM::ActualizarTratamientoM((int) $id, $nombre, (int) $duracion, (int) $activo);
            AlertasHelper::redirigir("tratamientos", "¡Tratamiento actualizado exitosamente!", "success", "mensaje_tratamientos");

        } catch (TratamientoDuplicadoException $e) {
            AlertasHelper::redirigir("tratamientos", "Ya existe otro tratamiento con ese nombre.", "warning", "mensaje_tratamientos");
        } catch (TratamientoDatosInvalidosException | TratamientoNoEncontradoException $e) {
            AlertasHelper::redirigir("tratamientos", $e->getMessage(), "danger", "mensaje_tratamientos");
        } catch (TratamientoException $e) {
            error_log('[TratamientosC::ActualizarTratamientoC] ' . $e->getMessage());
            AlertasHelper::redirigir("tratamientos", "Error al actualizar el tratamiento.", "danger", "mensaje_tratamientos");
        }
    }

    // =========================================================================
    //  AJAX
    // =========================================================================

    public function ObtenerTratamientoAjaxC($id): array
    {
        $idTrat = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idTrat === false) {
            return ['success' => false, 'error' => 'ID de tratamiento inválido.'];
        }

        $rol = $_SESSION['rol'] ?? '';
        $idConsultorio = isset($_SESSION['id_consultorio']) ? (int) $_SESSION['id_consultorio'] : null;

        try {
            if (!TratamientosM::VerificarPertenenciaTratamientoM((int) $idTrat, $rol, $idConsultorio)) {
                return ['success' => false, 'error' => 'Permiso denegado sobre este tratamiento.'];
            }
            return ['success' => true, 'datos' => TratamientosM::ObtenerTratamientoM((int) $idTrat)];

        } catch (TratamientoNoEncontradoException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (TratamientoException $e) {
            error_log('[TratamientosC::ObtenerTratamientoAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al obtener el tratamiento.'];
        }
    }

    public function BorrarTratamientoAjaxC($id): array
    {
        $idTrat = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idTrat === false) {
            return ['success' => false, 'error' => 'ID de tratamiento inválido.'];
        }

        $rol = $_SESSION['rol'] ?? '';
        $idConsultorio = isset($_SESSION['id_consultorio']) ? (int) $_SESSION['id_consultorio'] : null;

        try {
            if (!TratamientosM::VerificarPertenenciaTratamientoM((int) $idTrat, $rol, $idConsultorio)) {
                return ['success' => false, 'error' => 'Permiso denegado para eliminar este tratamiento.'];
            }
            TratamientosM::BorrarTratamientoM((int) $idTrat);
            return ['success' => true];

        } catch (TratamientoNoEncontradoException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (TratamientoException $e) {
            error_log('[TratamientosC::BorrarTratamientoAjaxC] ' . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno al eliminar el tratamiento.'];
        }
    }
}