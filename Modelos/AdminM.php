<?php
declare(strict_types=1);

require_once "ConexionBD.php";

// =====================================================================
//  EXCEPCIONES DE DOMINIO
// =====================================================================

class AdminException extends RuntimeException {}
final class AdminNoEncontradoException extends AdminException {}
final class AdminDuplicadoException   extends AdminException {}
final class AdminUltimoException      extends AdminException {}
final class AdminDatosInvalidosException extends AdminException {}
final class AdminPersistenciaException   extends AdminException {}


class AdminM
{
    // =========================================================================
    //  MÉTODOS DE LECTURA
    // =========================================================================

    /**
     * Obtiene el perfil de un administrador por su id_usuario (FK a usuarios.id).
     *
     * @throws AdminNoEncontradoException si no existe o está eliminado
     * @throws AdminPersistenciaException si falla la BD
     */
    public static function ObtenerPerfilAdminPorUsuarioIdM(int $id_usuario): array
    {
        if ($id_usuario <= 0) {
            throw new AdminDatosInvalidosException('ID de usuario inválido.');
        }

        try {
            $sql = "SELECT a.*, u.usuario, u.email, u.rol, u.estado
                      FROM administradores a
                      JOIN usuarios u ON a.id_usuario = u.id
                     WHERE a.id_usuario = :id_usuario
                       AND a.eliminado_en IS NULL
                       AND u.eliminado_en IS NULL
                     LIMIT 1";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                throw new AdminNoEncontradoException('Administrador no encontrado.');
            }
            return $row;
        } catch (PDOException $e) {
            error_log("Error en ObtenerPerfilAdminPorUsuarioIdM: " . $e->getMessage());
            throw new AdminPersistenciaException('Error al obtener el perfil del administrador.', 0, $e);
        }
    }

    /**
     * Obtiene un administrador por su ID de tabla administradores (PK).
     * Útil si el frontend envía el ID de la tabla administradores en lugar
     * del id_usuario.
     */
    public static function ObtenerPerfilAdminPorIdM(int $id_admin): array
    {
        if ($id_admin <= 0) {
            throw new AdminDatosInvalidosException('ID de administrador inválido.');
        }

        try {
            $sql = "SELECT a.*, u.usuario, u.email, u.rol, u.estado
                      FROM administradores a
                      JOIN usuarios u ON a.id_usuario = u.id
                     WHERE a.id = :id_admin
                       AND a.eliminado_en IS NULL
                       AND u.eliminado_en IS NULL
                     LIMIT 1";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_admin' => $id_admin]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                throw new AdminNoEncontradoException('Administrador no encontrado.');
            }
            return $row;
        } catch (PDOException $e) {
            error_log("Error en ObtenerPerfilAdminPorIdM: " . $e->getMessage());
            throw new AdminPersistenciaException('Error al obtener el perfil del administrador.', 0, $e);
        }
    }

    /** @return array<int,array<string,mixed>> */
    public static function ListarAdminsM(int $id_usuario_actual): array
    {
        try {
            $sql = "SELECT a.*, u.usuario, u.estado
                      FROM administradores a
                      JOIN usuarios u ON a.id_usuario = u.id
                     WHERE a.id_usuario != :id_usuario_actual
                       AND a.eliminado_en IS NULL
                       AND u.eliminado_en IS NULL
                     ORDER BY a.apellido ASC, a.nombre ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_usuario_actual' => $id_usuario_actual]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ListarAdminsM: " . $e->getMessage());
            throw new AdminPersistenciaException('Error al listar administradores.', 0, $e);
        }
    }

    /**
     * Verifica si un usuario (por username) ya existe y está activo.
     *
     * @throws AdminPersistenciaException si falla la BD
     */
    public static function VerificarUsuarioExistenteM(string $usuario, ?int $id_excluir = null): bool
    {
        if ($usuario === '') {
            throw new AdminDatosInvalidosException('Usuario vacío.');
        }

        try {
            $sql = "SELECT 1 FROM usuarios WHERE usuario_activo = :usuario";
            $params = [':usuario' => $usuario];

            if ($id_excluir !== null) {
                $sql .= " AND id != :id_excluir";
                $params[':id_excluir'] = $id_excluir;
            }
            $sql .= " LIMIT 1";

            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            // FIX: antes devolvía true en error → "existe" falso positivo.
            // Ahora lanza para que el controlador distinga "existe" de "error de BD".
            error_log("Error en VerificarUsuarioExistenteM: " . $e->getMessage());
            throw new AdminPersistenciaException('Error al verificar el usuario.', 0, $e);
        }
    }

    // =========================================================================
    //  MÉTODOS DE ESCRITURA (TRANSACCIONALES)
    // =========================================================================

    /**
     * @throws AdminDuplicadoException   si el usuario ya existe
     * @throws AdminPersistenciaException si falla la BD
     */
    public static function CrearAdminM(array $datos): int
    {
        if (self::VerificarUsuarioExistenteM($datos['usuario'])) {
            throw new AdminDuplicadoException('El usuario ya existe.');
        }

        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();

            $stmt_user = $pdo->prepare(
                "INSERT INTO usuarios (usuario, clave, email, rol, estado)
                 VALUES (:usuario, :clave, :email, 'Administrador', 'Activo')"
            );
            $stmt_user->execute([
                ':usuario' => $datos['usuario'],
                ':clave'   => $datos['clave'],
                ':email'   => $datos['email'],
            ]);
            $id_usuario = (int) $pdo->lastInsertId();

            $pdo->prepare(
                "INSERT INTO administradores (id_usuario, nombre, apellido)
                 VALUES (:id_usuario, :nombre, :apellido)"
            )->execute([
                ':id_usuario' => $id_usuario,
                ':nombre'     => $datos['nombre'],
                ':apellido'   => $datos['apellido'],
            ]);

            $pdo->commit();
            return $id_usuario;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error en CrearAdminM: " . $e->getMessage());
            if ($e->getCode() === '23000') {
                throw new AdminDuplicadoException('El usuario o email ya existe.', 0, $e);
            }
            throw new AdminPersistenciaException('Error al crear el administrador.', 0, $e);
        }
    }

    /**
     * @throws AdminNoEncontradoException
     * @throws AdminDuplicadoException
     * @throws AdminPersistenciaException
     */
    public static function ActualizarAdminM(array $datos): void
    {
        // Validar duplicado excluyendo al propio usuario
        if (self::VerificarUsuarioExistenteM($datos['usuario'], (int) $datos['id_usuario'])) {
            throw new AdminDuplicadoException('El nombre de usuario ya está en uso.');
        }

        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();

            $pdo->prepare(
                "UPDATE administradores
                    SET nombre = :nombre, apellido = :apellido, foto = :foto
                  WHERE id_usuario = :id_usuario AND eliminado_en IS NULL"
            )->execute([
                ':nombre'     => $datos['nombre'],
                ':apellido'   => $datos['apellido'],
                ':foto'       => $datos['foto'],
                ':id_usuario' => $datos['id_usuario'],
            ]);

            $sql_parts = ["usuario = :usuario"];
            $params    = [
                ':usuario'    => $datos['usuario'],
                ':id_usuario' => $datos['id_usuario'],
            ];
            if ($datos['clave'] !== null) {
                $sql_parts[] = "clave = :clave";
                $params[':clave'] = $datos['clave'];
            }
            $pdo->prepare(
                "UPDATE usuarios SET " . implode(', ', $sql_parts) .
                " WHERE id = :id_usuario AND eliminado_en IS NULL"
            )->execute($params);

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error en ActualizarAdminM: " . $e->getMessage());
            if ($e->getCode() === '23000') {
                throw new AdminDuplicadoException('El usuario o email ya está en uso.', 0, $e);
            }
            throw new AdminPersistenciaException('Error al actualizar el administrador.', 0, $e);
        }
    }

    /**
     * Soft-delete de un administrador.
     *
     * @throws AdminUltimoException       si es el último administrador activo
     * @throws AdminNoEncontradoException
     * @throws AdminPersistenciaException
     */
    public static function BorrarAdminM(int $id_usuario_a_borrar, int $id_usuario_que_borra): void
    {
        if ($id_usuario_a_borrar === $id_usuario_que_borra) {
            throw new AdminDatosInvalidosException('No puede eliminarse a sí mismo.');
        }

        $pdo = ConexionBD::getInstancia();
        try {
            $pdo->beginTransaction();

            // Verificar que exista
            $stmt = $pdo->prepare(
                "SELECT 1 FROM administradores
                  WHERE id_usuario = :id_usuario AND eliminado_en IS NULL LIMIT 1"
            );
            $stmt->execute([':id_usuario' => $id_usuario_a_borrar]);
            if ($stmt->fetchColumn() === false) {
                throw new AdminNoEncontradoException('Administrador no encontrado.');
            }

            // FIX: validar que quede al menos otro admin activo
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM administradores a
                  JOIN usuarios u ON a.id_usuario = u.id
                  WHERE a.eliminado_en IS NULL
                    AND u.eliminado_en IS NULL
                    AND u.estado = 'Activo'
                    AND a.id_usuario != :id_usuario"
            );
            $stmt->execute([':id_usuario' => $id_usuario_a_borrar]);
            $restantes = (int) $stmt->fetchColumn();

            if ($restantes === 0) {
                throw new AdminUltimoException(
                    'No se puede eliminar al último administrador activo del sistema.'
                );
            }

            $now = date('Y-m-d H:i:s');
            $pdo->prepare(
                "UPDATE administradores
                    SET eliminado_en = :now, eliminado_por = :eliminado_por
                  WHERE id_usuario = :id_usuario"
            )->execute([
                ':now'           => $now,
                ':eliminado_por' => $id_usuario_que_borra,
                ':id_usuario'    => $id_usuario_a_borrar,
            ]);

            $pdo->prepare(
                "UPDATE usuarios
                    SET eliminado_en = :now, eliminado_por = :eliminado_por, estado = 'Inactivo'
                  WHERE id = :id_usuario"
            )->execute([
                ':now'           => $now,
                ':eliminado_por' => $id_usuario_que_borra,
                ':id_usuario'    => $id_usuario_a_borrar,
            ]);

            $pdo->commit();
        } catch (AdminException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error en BorrarAdminM: " . $e->getMessage());
            throw new AdminPersistenciaException('Error al eliminar el administrador.', 0, $e);
        }
    }
}