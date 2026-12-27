<?php
declare(strict_types=1);

namespace Clinica;

final class Asignaciones
{
    // Solo una lista vacía explícita permite quitar todas las asignaciones.
    public static function leerIds(mixed $raw): array
    {
        $decoded = is_string($raw) ? json_decode($raw) : null;
        if (!is_array($decoded) || count($decoded) > 10000) {
            throw new \InvalidArgumentException('Lista de tratamientos inválida.');
        }
        $out = [];
        foreach ($decoded as $item) {
            if ((!is_int($item) && !is_string($item)) ||
                !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$item) || (int)$item > 2147483647) {
                throw new \InvalidArgumentException('Identificador de tratamiento inválido.');
            }
            $out[] = (int)$item;
        }
        return array_values(array_unique($out));
    }

    public function __construct(private readonly Db $db) {}

    public function guardar(string $tipo, int $destino, array $ids, array $esperados): void
    {
        Sesion::exigir(['Administrador']);
        // Los identificadores SQL provienen exclusivamente de esta lista cerrada.
        [$entidad, $relacion, $campo] = match ($tipo) {
            'doctor' => ['SELECT id FROM doctores WHERE id=? AND eliminado_en IS NULL', 'doctor_tratamiento', 'id_doctor'],
            'consultorio' => ['SELECT id FROM consultorios WHERE id=?', 'consultorio_tratamiento', 'id_consultorio'],
        };
        $this->db->transaccion(function () use ($tipo, $destino, $ids, $esperados, $entidad, $relacion, $campo) {
            if (!$this->db->fila("$entidad FOR UPDATE", [$destino])) {
                throw new \DomainException('El profesional o consultorio ya no existe.');
            }
            // Las relaciones inactivas quedan fuera del formulario y de los cambios.
            $actuales = $this->db->consulta(
                "SELECT r.id_tratamiento FROM $relacion r JOIN tratamientos t ON t.id=r.id_tratamiento
                 WHERE r.$campo=? AND t.activo=1 ORDER BY r.id_tratamiento FOR UPDATE", [$destino]
            )->fetchAll(\PDO::FETCH_COLUMN);
            sort($esperados, SORT_NUMERIC);
            if (array_map('intval', $actuales) !== $esperados) {
                throw new \DomainException('La asignación cambió. Volvé a abrir el formulario.');
            }
            foreach (array_diff($ids, $actuales) as $id) {
                if (!$this->db->fila('SELECT id FROM tratamientos WHERE id=? AND activo=1 FOR UPDATE', [$id])) {
                    throw new \DomainException('Un tratamiento no existe o está inactivo.');
                }
                $this->db->consulta("INSERT INTO $relacion ($campo,id_tratamiento) VALUES (?,?)", [$destino, $id]);
            }
            foreach (array_diff($actuales, $ids) as $id) {
                $this->db->consulta("DELETE FROM $relacion WHERE $campo=? AND id_tratamiento=?", [$destino, $id]);
            }
            $this->db->auditar('Asignación de tratamientos', $tipo, $destino);
        });
    }
}
