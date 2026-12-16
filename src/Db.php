<?php
declare(strict_types=1);
namespace Clinica;

use PDO;

final class Db
{
    public function __construct(private readonly PDO $pdo) {}

    public function consulta(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fila(string $sql, array $params = []): ?array
    {
        return $this->consulta($sql, $params)->fetch() ?: null;
    }

    public function lista(string $sql, array $params = []): array
    {
        return $this->consulta($sql, $params)->fetchAll();
    }

    public function insertar(string $sql, array $params): int
    {
        $this->consulta($sql, $params);
        return (int)$this->pdo->lastInsertId();
    }

    public function transaccion(callable $operacion): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $resultado = $operacion();
            $this->pdo->commit();
            return $resultado;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }

    public function eventosAuditoria(?int $antes): array
    {
        Sesion::exigir(['Administrador']);
        $filtro = $antes === null ? '' : 'WHERE a.id<?';
        return $this->lista("SELECT a.id,a.fecha,a.accion,a.entidad,a.referencia,u.usuario
            FROM auditoria a JOIN usuarios u ON a.actor=u.id $filtro ORDER BY a.id DESC LIMIT 51",
            $antes === null ? [] : [$antes]);
    }

    public function auditar(string $accion, string $entidad, ?int $id = null): void
    {
        $this->consulta('INSERT INTO auditoria(actor,accion,entidad,referencia) VALUES(?,?,?,?)',
            [$_SESSION['id'], $accion, $entidad, $id]);
    }
}
