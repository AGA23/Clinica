<?php
declare(strict_types=1);

require_once "ConexionBD.php";

// =====================================================================
//  EXCEPCIONES DE DOMINIO
// =====================================================================

class TratamientoException extends RuntimeException {}
final class TratamientoNoEncontradoException extends TratamientoException {}
final class TratamientoDuplicadoException   extends TratamientoException {}
final class TratamientoEnUsoException       extends TratamientoException {}
final class TratamientoDatosInvalidosException extends TratamientoException {}
final class TratamientoPersistenciaException   extends TratamientoException {}


class TratamientosM
{
    // =========================================================================
    //  LECTURA
    // =========================================================================

    /** @return array<int,array<string,mixed>> */
    public static function ListarTratamientosM(?int $id_consultorio_secretario = null): array
    {
        try {
            if ($id_consultorio_secretario !== null) {
                $sql = "SELECT t.* FROM tratamientos t
                        INNER JOIN consultorio_tratamiento ct ON t.id = ct.id_tratamiento
                        WHERE ct.id_consultorio = :id_consultorio
                        ORDER BY t.activo DESC, t.nombre ASC";
                $stmt = ConexionBD::getInstancia()->prepare($sql);
                $stmt->execute([':id_consultorio' => $id_consultorio_secretario]);
            } else {
                $sql = "SELECT * FROM tratamientos ORDER BY activo DESC, nombre ASC";
                $stmt = ConexionBD::getInstancia()->query($sql);
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error en ListarTratamientosM: " . $e->getMessage());
            throw new TratamientoPersistenciaException('Error al listar los tratamientos.', 0, $e);
        }
    }

    /** @return array<int,array<string,mixed>> */
    public static function ObtenerTratamientosActivosM(): array
    {
        try {
            $stmt = ConexionBD::getInstancia()->query(
                "SELECT id, nombre, duracion_minutos
                   FROM tratamientos
                  WHERE activo = 1
                  ORDER BY nombre ASC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientosActivosM: " . $e->getMessage());
            throw new TratamientoPersistenciaException('Error al listar tratamientos activos.', 0, $e);
        }
    }

    /** @throws TratamientoNoEncontradoException */
    public static function ObtenerTratamientoM(int $id): array
    {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT * FROM tratamientos WHERE id = :id LIMIT 1"
            );
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                throw new TratamientoNoEncontradoException('El tratamiento no existe.');
            }
            return $row;
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientoM: " . $e->getMessage());
            throw new TratamientoPersistenciaException('Error al obtener el tratamiento.', 0, $e);
        }
    }

    public static function VerificarPertenenciaTratamientoM(int $id_tratamiento, string $rol, ?int $id_consultorio = null): bool
    {
        if ($rol === 'Administrador') {
            return true;
        }
        if ($rol === 'Secretario' && $id_consultorio !== null) {
            try {
                $stmt = ConexionBD::getInstancia()->prepare(
                    "SELECT 1 FROM consultorio_tratamiento
                      WHERE id_consultorio = :id_consultorio
                        AND id_tratamiento = :id_tratamiento
                      LIMIT 1"
                );
                $stmt->execute([
                    ':id_consultorio' => $id_consultorio,
                    ':id_tratamiento' => $id_tratamiento,
                ]);
                return $stmt->fetchColumn() !== false;
            } catch (PDOException $e) {
                error_log("Error en VerificarPertenenciaTratamientoM: " . $e->getMessage());
                throw new TratamientoPersistenciaException('Error al verificar la pertenencia del tratamiento.', 0, $e);
            }
        }
        return false;
    }

    // =========================================================================
    //  ESCRITURA
    // =========================================================================

    /**
     * @throws TratamientoDuplicadoException
     * @throws TratamientoPersistenciaException
     */
    public static function CrearTratamientoM(
        string $nombre,
        ?int $id_consultorio_secretario = null,
        int $duracion_minutos = 30
    ): int {
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            throw new TratamientoDatosInvalidosException('Nombre de tratamiento inválido.');
        }
        if ($duracion_minutos < 5 || $duracion_minutos > 480) {
            throw new TratamientoDatosInvalidosException('Duración fuera de rango (5-480 min).');
        }

        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();

            $stmt_insert = $pdo->prepare(
                "INSERT INTO tratamientos (nombre, duracion_minutos, activo)
                 VALUES (:nombre, :duracion, 1)"
            );
            $stmt_insert->execute([
                ':nombre'   => $nombre,
                ':duracion' => $duracion_minutos,
            ]);
            $id_nuevo_tratamiento = (int) $pdo->lastInsertId();

            if ($id_consultorio_secretario !== null) {
                $pdo->prepare(
                    "INSERT INTO consultorio_tratamiento (id_consultorio, id_tratamiento)
                     VALUES (:id_consultorio, :id_tratamiento)"
                )->execute([
                    ':id_consultorio' => $id_consultorio_secretario,
                    ':id_tratamiento' => $id_nuevo_tratamiento,
                ]);
            }

            $pdo->commit();
            return $id_nuevo_tratamiento;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error en CrearTratamientoM: " . $e->getMessage());
            if ((string) $e->getCode() === '23000') {
                throw new TratamientoDuplicadoException(
                    'El tratamiento ya existe (nombre duplicado).', 0, $e
                );
            }
            throw new TratamientoPersistenciaException('Error al crear el tratamiento.', 0, $e);
        }
    }

    /**
     * @throws TratamientoDuplicadoException
     * @throws TratamientoNoEncontradoException
     * @throws TratamientoPersistenciaException
     */
    public static function ActualizarTratamientoM(
        int $id,
        string $nombre,
        int $duracion_minutos = 30,
        int $activo = 1
    ): void {
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            throw new TratamientoDatosInvalidosException('Nombre de tratamiento inválido.');
        }
        if ($duracion_minutos < 5 || $duracion_minutos > 480) {
            throw new TratamientoDatosInvalidosException('Duración fuera de rango (5-480 min).');
        }
        if (!in_array($activo, [0, 1], true)) {
            throw new TratamientoDatosInvalidosException('Estado activo inválido.');
        }

        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "UPDATE tratamientos
                    SET nombre = :nombre, duracion_minutos = :duracion, activo = :activo
                  WHERE id = :id"
            );
            $stmt->execute([
                ':nombre'   => $nombre,
                ':duracion' => $duracion_minutos,
                ':activo'   => $activo,
                ':id'       => $id,
            ]);
            if ($stmt->rowCount() === 0) {
                throw new TratamientoNoEncontradoException('El tratamiento no existe o no se modificó.');
            }
        } catch (PDOException $e) {
            error_log("Error en ActualizarTratamientoM: " . $e->getMessage());
            if ((string) $e->getCode() === '23000') {
                throw new TratamientoDuplicadoException('Ya existe otro tratamiento con ese nombre.', 0, $e);
            }
            throw new TratamientoPersistenciaException('Error al actualizar el tratamiento.', 0, $e);
        }
    }

    /**
     * Intenta borrado físico; si falla por FK, hace soft-delete (activo = 0).
     * Ambos pasos dentro de una transacción para evitar estados indeterminados.
     *
     * @throws TratamientoNoEncontradoException
     * @throws TratamientoPersistenciaException
     */
    public static function BorrarTratamientoM(int $id): void
    {
        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("DELETE FROM tratamientos WHERE id = :id");
            $stmt->execute([':id' => $id]);

            // Si el DELETE se ejecutó sin excepción, commit directo
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Violación de FK → soft-delete
            if ((string) $e->getCode() === '23000') {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare(
                        "UPDATE tratamientos SET activo = 0 WHERE id = :id"
                    );
                    $stmt->execute([':id' => $id]);
                    if ($stmt->rowCount() === 0) {
                        $pdo->rollBack();
                        throw new TratamientoNoEncontradoException('El tratamiento no existe.');
                    }
                    $pdo->commit();
                    return;
                } catch (PDOException $e2) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log("Error al hacer soft-delete de tratamiento: " . $e2->getMessage());
                    throw new TratamientoPersistenciaException('Error al desactivar el tratamiento.', 0, $e2);
                }
            }
            error_log("Error en BorrarTratamientoM: " . $e->getMessage());
            throw new TratamientoPersistenciaException('Error al eliminar el tratamiento.', 0, $e);
        }
    }

    // =========================================================================
    //  CONSULTAS POR CONSULTORIO / DOCTOR
    // =========================================================================

    /** @return array<int,array<string,mixed>> */
    public static function ObtenerTratamientosPorConsultorioM(int $id_consultorio): array
    {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT t.* FROM tratamientos t
                 INNER JOIN consultorio_tratamiento ct ON t.id = ct.id_tratamiento
                 WHERE ct.id_consultorio = :id_consultorio AND t.activo = 1
                 ORDER BY t.nombre ASC"
            );
            $stmt->execute([':id_consultorio' => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientosPorConsultorioM: " . $e->getMessage());
            throw new TratamientoPersistenciaException('Error al listar tratamientos del consultorio.', 0, $e);
        }
    }

    public static function ObtenerNombreTratamientoM(int $id_tratamiento): string
    {
        if ($id_tratamiento <= 0) {
            return 'Consulta General';
        }
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT nombre FROM tratamientos WHERE id = :id LIMIT 1"
            );
            $stmt->execute([':id' => $id_tratamiento]);
            return $stmt->fetchColumn() ?: 'Consulta General';
        } catch (PDOException $e) {
            error_log("Error en ObtenerNombreTratamientoM: " . $e->getMessage());
            return 'Consulta General';
        }
    }

    /** @return array<int,array<string,mixed>> */
    static public function ListarTratamientosPorDoctorM(int $id_doctor): array
    {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT t.id, t.nombre, t.duracion_minutos
                   FROM tratamientos t
                   INNER JOIN doctor_tratamiento dt ON t.id = dt.id_tratamiento
                  WHERE dt.id_doctor = :id_doctor AND t.activo = 1
                  ORDER BY t.nombre ASC"
            );
            $stmt->execute([':id_doctor' => $id_doctor]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error en ListarTratamientosPorDoctorM: " . $e->getMessage());
            throw new TratamientoPersistenciaException('Error al listar tratamientos del doctor.', 0, $e);
        }
    }

    // =========================================================================
    //  MANTENIDOS POR COMPATIBILIDAD
    // =========================================================================

    /** @return array<int,int> */
    public static function ObtenerTratamientosAsignadosAConsultorioM(int $id_consultorio): array
    {
        try {
            $stmt = ConexionBD::getInstancia()->prepare(
                "SELECT id_tratamiento FROM consultorio_tratamiento WHERE id_consultorio = :id"
            );
            $stmt->execute([':id' => $id_consultorio]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0) ?: [];
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientosAsignadosAConsultorioM: " . $e->getMessage());
            throw new TratamientoPersistenciaException('Error al obtener tratamientos asignados.', 0, $e);
        }
    }

    /** @param array<int,int> $ids_tratamientos */
    public static function GuardarAsignacionConsultorioM(int $id_consultorio, array $ids_tratamientos): void
    {
        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM consultorio_tratamiento WHERE id_consultorio = :id")
                ->execute([':id' => $id_consultorio]);

            if (!empty($ids_tratamientos)) {
                $stmt_insert = $pdo->prepare(
                    "INSERT INTO consultorio_tratamiento (id_consultorio, id_tratamiento)
                     VALUES (:id_consultorio, :id_tratamiento)"
                );
                foreach ($ids_tratamientos as $id_trat) {
                    $stmt_insert->execute([
                        ':id_consultorio' => $id_consultorio,
                        ':id_tratamiento' => $id_trat,
                    ]);
                }
            }
            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error en GuardarAsignacionConsultorioM: " . $e->getMessage());
            throw new TratamientoPersistenciaException('Error al guardar la asignación de tratamientos.', 0, $e);
        }
    }
}