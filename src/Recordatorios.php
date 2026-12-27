<?php
declare(strict_types=1);
namespace Clinica;

final class Recordatorios
{
    private const ELEGIBLES = " FROM citas c
        JOIN pacientes p ON p.id=c.id_paciente
        JOIN usuarios u ON p.id_usuario=u.id
        JOIN doctores d ON d.id=c.id_doctor
        JOIN usuarios profesional ON profesional.id=d.id_usuario
        JOIN consultorios co ON co.id=c.id_consultorio
        JOIN inicio i ON i.id=1
        WHERE p.recordatorios=1 AND p.estado_historial='Activo' AND p.eliminado_en IS NULL
          AND u.estado='Activo' AND u.eliminado_en IS NULL
          AND profesional.estado='Activo' AND profesional.eliminado_en IS NULL
          AND c.estado='Pendiente' AND c.eliminado_en IS NULL AND c.recordatorio_enviado_fecha IS NULL
          AND NOT EXISTS (SELECT 1 FROM recordatorio_entregas re WHERE re.id_cita=c.id AND re.inicio=c.inicio AND re.estado<>'Rechazado')
          AND c.inicio>NOW() AND c.inicio<=DATE_ADD(NOW(), INTERVAL ? HOUR)";

    public function __construct(private readonly Db $db) {}

    /**
     * Sin transporte se consulta el lote sin marcar turnos ni leer destinatarios.
     * @param null|callable(array):bool $entregar Confirma la aceptación del correo.
     * @return array{pendientes:int,enviados:int,omitidos:int,fallos:int}|null Null si otro proceso tiene el bloqueo.
     */
    public function procesar(int $horas, ?callable $entregar = null): ?array
    {
        if (!$this->db->fila("SELECT GET_LOCK('clinica.recordatorios',0) adquirido")['adquirido']) {
            return null;
        }
        try {
            $horas = max(1,min(72,$horas));
            $lote = $this->db->lista('SELECT c.id,c.version,c.inicio,u.id usuario'.self::ELEGIBLES.
                ' ORDER BY c.inicio,c.id LIMIT 100',[$horas]);
            $resultado = ['pendientes'=>count($lote),'enviados'=>0,'omitidos'=>0,'fallos'=>0];
            if (!$entregar) return $resultado;

            foreach ($lote as $turno) {
                // El paciente puede revocar su permiso o mover el turno durante el lote.
                $fila = $this->db->fila('SELECT c.inicio,u.email,p.nombre,d.apellido,co.nombre sede,i.intro'.
                    self::ELEGIBLES.' AND c.id=? AND c.version=? AND u.id=?',
                    [$horas,$turno['id'],$turno['version'],$turno['usuario']]);
                if (!$fila) {
                    $resultado['omitidos']++;
                    continue;
                }
                if (!filter_var($fila['email'],FILTER_VALIDATE_EMAIL)) {
                    $resultado['fallos']++;
                    continue;
                }
                // Registrar antes del SMTP. Un fallo o caída incierta requiere conciliación.
                $this->db->consulta("INSERT INTO recordatorio_entregas(id_cita,inicio,estado)
                    VALUES(?,?,'EnCurso') ON DUPLICATE KEY UPDATE
                    intentos=intentos+1,estado='EnCurso'",[$turno['id'],$turno['inicio']]);
                try {
                    $aceptado = $entregar($fila);
                } catch (\Throwable) {
                    $this->db->consulta("UPDATE recordatorio_entregas SET estado='Incierto' WHERE id_cita=? AND inicio=?",
                        [$turno['id'],$turno['inicio']]);
                    $resultado['fallos']++;
                    continue;
                }
                $this->db->consulta("UPDATE recordatorio_entregas SET estado=? WHERE id_cita=? AND inicio=?",
                    [$aceptado?'Aceptado':'Rechazado',$turno['id'],$turno['inicio']]);
                if (!$aceptado) {
                    $resultado['fallos']++;
                    continue;
                }
                // Evitar una transacción abierta durante SMTP. Nunca marcar otra fecha como enviada.
                $marcado = $this->db->consulta("UPDATE citas SET recordatorio_enviado_fecha=NOW()
                    WHERE id=? AND inicio=? AND version=? AND estado='Pendiente' AND eliminado_en IS NULL
                    AND recordatorio_enviado_fecha IS NULL",[$turno['id'],$turno['inicio'],$turno['version']]);
                $resultado[$marcado->rowCount() === 1 ? 'enviados' : 'fallos']++;
            }
            return $resultado;
        } finally {
            $this->db->consulta("SELECT RELEASE_LOCK('clinica.recordatorios')");
        }
    }
}
