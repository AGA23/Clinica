<?php
declare(strict_types=1);
namespace Clinica;

use DomainException;

final class Agenda
{
    public function __construct(private Db $db) {}

    private function alcance(): array
    {
        return match ($_SESSION['rol']) {
            'Secretario'=>['c.id_consultorio=?', [(int)$_SESSION['id_consultorio']]],
            'Doctor'=>['c.id_doctor=?', [$_SESSION['perfil']]],
            'Paciente'=>['c.id_paciente=?', [$_SESSION['perfil']]],
            'Administrador'=>['1=1', []],
            default=>Sesion::denegar()
        };
    }

    private const SELECT = "SELECT c.id,c.inicio,c.fin,c.estado,c.id_paciente,c.id_doctor,c.id_consultorio,c.version,
        c.obra_social_snapshot,c.plan_snapshot,c.id_cobertura_aplicada,
        (c.id_cobertura_aplicada IS NULL OR EXISTS(SELECT 1".Coberturas::HABILITADAS."
          AND pc.id=c.id_cobertura_aplicada AND pc.id_paciente=c.id_paciente
          AND (pc.desde IS NULL OR pc.desde<=DATE(c.inicio)) AND (pc.hasta IS NULL OR pc.hasta>=DATE(c.inicio)))) vigente,
        au.estado autorizacion,au.coseguro,au.codigo,au.fecha fecha_autorizacion,
        CONCAT_WS(' ',p.nombre,p.apellido) paciente,CONCAT_WS(' ',d.nombre,d.apellido) profesional,co.nombre consultorio
        FROM citas c JOIN pacientes p ON p.id=c.id_paciente JOIN doctores d ON d.id=c.id_doctor
        JOIN consultorios co ON co.id=c.id_consultorio
        LEFT JOIN autorizaciones au ON au.id=(SELECT MAX(a.id) FROM autorizaciones a WHERE a.id_cita=c.id)
         AND au.id_cobertura=c.id_cobertura_aplicada AND au.inicio=c.inicio AND au.fin=c.fin
         AND au.id_doctor=c.id_doctor AND au.id_consultorio=c.id_consultorio
        WHERE c.eliminado_en IS NULL AND ";

    public function dia(string $fecha): array
    {
        [$filtro,$ids] = $this->alcance();
        $this->db->auditar('Consulta de agenda','turno');
        return $this->db->lista(self::SELECT."$filtro AND c.inicio>=? AND c.inicio<DATE_ADD(?, INTERVAL 1 DAY) ORDER BY c.inicio,c.id",
            [...$ids,$fecha,$fecha]);
    }

    public function proximos(bool $anteriores = false): array
    {
        [$filtro,$ids] = $this->alcance();
        $orden = $anteriores ? "c.inicio<CURDATE() ORDER BY c.inicio DESC" :
            "c.inicio>=CURDATE() AND c.estado IN ('Pendiente','En Espera','En Curso') ORDER BY c.inicio";
        return $this->db->lista(self::SELECT."$filtro AND $orden LIMIT 100",$ids);
    }

    public function turno(int $id, bool $bloquear = false): array
    {
        [$filtro,$ids] = $this->alcance();
        $turno = $this->db->fila(self::SELECT."$filtro AND c.id=?".($bloquear?' FOR UPDATE':''),[...$ids,$id]);
        if (!$turno) throw new DomainException('Turno no disponible.');
        return $turno;
    }

    public function profesionales(): array
    {
        $filtro = $_SESSION['rol']==='Secretario' ? ' AND co.id=?' : '';
        return $this->db->lista("SELECT d.id,CONCAT_WS(' ',d.nombre,d.apellido) profesional,co.id sede,co.nombre consultorio
            FROM doctor_consultorio dc JOIN doctores d ON dc.id_doctor=d.id
            JOIN consultorios co ON co.id=dc.id_consultorio JOIN usuarios u ON u.id=d.id_usuario
            WHERE dc.estado='Activo' AND u.estado='Activo' AND d.eliminado_en IS NULL AND u.eliminado_en IS NULL
            AND co.estado NOT IN ('Inactivo','Mantenimiento') $filtro ORDER BY d.apellido,co.nombre",
            $filtro ? [$_SESSION['id_consultorio']] : []);
    }

