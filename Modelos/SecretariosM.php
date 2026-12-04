<?php
declare(strict_types=1);

require_once __DIR__ . '/ConexionBD.php';

/* Excepciones de dominio */
class SecretarioException extends RuntimeException {}
final class SecretarioNoEncontradoException extends SecretarioException {}
final class SecretarioDuplicadoException extends SecretarioException {}
final class SecretarioNoAutorizadoException extends SecretarioException {}
final class SecretarioDatosInvalidosException extends SecretarioException {}
final class SecretarioPersistenciaException extends SecretarioException {}


final class SecretariosM
{
    public const ROL              = 'Secretario';
    public const ESTADO_ACTIVO    = 'Activo';
    public const ESTADO_INACTIVO  = 'Inactivo';
    public const ESTADO_BLOQUEADO = 'Bloqueado';

    private const MIN_PASSWORD_LEN   = 8;
    private const MAX_NOMBRE_LEN     = 100;
    private const MAX_APELLIDO_LEN   = 100;
    private const MAX_USUARIO_LEN    = 100;
    private const MAX_EMAIL_LEN      = 255;
    private const MAX_FOTO_LEN       = 255;
    private const DEFAULT_LIST_LIMIT = 100;
    private const MAX_LIST_LIMIT     = 500;

    /** Hash dummy para igualar tiempos cuando el usuario no existe. */
    private const DUMMY_HASH =
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    // =====================================================================
    // LECTURA
    // =====================================================================

