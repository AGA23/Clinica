<?php
require_once "ConexionBD.php";

/**
 * LogCitasM — Modelo de auditoría clínica de citas
 *
 * Marco normativo:
 *  - Ley 26.529 (Derechos del Paciente)     → Historia clínica inmutable
 *  - Ley 25.326 (Protección de Datos)       → Trazabilidad y mínimo privilegio
 *  - Resolución 221/2022 MS                 → Historia clínica electrónica auditable
 *
 * Principios de diseño:
 *  - Snapshot de identidad: el nombre y rol del usuario se congelan al momento
 *    del cambio (NO se hace JOIN a usuarios para leerlos).
 *  - Append-only: nunca UPDATE, nunca DELETE. Solo INSERT y SELECT.
 *  - Hash encadenado: cada registro contiene el hash del anterior de la misma
 *    cita, formando una cadena verificable (estilo blockchain liviano).
 *  - Mínimo privilegio en lectura: el filtro por rol se aplica en SQL, no en PHP.
 */
class LogCitasM {

    // =========================================================================
    //  1) VER LOGS — acceso total (política: solo Administrador ve el log)
    // =========================================================================
    /**
     * Devuelve los registros de auditoría.
     *
     * El control de acceso (autorización) vive en plantilla.php (router).
     * Este método aplica un sanity check: solo responde si el rol es
     * 'Administrador'. Cualquier otro rol recibe [] sin tocar la BD.
     */
    public function VerLogsCitasM($filtro_rol = null) {
        try {
            // Sanity check: política de la clínica
            if ($filtro_rol !== 'Administrador') {
                return [];
            }

            $stmt = ConexionBD::getInstancia()->prepare("
                SELECT * FROM v_historial_clinico_citas
                ORDER BY fecha_cambio DESC
            ");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("[LogCitasM::VerLogsCitasM] " . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    //  2) OBTENER LOGS DE UNA CITA ESPECÍFICA (para vista de detalle)
    // =========================================================================
    /**
     * Devuelve la traza completa de una cita, en orden cronológico.
     * Útil para mostrar el historial completo al abrir una cita.
     *
     * @param int $id_cita
     * @return array
     */
    public function ObtenerLogsPorCitaM($id_cita) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("
                SELECT * FROM v_historial_clinico_citas
                WHERE id_cita = :id_cita
                ORDER BY fecha_cambio ASC, id ASC
            ");
            $stmt->bindValue(':id_cita', $id_cita, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("[LogCitasM::ObtenerLogsPorCitaM] " . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    //  3) REGISTRAR CAMBIO — append-only con hash encadenado
    // =========================================================================
    /**
     * Registra un cambio en la auditoría con snapshot de identidad y hash
     * encadenado al último registro de la misma cita.
     *
     * @param int         $id_cita
     * @param string      $campo               Campo modificado ('estado', 'horario', etc.)
     * @param string|null $valor_anterior
     * @param string|null $valor_nuevo
     * @param string      $usuario_nombre_completo
     * @param int         $id_usuario
     * @param string      $rol_usuario
     * @param string      $ip_usuario
     * @param string      $navegador
     * @param string|null $id_sesion           (Opcional) session_id() de PHP
     * @param string|null $motivo_cambio       (Opcional) Motivo declarado del cambio
     * @return bool
     */
    public function RegistrarCambioCitaM(
        $id_cita,
        $campo,
        $valor_anterior,
        $valor_nuevo,
        $usuario_nombre_completo,
        $id_usuario,
        $rol_usuario,
        $ip_usuario,
        $navegador,
        $id_sesion = null,
        $motivo_cambio = null
    ) {
        try {
            $pdo = ConexionBD::getInstancia();

            // 1. Hash del último registro de esta cita (encadenamiento)
            $stmtH = $pdo->prepare("
                SELECT hash_fila
                FROM historial_cambios_citas
                WHERE id_cita = :id_cita
                ORDER BY id DESC
                LIMIT 1
            ");
            $stmtH->bindValue(':id_cita', $id_cita, PDO::PARAM_INT);
            $stmtH->execute();
            $hash_anterior = $stmtH->fetchColumn() ?: null;

            // 2. Fecha exacta que se va a grabar (misma que se usa en el hash)
            $fecha_cambio = date('Y-m-d H:i:s');

            // 3. Hash de integridad — el orden de los campos es el CONTRATO
            //    Si se cambia este orden, hay que cambiar también
            //    VerificarIntegridadM() y el trigger equivalente.
            $hash_fila = hash('sha256', implode('|', [
                (string)$id_cita,
                (string)$campo,
                (string)$valor_anterior,
                (string)$valor_nuevo,
                (string)$id_usuario,
                (string)$rol_usuario,
                $fecha_cambio,
                $hash_anterior ?? ''
            ]));

            // 4. INSERT — append-only, nunca UPDATE
            $stmt = $pdo->prepare("
                INSERT INTO historial_cambios_citas
                    (id_cita, campo_modificado, motivo_cambio, origen,
                     valor_anterior, valor_nuevo,
                     usuario_modifico, id_usuario, rol_usuario,
                     ip_usuario, navegador, id_sesion,
                     hash_fila, hash_anterior, fecha_cambio)
                VALUES
                    (:id_cita, :campo, :motivo, 'App',
                     :v_ant, :v_nue,
                     :user, :id_user, :rol,
                     :ip, :nav, :sesion,
                     :hash, :hash_prev, :fecha)
            ");

            $stmt->bindValue(":id_cita",   $id_cita,                 PDO::PARAM_INT);
            $stmt->bindValue(":campo",     $campo,                   PDO::PARAM_STR);
            $stmt->bindValue(":motivo",    $motivo_cambio,           PDO::PARAM_STR);
            $stmt->bindValue(":v_ant",     $valor_anterior,          PDO::PARAM_STR);
            $stmt->bindValue(":v_nue",     $valor_nuevo,             PDO::PARAM_STR);
            $stmt->bindValue(":user",      $usuario_nombre_completo, PDO::PARAM_STR);
            $stmt->bindValue(":id_user",   $id_usuario,              PDO::PARAM_INT);
            $stmt->bindValue(":rol",       $rol_usuario,             PDO::PARAM_STR);
            $stmt->bindValue(":ip",        $ip_usuario,              PDO::PARAM_STR);
            $stmt->bindValue(":nav",       $navegador,               PDO::PARAM_STR);
            $stmt->bindValue(":sesion",    $id_sesion,               PDO::PARAM_STR);
            $stmt->bindValue(":hash",      $hash_fila,               PDO::PARAM_STR);
            $stmt->bindValue(":hash_prev", $hash_anterior,           PDO::PARAM_STR);
            $stmt->bindValue(":fecha",     $fecha_cambio,            PDO::PARAM_STR);

            return $stmt->execute();

        } catch (PDOException $e) {
            // En auditoría clínica un fallo silencioso es un incidente
            error_log("[AUDIT_FAIL][CLINICA] No se pudo registrar cambio de cita {$id_cita}: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    //  4) VERIFICAR INTEGRIDAD — detecta manipulación externa
    // =========================================================================
    /**
     * Recalcula los hashes de todos los registros de una cita y compara
     * con los almacenados. Detecta:
     *   - Modificación directa por DBA / phpMyAdmin / restore parcial de backup.
     *   - Ruptura de la cadena de encadenamiento.
     *
     * @param int $id_cita
     * @return array ['ok' => bool, 'total' => int, 'alterados' => [ids], 'error' => ?string]
     */
    public function VerificarIntegridadM($id_cita) {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("
                SELECT id, campo_modificado, valor_anterior, valor_nuevo,
                       id_usuario, rol_usuario, fecha_cambio,
                       hash_fila, hash_anterior
                FROM historial_cambios_citas
                WHERE id_cita = :id_cita
                ORDER BY id ASC
            ");
            $stmt->bindValue(':id_cita', $id_cita, PDO::PARAM_INT);
            $stmt->execute();
            $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $alterados             = [];
            $hash_esperado_anterior = null;

            foreach ($registros as $r) {
                // Reconstruir el hash con el MISMO orden y contenido que el INSERT
                $hash_recalculado = hash('sha256', implode('|', [
                    (string)$id_cita,
                    (string)$r['campo_modificado'],
                    (string)$r['valor_anterior'],
                    (string)$r['valor_nuevo'],
                    (string)$r['id_usuario'],
                    (string)$r['rol_usuario'],
                    (string)$r['fecha_cambio'],
                    $r['hash_anterior'] ?? ''
                ]));

                // 1. Verificar hash propio
                if (!hash_equals($hash_recalculado, (string)$r['hash_fila'])) {
                    $alterados[] = (int)$r['id'];
                }

                // 2. Verificar encadenamiento con el registro previo
                if ($hash_esperado_anterior !== null
                    && $r['hash_anterior'] !== $hash_esperado_anterior) {
                    $alterados[] = (int)$r['id'];
                }

                $hash_esperado_anterior = $r['hash_fila'];
            }

            return [
                'ok'        => count($alterados) === 0,
                'total'     => count($registros),
                'alterados' => array_values(array_unique($alterados))
            ];

        } catch (PDOException $e) {
            error_log("[LogCitasM::VerificarIntegridadM] " . $e->getMessage());
            return [
                'ok'        => false,
                'total'     => 0,
                'alterados' => [],
                'error'     => $e->getMessage()
            ];
        }
    }
}