    public function horarios(int $doctor, int $sede, string $fecha, int $duracion, ?int $ignorar, ?int $paciente=null): array
    {
        if ($_SESSION['rol']==='Secretario' && (int)$_SESSION['id_consultorio']!==$sede) Sesion::denegar();
        if ($_SESSION['rol']==='Paciente') $paciente=$_SESSION['perfil'];
        if ($duracion<15 || $duracion>480) throw new DomainException('Duración no válida.');
        $dia = (int)date('N',strtotime($fecha));
        $rangos = $this->db->lista("SELECT GREATEST(h.hora_inicio,s.hora_apertura) inicio, LEAST(h.hora_fin,s.hora_cierre) fin
            FROM horarios_doctores h JOIN horarios_consultorios s ON h.id_consultorio=s.id_consultorio AND h.dia_semana=s.dia_semana
            JOIN doctor_consultorio dc ON dc.id_doctor=h.id_doctor AND dc.id_consultorio=h.id_consultorio AND dc.estado='Activo'
            JOIN consultorios co ON co.id=h.id_consultorio AND co.estado NOT IN ('Inactivo','Mantenimiento')
            JOIN doctores d ON d.id=h.id_doctor AND d.eliminado_en IS NULL
            JOIN usuarios u ON u.id=d.id_usuario AND u.estado='Activo' AND u.eliminado_en IS NULL
            WHERE h.id_doctor=? AND h.id_consultorio=? AND h.dia_semana=?
            AND NOT EXISTS (SELECT 1 FROM estados_consultorios WHERE id_consultorio=h.id_consultorio
              AND fecha=? AND estado IN ('Inactivo','Mantenimiento')) ORDER BY inicio",[$doctor,$sede,$dia,$fecha]);
        $ocupados = $this->db->lista("SELECT inicio,fin FROM citas WHERE (id_doctor=? OR id_consultorio=? OR id_paciente=?) AND id<>?
            AND inicio>=? AND inicio<DATE_ADD(?,INTERVAL 1 DAY) AND estado NOT IN ('Cancelada','Ausente') AND eliminado_en IS NULL
            UNION ALL SELECT inicio,fin FROM bloqueos_doctor WHERE id_doctor=? AND (id_consultorio IS NULL OR id_consultorio=?)
            AND fin>? AND inicio<DATE_ADD(?,INTERVAL 1 DAY)",[$doctor,$sede,$paciente,$ignorar??0,$fecha,$fecha,$doctor,$sede,$fecha,$fecha]);
        $libres = [];
        foreach ($rangos as $rango) {
            $limite = strtotime($fecha.' '.$rango['fin']);
            for ($t=strtotime($fecha.' '.$rango['inicio']); $t+$duracion*60<=$limite; $t+=900) {
                if ($t<time()) continue;
                foreach ($ocupados as $ocupado) {
                    if ($t<strtotime($ocupado['fin']) && $t+$duracion*60>strtotime($ocupado['inicio'])) continue 2;
                }
                $libres[] = date('H:i',$t);
            }
        }
        return array_values(array_unique($libres));
    }

    private function vigente(Entrada $e): array
    {
        $turno = $this->turno($e->id(),true);
        if ($e->id('version')!==$turno['version']) throw new DomainException('El turno cambió. Actualizá la agenda.');
        return $turno;
    }

    public function reservar(Entrada $e): string
    {
        Sesion::exigir([...Sesion::RECEPCION,'Paciente']);
        $turno = $e->id('id',false) ? $this->vigente($e) : null;
        if ($turno && ($turno['estado']!=='Pendiente' ||
            ($_SESSION['rol']==='Paciente' && $turno['inicio']<=date('Y-m-d H:i:s')))) {
            throw new DomainException('El turno ya no admite reprogramación.');
        }
        $paciente = $turno['id_paciente'] ?? ($_SESSION['rol']==='Paciente' ? $_SESSION['perfil'] : $e->id('paciente'));
        $fecha = $e->fecha('fecha');
        $hora = $e->texto('hora',5,true);
        $duracion = $_SESSION['rol']==='Paciente'
            ? ($turno ? (int)((strtotime($turno['fin'])-strtotime($turno['inicio']))/60) : 30)
            : $e->id('duracion');
        $doctor = $e->id('doctor');
        $sede = $e->id('sede');
        $prof = $this->db->fila("SELECT d.id FROM doctores d JOIN usuarios u ON u.id=d.id_usuario
            JOIN doctor_consultorio dc ON dc.id_doctor=d.id JOIN consultorios co ON co.id=dc.id_consultorio
            WHERE d.id=? AND co.id=? AND dc.estado='Activo' AND d.eliminado_en IS NULL AND u.estado='Activo'
            AND u.eliminado_en IS NULL AND co.estado NOT IN ('Inactivo','Mantenimiento') FOR UPDATE",[$doctor,$sede]);
        if (!$prof || !in_array($hora,$this->horarios($doctor,$sede,$fecha,$duracion,$turno['id']??null,$paciente),true)) {
            throw new DomainException('El horario ya no está disponible. Elegí otro.');
        }
        $cobertura = $e->texto('cobertura',12,true)==='particular' ? null : $e->id('cobertura');
        $inicio = "$fecha $hora:00";
        $fin = date('Y-m-d H:i:s',strtotime($inicio)+60*$duracion);
        $datos = [$doctor,$sede,$inicio,$fin,$cobertura,$_SESSION['id']];
        if ($turno) {
            $id = $turno['id'];
            $this->db->consulta('UPDATE citas SET id_doctor=?,id_consultorio=?,inicio=?,fin=?,id_cobertura_aplicada=?,
                recordatorio_enviado_fecha=NULL,modificado_por=? WHERE id=?',[...$datos,$id]);
            $this->reiniciarAutorizacion($id);
        } else {
            $id = $this->db->insertar("INSERT INTO citas (id_doctor,id_consultorio,inicio,fin,id_cobertura_aplicada,
                modificado_por,id_paciente,motivo) VALUES(?,?,?,?,?,?,?,'Consulta')",[...$datos,$paciente]);
        }
        $this->db->auditar($turno?'Reprogramación':'Reserva','turno',$id);
        return $fecha;
    }

    private function reiniciarAutorizacion(int $id): void
    {
        // Incluso al volver al horario o al plan original, la verificación empieza de nuevo.
        $this->db->consulta("INSERT INTO autorizaciones(id_cita,id_cobertura,inicio,fin,id_doctor,id_consultorio,estado,actor)
            SELECT id,id_cobertura_aplicada,inicio,fin,id_doctor,id_consultorio,'Pendiente',?
            FROM citas WHERE id=? AND id_cobertura_aplicada IS NOT NULL",[$_SESSION['id'],$id]);
    }

    public function cambiarCobertura(Entrada $e): string
    {
        Sesion::exigir(Sesion::RECEPCION);
        $t = $this->vigente($e);
        if (!in_array($t['estado'],['Pendiente','En Espera'],true)) {
            throw new DomainException('La cobertura solo puede cambiarse antes de iniciar la atención.');
        }
        $nueva = $e->texto('cobertura',12,true)==='particular' ? null : $e->id('cobertura');
        if ($nueva===$t['id_cobertura_aplicada']) throw new DomainException('Elegí una cobertura diferente.');
        $this->db->consulta('UPDATE citas SET id_cobertura_aplicada=?,modificado_por=? WHERE id=?',
            [$nueva,$_SESSION['id'],$t['id']]);
        $this->reiniciarAutorizacion($t['id']);
        $this->db->auditar('Cambio de cobertura','turno',$t['id']);
        return substr($t['inicio'],0,10);
    }

    public function verificar(Entrada $e): string
    {
        Sesion::exigir(Sesion::RECEPCION);
        $t = $this->vigente($e);
        if (!$t['vigente'] || !$t['id_cobertura_aplicada'] || !in_array($t['estado'],['Pendiente','En Espera'],true)) {
            throw new DomainException('El turno no admite una verificación de cobertura.');
        }
        $estado = $e->opcion('estado',['Pendiente','Autorizada','Rechazada','No requiere']);
        $importe = str_replace(',','.',$e->texto('coseguro',13)??'');
        if ($importe!=='' && !preg_match('/^\d{1,10}(\.\d{1,2})?$/D',$importe)) {
            throw new DomainException('Ingresá el coseguro en pesos, sin separadores de miles.');
        }
        $codigo = $e->texto('codigo',60,$estado==='Autorizada');
        $id = $this->db->insertar('INSERT INTO autorizaciones(id_cita,id_cobertura,inicio,fin,id_doctor,id_consultorio,
            estado,codigo,coseguro,actor) VALUES(?,?,?,?,?,?,?,?,?,?)',[$t['id'],$t['id_cobertura_aplicada'],$t['inicio'],
            $t['fin'],$t['id_doctor'],$t['id_consultorio'],$estado,$codigo,$importe===''?null:$importe,$_SESSION['id']]);
        $this->db->consulta('UPDATE citas SET modificado_por=? WHERE id=?',[$_SESSION['id'],$t['id']]);
        $this->db->auditar('Verificación manual','autorizacion',$id);
        return 'Verificación registrada.';
    }

    public function cambiar(Entrada $e, string $accion): string
    {
        $t = $this->vigente($e);
        $id = $t['id'];
        $hoy = substr($t['inicio'],0,10)===date('Y-m-d');
        $args = [];
        switch ($accion) {
            case 'cancelar':
                if (!in_array($t['estado'],['Pendiente','En Espera'],true) ||
                    ($_SESSION['rol']==='Paciente' && ($t['estado']!=='Pendiente'||$t['inicio']<=date('Y-m-d H:i:s')))) {
                    throw new DomainException('Este turno ya no admite cancelación.');
                }
                $set = "estado='Cancelada',motivo_cancelacion=?";
                $args[] = $e->texto('motivo',255,true);
                break;
            case 'ausente':
                Sesion::exigir(Sesion::RECEPCION);
                if ($t['estado']!=='Pendiente'||$t['fin']>date('Y-m-d H:i:s')) throw new DomainException('El turno todavía no terminó.');
                $set = "estado='Ausente'";
                break;
            case 'recibir':
                Sesion::exigir(Sesion::RECEPCION);
                if (!$hoy || $t['estado']!=='Pendiente') throw new DomainException('Se requiere un turno pendiente de hoy.');
                $set = "estado='En Espera',hora_llegada=NOW()";
                break;
            case 'iniciar':
                Sesion::exigir(['Doctor']);
                if (!$hoy || $t['estado']!=='En Espera') throw new DomainException('El paciente debe estar en espera.');
                $set = "estado='En Curso',hora_atencion=NOW()";
                break;
            case 'finalizar':
                Sesion::exigir(['Doctor']);
                if ($t['estado']!=='En Curso') throw new DomainException('La atención no está en curso.');
                (new Historia($this->db))->registrar($id,$e);
                $set = "estado='Completada',hora_fin_real=NOW()";
                break;
            default: throw new DomainException('Operación no válida.');
        }
        $this->db->consulta("UPDATE citas SET $set,modificado_por=? WHERE id=?",[...$args,$_SESSION['id'],$id]);
        $this->db->auditar($accion,'turno',$id);
        return 'Turno actualizado.';
    }
}