    /** Devuelve el perfil del secretario o null si no existe/está eliminado. */
    public static function obtenerPorId(int $id): ?array
    {
        if ($id <= 0) {
            throw new SecretarioDatosInvalidosException('ID inválido.');
        }

        try {
            $sql = 'SELECT S.id, S.id_usuario, S.id_consultorio,
                           S.nombre, S.apellido, S.foto,
                           S.creado_en, S.actualizado_en,
                           U.usuario, U.email, U.rol, U.estado AS estado_usuario
                      FROM secretarios AS S
                INNER JOIN usuarios   AS U ON S.id_usuario = U.id
                     WHERE S.id = :id
                       AND S.eliminado_en IS NULL
                       AND U.eliminado_en IS NULL
                     LIMIT 1';
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row === false ? null : $row;
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['id' => $id]);
            throw new SecretarioPersistenciaException('No se pudo obtener el secretario.', 0, $e);
        }
    }

    /** Listado paginado de secretarios activos. */
    public static function listar(
        int $limit  = self::DEFAULT_LIST_LIMIT,
        int $offset = 0
    ): array {
        $limit  = max(1, min($limit, self::MAX_LIST_LIMIT));
        $offset = max(0, $offset);

        try {
            $sql = 'SELECT S.id, S.id_usuario, S.id_consultorio,
                           S.nombre, S.apellido, S.foto,
                           S.creado_en, S.actualizado_en,
                           C.nombre AS nombre_consultorio,
                           U.usuario, U.email, U.estado AS estado_usuario
                      FROM secretarios AS S
                INNER JOIN usuarios    AS U ON S.id_usuario = U.id
                 LEFT JOIN consultorios AS C ON S.id_consultorio = C.id
                     WHERE S.eliminado_en IS NULL
                       AND U.eliminado_en IS NULL
                  ORDER BY S.apellido ASC, S.nombre ASC
                     LIMIT :limit OFFSET :offset';
            $stmt = self::pdo()->prepare($sql);
            $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['limit' => $limit, 'offset' => $offset]);
            throw new SecretarioPersistenciaException('No se pudo listar secretarios.', 0, $e);
        }
    }

    /** Total de secretarios activos (para paginación). */
    public static function contar(): int
    {
        try {
            $sql = 'SELECT COUNT(*)
                      FROM secretarios AS S
                INNER JOIN usuarios   AS U ON S.id_usuario = U.id
                     WHERE S.eliminado_en IS NULL
                       AND U.eliminado_en IS NULL';
            return (int) self::pdo()->query($sql)->fetchColumn();
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e);
            throw new SecretarioPersistenciaException('No se pudo contar secretarios.', 0, $e);
        }
    }

    // =====================================================================
    // AUTENTICACIÓN
    // =====================================================================

    /**
     * Valida usuario+contraseña. Devuelve el perfil sin el hash o null si
     * las credenciales son inválidas. Aplica mitigación de timing y rehash.
     */
    public static function autenticar(string $usuario, string $clave): ?array
    {
        $usuario = trim($usuario);
        if ($usuario === '' || $clave === '') {
            return null;
        }

        try {
            $sql = 'SELECT S.id AS id_secretario, S.id_usuario, S.id_consultorio,
                           S.nombre, S.apellido, S.foto,
                           U.usuario, U.clave, U.email, U.rol, U.estado
                      FROM secretarios AS S
                INNER JOIN usuarios   AS U ON S.id_usuario = U.id
                     WHERE U.usuario = :usuario
                       AND S.eliminado_en IS NULL
                       AND U.eliminado_en IS NULL
                     LIMIT 1';
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute([':usuario' => $usuario]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['usuario' => $usuario]);
            throw new SecretarioPersistenciaException('Error al autenticar.', 0, $e);
        }

        // Usuario inexistente: igualar tiempo para evitar enumeración
        if ($row === false) {
            password_verify($clave, self::DUMMY_HASH);
            return null;
        }
        if ($row['estado'] !== self::ESTADO_ACTIVO) {
            return null;
        }
        if (!password_verify($clave, (string) $row['clave'])) {
            return null;
        }

        // Rehash transparente si cambió el algoritmo/coste por defecto
        if (password_needs_rehash((string) $row['clave'], PASSWORD_DEFAULT)) {
            try {
                $nuevoHash = password_hash($clave, PASSWORD_DEFAULT);
                if ($nuevoHash !== false) {
                    self::pdo()->prepare('UPDATE usuarios SET clave = :clave WHERE id = :id')
                        ->execute([':clave' => $nuevoHash, ':id' => $row['id_usuario']]);
                }
            } catch (PDOException $e) {
                self::logWarn(__METHOD__, 'Rehash falló', [
                    'id_usuario' => $row['id_usuario'],
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        unset($row['clave']);
        return $row;
    }

    // =====================================================================
    // ESCRITURA
    // =====================================================================

    /** Crea usuario + perfil de secretario de forma atómica. Devuelve el id creado. */
    public static function crear(array $datos): int
    {
        self::validarCreacion($datos);

        $nombre   = trim((string) $datos['nombre']);
        $apellido = trim((string) $datos['apellido']);
        $usuario  = trim((string) $datos['usuario']);
        $clave    = (string) $datos['clave'];
        $email    = !empty($datos['email'])          ? trim((string) $datos['email'])     : null;
        $idCons   = !empty($datos['id_consultorio']) ? (int) $datos['id_consultorio']     : null;
        $foto     = !empty($datos['foto'])           ? (string) $datos['foto']            : null;

        if (self::existeUsuarioActivo($usuario)) {
            throw new SecretarioDuplicadoException('El usuario ya existe.');
        }
        if ($email !== null && self::existeEmailActivo($email)) {
            throw new SecretarioDuplicadoException('El email ya existe.');
        }

        $hash = self::hashear($clave);

        try {
            return self::enTransaccion(
                function (PDO $pdo) use ($usuario, $hash, $email, $nombre, $apellido, $idCons, $foto): int {
                    $pdo->prepare(
                        'INSERT INTO usuarios (usuario, clave, email, rol, estado)
                         VALUES (:usuario, :clave, :email, :rol, :estado)'
                    )->execute([
                        ':usuario' => $usuario,
                        ':clave'   => $hash,
                        ':email'   => $email,
                        ':rol'     => self::ROL,
                        ':estado'  => self::ESTADO_ACTIVO,
                    ]);
                    $idUsuario = (int) $pdo->lastInsertId();

                    $pdo->prepare(
                        'INSERT INTO secretarios
                             (id_usuario, id_consultorio, nombre, apellido, foto)
                         VALUES (:id_usuario, :id_consultorio, :nombre, :apellido, :foto)'
                    )->execute([
                        ':id_usuario'     => $idUsuario,
                        ':id_consultorio' => $idCons,
                        ':nombre'         => $nombre,
                        ':apellido'       => $apellido,
                        ':foto'           => $foto,
                    ]);

                    return (int) $pdo->lastInsertId();
                }
            );
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['usuario' => $usuario]);
            self::traducirErrorIntegridad($e);
            throw new SecretarioPersistenciaException('No se pudo crear el secretario.', 0, $e);
        }
    }

    /**
     * Actualiza el perfil self-service (nombre, apellido, foto, usuario, clave).
     * No cambia consultorio ni rol. Si se pasa $idUsuarioAutenticado se valida
     * que sea el dueño del perfil.
     */
    public static function actualizarPerfil(
        array $datos,
        ?int $idUsuarioAutenticado = null
    ): void {
        if (empty($datos['id'])) {
            throw new SecretarioDatosInvalidosException('Se requiere id del secretario.');
        }
        $idSecretario = (int) $datos['id'];

        try {
            self::enTransaccion(function (PDO $pdo) use (
                $idSecretario, $datos, $idUsuarioAutenticado
            ): void {
                $info = self::buscarParaEscritura($pdo, $idSecretario);
                if ($info === null) {
                    throw new SecretarioNoEncontradoException('Secretario no encontrado.');
                }
                $idUsuario = (int) $info['id_usuario'];

                if ($idUsuarioAutenticado !== null && $idUsuarioAutenticado !== $idUsuario) {
                    throw new SecretarioNoAutorizadoException('No autorizado a modificar este perfil.');
                }

                // --- Tabla secretarios ---
                $setS = [];
                $parS = [':id' => $idSecretario];

                if (array_key_exists('nombre', $datos)) {
                    $n = trim((string) $datos['nombre']);
                    self::assertNombre($n);
                    $setS[] = 'nombre = :nombre';
                    $parS[':nombre'] = $n;
                }
                if (array_key_exists('apellido', $datos)) {
                    $a = trim((string) $datos['apellido']);
                    self::assertApellido($a);
                    $setS[] = 'apellido = :apellido';
                    $parS[':apellido'] = $a;
                }
                if (array_key_exists('foto', $datos)) {
                    // permite borrar la foto (null o cadena vacía)
                    $setS[] = 'foto = :foto';
                    $parS[':foto'] = ($datos['foto'] !== null && $datos['foto'] !== '')
                        ? (string) $datos['foto']
                        : null;
                }
                if ($setS) {
                    $pdo->prepare(
                        'UPDATE secretarios SET ' . implode(', ', $setS) .
                        ' WHERE id = :id AND eliminado_en IS NULL'
                    )->execute($parS);
                }

                // --- Tabla usuarios ---
                $setU = [];
                $parU = [':id_usuario' => $idUsuario];

                if (isset($datos['usuario']) && trim((string) $datos['usuario']) !== '') {
                    $u = trim((string) $datos['usuario']);
                    if (mb_strlen($u) > self::MAX_USUARIO_LEN) {
                        throw new SecretarioDatosInvalidosException('Usuario demasiado largo.');
                    }
                    if (self::existeUsuarioActivo($u, $idUsuario)) {
                        throw new SecretarioDuplicadoException('El usuario ya está en uso.');
                    }
                    $setU[] = 'usuario = :usuario';
                    $parU[':usuario'] = $u;
                }
                if (isset($datos['clave']) && (string) $datos['clave'] !== '') {
                    $c = (string) $datos['clave'];
                    if (strlen($c) < self::MIN_PASSWORD_LEN) {
                        throw new SecretarioDatosInvalidosException(
                            'La contraseña debe tener al menos ' . self::MIN_PASSWORD_LEN . ' caracteres.'
                        );
                    }
                    $setU[] = 'clave = :clave';
                    $parU[':clave'] = self::hashear($c);
                }
                if ($setU) {
                    $pdo->prepare(
                        'UPDATE usuarios SET ' . implode(', ', $setU) .
                        ' WHERE id = :id_usuario AND eliminado_en IS NULL'
                    )->execute($parU);
                }
            });
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['id_secretario' => $idSecretario]);
            throw new SecretarioPersistenciaException('No se pudo actualizar el perfil.', 0, $e);
        }
    }

    /** Actualización desde el panel de administración (incluye consultorio y estado). */
    public static function actualizarDesdeAdmin(int $idSecretario, array $datos): void
    {
        if ($idSecretario <= 0) {
            throw new SecretarioDatosInvalidosException('ID inválido.');
        }
        if (!isset($datos['nombre'], $datos['apellido'])) {
            throw new SecretarioDatosInvalidosException('Nombre y apellido son obligatorios.');
        }

        try {
            self::enTransaccion(function (PDO $pdo) use ($idSecretario, $datos): void {
                $info = self::buscarParaEscritura($pdo, $idSecretario);
                if ($info === null) {
                    throw new SecretarioNoEncontradoException('Secretario no encontrado.');
                }
                $idUsuario = (int) $info['id_usuario'];

                $nombre   = trim((string) $datos['nombre']);
                $apellido = trim((string) $datos['apellido']);
                self::assertNombre($nombre);
                self::assertApellido($apellido);

                $idCons = isset($datos['id_consultorio'])
                    && $datos['id_consultorio'] !== ''
                    && $datos['id_consultorio'] !== null
                        ? (int) $datos['id_consultorio']
                        : null;

                $pdo->prepare(
                    'UPDATE secretarios
                        SET nombre = :nombre, apellido = :apellido, id_consultorio = :id_consultorio
                      WHERE id = :id AND eliminado_en IS NULL'
                )->execute([
                    ':nombre'         => $nombre,
                    ':apellido'       => $apellido,
                    ':id_consultorio' => $idCons,
                    ':id'             => $idSecretario,
                ]);

                $setU = [];
                $parU = [':id_usuario' => $idUsuario];

                if (isset($datos['usuario']) && trim((string) $datos['usuario']) !== '') {
                    $u = trim((string) $datos['usuario']);
                    if (mb_strlen($u) > self::MAX_USUARIO_LEN) {
                        throw new SecretarioDatosInvalidosException('Usuario demasiado largo.');
                    }
                    if (self::existeUsuarioActivo($u, $idUsuario)) {
                        throw new SecretarioDuplicadoException('El usuario ya está en uso.');
                    }
                    $setU[] = 'usuario = :usuario';
                    $parU[':usuario'] = $u;
                }
                if (isset($datos['email']) && trim((string) $datos['email']) !== '') {
                    $em = trim((string) $datos['email']);
                    if (mb_strlen($em) > self::MAX_EMAIL_LEN) {
                        throw new SecretarioDatosInvalidosException('Email demasiado largo.');
                    }
                    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) {
                        throw new SecretarioDatosInvalidosException('Email inválido.');
                    }
                    if (self::existeEmailActivo($em, $idUsuario)) {
                        throw new SecretarioDuplicadoException('El email ya está en uso.');
                    }
                    $setU[] = 'email = :email';
                    $parU[':email'] = $em;
                }
                if (isset($datos['clave']) && (string) $datos['clave'] !== '') {
                    $c = (string) $datos['clave'];
                    if (strlen($c) < self::MIN_PASSWORD_LEN) {
                        throw new SecretarioDatosInvalidosException(
                            'La contraseña debe tener al menos ' . self::MIN_PASSWORD_LEN . ' caracteres.'
                        );
                    }
                    $setU[] = 'clave = :clave';
                    $parU[':clave'] = self::hashear($c);
                }
                if (isset($datos['estado']) && (string) $datos['estado'] !== '') {
                    if (!in_array($datos['estado'], [
                        self::ESTADO_ACTIVO, self::ESTADO_INACTIVO, self::ESTADO_BLOQUEADO,
                    ], true)) {
                        throw new SecretarioDatosInvalidosException('Estado inválido.');
                    }
                    $setU[] = 'estado = :estado';
                    $parU[':estado'] = $datos['estado'];
                }
                if ($setU) {
                    $pdo->prepare(
                        'UPDATE usuarios SET ' . implode(', ', $setU) .
                        ' WHERE id = :id_usuario AND eliminado_en IS NULL'
                    )->execute($parU);
                }
            });
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['id_secretario' => $idSecretario]);
            self::traducirErrorIntegridad($e);
            throw new SecretarioPersistenciaException('No se pudo actualizar el secretario.', 0, $e);
        }
    }

    /**
     * Soft-delete idempotente.
     * Si $eliminarUsuario=true también marca el usuario como eliminado,
     * liberando los índices UNIQUE de usuario/email activos.
     */
    public static function eliminar(
        int $id,
        ?int $idUsuarioElimina = null,
        bool $eliminarUsuario = false
    ): void {
        if ($id <= 0) {
            throw new SecretarioDatosInvalidosException('ID inválido.');
        }

        try {
            self::enTransaccion(function (PDO $pdo) use ($id, $idUsuarioElimina, $eliminarUsuario): void {
                $stmt = $pdo->prepare(
                    'SELECT id_usuario, eliminado_en FROM secretarios WHERE id = :id LIMIT 1'
                );
                $stmt->execute([':id' => $id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($row === false) {
                    throw new SecretarioNoEncontradoException('Secretario no encontrado.');
                }
                if ($row['eliminado_en'] !== null) {
                    return; // ya eliminado → idempotente
                }

                $sql    = 'UPDATE secretarios SET eliminado_en = CURRENT_TIMESTAMP';
                $params = [':id' => $id];
                if ($idUsuarioElimina !== null) {
                    $sql .= ', eliminado_por = :eliminado_por';
                    $params[':eliminado_por'] = $idUsuarioElimina;
                }
                $sql .= ' WHERE id = :id';
                $pdo->prepare($sql)->execute($params);

                if ($eliminarUsuario) {
                    $sqlU    = 'UPDATE usuarios SET eliminado_en = CURRENT_TIMESTAMP';
                    $paramsU = [':id_usuario' => $row['id_usuario']];
                    if ($idUsuarioElimina !== null) {
                        $sqlU .= ', eliminado_por = :eliminado_por';
                        $paramsU[':eliminado_por'] = $idUsuarioElimina;
                    }
                    $sqlU .= ' WHERE id = :id_usuario AND eliminado_en IS NULL';
                    $pdo->prepare($sqlU)->execute($paramsU);
                }
            });
        } catch (PDOException $e) {
            self::logError(__METHOD__, $e, ['id' => $id]);
            throw new SecretarioPersistenciaException('No se pudo eliminar el secretario.', 0, $e);
        }
    }

    // =====================================================================
    // HELPERS PRIVADOS
    // =====================================================================

    /** Valida todos los campos requeridos y sus formatos antes de insertar. */
    private static function validarCreacion(array $d): void
    {
        foreach (['nombre', 'apellido', 'usuario', 'clave'] as $campo) {
            if (!isset($d[$campo]) || trim((string) $d[$campo]) === '') {
                throw new SecretarioDatosInvalidosException("Campo obligatorio faltante: {$campo}");
            }
        }

        self::assertNombre(trim((string) $d['nombre']));
        self::assertApellido(trim((string) $d['apellido']));

        if (mb_strlen(trim((string) $d['usuario'])) > self::MAX_USUARIO_LEN) {
            throw new SecretarioDatosInvalidosException('Usuario demasiado largo.');
        }
        if (strlen((string) $d['clave']) < self::MIN_PASSWORD_LEN) {
            throw new SecretarioDatosInvalidosException(
                'La contraseña debe tener al menos ' . self::MIN_PASSWORD_LEN . ' caracteres.'
            );
        }
        if (!empty($d['email'])) {
            $em = trim((string) $d['email']);
            if (mb_strlen($em) > self::MAX_EMAIL_LEN) {
                throw new SecretarioDatosInvalidosException('Email demasiado largo.');
            }
            if (!filter_var($em, FILTER_VALIDATE_EMAIL)) {
                throw new SecretarioDatosInvalidosException('Email inválido.');
            }
        }
        if (!empty($d['foto']) && mb_strlen((string) $d['foto']) > self::MAX_FOTO_LEN) {
            throw new SecretarioDatosInvalidosException('Ruta de foto demasiado larga.');
        }
    }

    private static function assertNombre(string $n): void
    {
        if ($n === '') {
            throw new SecretarioDatosInvalidosException('El nombre no puede estar vacío.');
        }
        if (mb_strlen($n) > self::MAX_NOMBRE_LEN) {
            throw new SecretarioDatosInvalidosException('Nombre demasiado largo.');
        }
    }

    private static function assertApellido(string $a): void
    {
        if ($a === '') {
            throw new SecretarioDatosInvalidosException('El apellido no puede estar vacío.');
        }
        if (mb_strlen($a) > self::MAX_APELLIDO_LEN) {
            throw new SecretarioDatosInvalidosException('Apellido demasiado largo.');
        }
    }

    /** ¿Existe un usuario activo con ese nombre? (opcionalmente excluyendo un id). */
    private static function existeUsuarioActivo(
        string $usuario,
        ?int $excluirIdUsuario = null,
        ?PDO $pdo = null
    ): bool {
        $pdo = $pdo ?? self::pdo();
        $sql = 'SELECT 1 FROM usuarios WHERE usuario = :usuario AND eliminado_en IS NULL';
        $par = [':usuario' => $usuario];
        if ($excluirIdUsuario !== null) {
            $sql .= ' AND id != :excluir';
            $par[':excluir'] = $excluirIdUsuario;
        }
        $sql .= ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($par);

        return (bool) $stmt->fetchColumn();
    }

    /** ¿Existe un email activo con ese valor? (opcionalmente excluyendo un id). */
    private static function existeEmailActivo(
        string $email,
        ?int $excluirIdUsuario = null,
        ?PDO $pdo = null
    ): bool {
        $pdo = $pdo ?? self::pdo();
        $sql = 'SELECT 1 FROM usuarios WHERE email = :email AND eliminado_en IS NULL';
        $par = [':email' => $email];
        if ($excluirIdUsuario !== null) {
            $sql .= ' AND id != :excluir';
            $par[':excluir'] = $excluirIdUsuario;
        }
        $sql .= ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($par);

        return (bool) $stmt->fetchColumn();
    }

    /** Devuelve id e id_usuario del secretario si existe y no está eliminado. */
    private static function buscarParaEscritura(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id, id_usuario FROM secretarios
              WHERE id = :id AND eliminado_en IS NULL LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /** Hashea una contraseña en claro; falla si password_hash no puede. */
    private static function hashear(string $plano): string
    {
        $hash = password_hash($plano, PASSWORD_DEFAULT);
        if ($hash === false) {
            throw new SecretarioPersistenciaException('No se pudo hashear la contraseña.');
        }
        return $hash;
    }

    /** Convierte errores de integridad SQL (23xxx) en excepciones de dominio. */
    private static function traducirErrorIntegridad(PDOException $e): void
    {
        if (substr((string) $e->getCode(), 0, 2) !== '23') {
            return;
        }
        $msg = $e->getMessage();

        if (strpos($msg, 'idx_usuario_activo_unico') !== false) {
            throw new SecretarioDuplicadoException('El usuario ya existe.', 0, $e);
        }
        if (strpos($msg, 'idx_email_activo_unico') !== false) {
            throw new SecretarioDuplicadoException('El email ya existe.', 0, $e);
        }
        if (strpos($msg, 'secretarios_ibfk_2') !== false) {
            throw new SecretarioDatosInvalidosException('El consultorio indicado no existe.', 0, $e);
        }
    }

    /** Acceso al PDO. ConexionBD debe usar ERRMODE_EXCEPTION. */
    private static function pdo(): PDO
    {
        return ConexionBD::getInstancia();
    }

    /**
     * Ejecuta $fn dentro de una transacción y garantiza rollback ante
     * cualquier Throwable. Repropaga la excepción original.
     */
    private static function enTransaccion(callable $fn)
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $resultado = $fn($pdo);
            $pdo->commit();
            return $resultado;
        } catch (Throwable $e) {
            try {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } catch (Throwable $rollbackError) {
                self::logWarn(__METHOD__, 'Rollback falló', [
                    'original' => $e->getMessage(),
                    'rollback' => $rollbackError->getMessage(),
                ]);
            }
            throw $e;
        }
    }

    private static function logError(string $metodo, Throwable $e, array $ctx = []): void
    {
        error_log(sprintf(
            '[%s] %s | code=%s | %s | ctx=%s',
            $metodo,
            get_class($e),
            method_exists($e, 'getCode') ? (string) $e->getCode() : '-',
            $e->getMessage(),
            json_encode($ctx, JSON_UNESCAPED_UNICODE)
        ));
    }

    private static function logWarn(string $metodo, string $msg, array $ctx = []): void
    {
        error_log(sprintf(
            '[%s] WARN: %s | ctx=%s',
            $metodo,
            $msg,
            json_encode($ctx, JSON_UNESCAPED_UNICODE)
        ));
    }
}