<?php
declare(strict_types=1);
namespace Clinica;

use DomainException;

final class Medicamentos
{
    private const EQUIPO = ['Administrador','Doctor'];

    public function __construct(private Db $db) {}

    public function catalogo(): array
    {
        Sesion::exigir(self::EQUIPO);
        return $this->db->lista("SELECT f.nombre_generico,mp.id,mp.presentacion,mp.es_cronico,mp.observaciones,
            mp.version,mp.estado,mp.activo,(f.activo=1 AND f.estado='aprobado') generico_activo,
            (SELECT MAX(id) FROM catalogo_propuestas WHERE id_presentacion=mp.id AND estado='Aprobada') aprobacion,
            (SELECT MAX(id) FROM catalogo_propuestas WHERE id_presentacion=mp.id AND estado='Pendiente') pendiente,
            (SELECT motivo FROM catalogo_suspensiones WHERE id_presentacion=mp.id ORDER BY id DESC LIMIT 1) suspension
            FROM medicamento_presentaciones mp JOIN farmacos f ON f.id=mp.id_farmaco
            ORDER BY f.nombre_generico,mp.presentacion");
    }

    public function propuestas(): array
    {
        Sesion::exigir(self::EQUIPO);
        return $this->db->lista("SELECT p.*,u.usuario solicitante,r.usuario profesional
            FROM catalogo_propuestas p JOIN usuarios u ON u.id=p.autor LEFT JOIN usuarios r ON r.id=p.revisor
            ORDER BY p.estado='Pendiente' DESC,p.id DESC");
    }

    private function texto(Entrada $e, string $campo): string
    {
        $texto = preg_replace('/\s+/u',' ',$e->texto($campo,255,true));
        if (trim($texto)==='') throw new DomainException('Completá el nombre y la presentación.');
        return trim($texto);
    }

    private function presentacion(Entrada $e): array
    {
        $p = $this->db->fila("SELECT mp.*,f.nombre_generico FROM medicamento_presentaciones mp
            JOIN farmacos f ON f.id=mp.id_farmaco WHERE mp.id=? AND f.activo=1 AND f.estado='aprobado'
            AND mp.estado<>'retirado' FOR UPDATE",[$e->id()]);
        if (!$p || $p['version']!==$e->id('version')) throw new DomainException('La presentación cambió. Actualizá el catálogo.');
        return $p;
    }

    public function proponer(Entrada $e, bool $reactivar=false): string
    {
        Sesion::exigir(self::EQUIPO);
        if ($reactivar) {
            $p = $this->presentacion($e);
            if ($p['activo'] && $p['estado']==='aprobado') throw new DomainException('La presentación ya está activa.');
            $datos = [$p['nombre_generico'],$p['presentacion'],$p['es_cronico'],$p['observaciones'],$p['id']];
        } else {
            $generico = $this->texto($e,'generico');
            $nombre = $this->texto($e,'descripcion');
            $this->comprobarAlta($generico,$nombre);
            $datos = [$generico,$nombre,(int)$e->opcion('cronico',['0','1']),$e->texto('observaciones',1000),null];
        }
        try {
            $id = $this->db->insertar('INSERT INTO catalogo_propuestas(generico,presentacion,cronico,observaciones,id_presentacion,autor)
                VALUES(?,?,?,?,?,?)',[...$datos,$_SESSION['id']]);
        } catch (\PDOException $ex) {
            if (($ex->errorInfo[1]??0)===1062) throw new DomainException('Ya existe una propuesta pendiente para esa presentación.');
            throw $ex;
        }
        $this->db->auditar('Propuesta de catálogo','propuesta',$id);
        return 'Propuesta guardada. Queda pendiente de revisión profesional.';
    }

    private function comprobarAlta(string $generico,string $nombre): ?int
    {
        $f = $this->db->fila('SELECT id,activo,estado FROM farmacos WHERE nombre_generico=? FOR UPDATE',[$generico]);
        if (!$f) return null;
        if (!$f['activo'] || $f['estado']!=='aprobado') throw new DomainException('El fármaco de origen no está habilitado.');
        if ($this->db->fila('SELECT id FROM medicamento_presentaciones WHERE id_farmaco=? AND presentacion=? FOR UPDATE',[$f['id'],$nombre])) {
            throw new DomainException('La presentación ya existe. Revisá su estado en el catálogo.');
        }
        return $f['id'];
    }

    public function revisar(Entrada $e): string
    {
        Sesion::exigir(['Doctor']);
        $p = $this->db->fila("SELECT * FROM catalogo_propuestas WHERE id=? AND estado='Pendiente' FOR UPDATE",[$e->id()]);
        if (!$p) throw new DomainException('La propuesta ya fue revisada o no existe.');
        if ($p['autor']===$_SESSION['id']) throw new DomainException('Debe revisar la propuesta otro profesional.');
        $decision = $e->opcion('decision',['Aprobada','Rechazada']);
        $motivo = $e->texto('motivo',500,$decision==='Rechazada');
        $mp = $p['id_presentacion'];
        if ($decision==='Aprobada') {
            if ($mp) {
                $actual = $this->db->consulta("UPDATE medicamento_presentaciones mp JOIN farmacos f ON f.id=mp.id_farmaco
                    SET mp.activo=1,mp.estado='aprobado',mp.version=mp.version+1
                    WHERE mp.id=? AND mp.estado<>'retirado' AND (mp.activo=0 OR mp.estado='suspendido')
                    AND f.activo=1 AND f.estado='aprobado' AND f.nombre_generico=? AND mp.presentacion=?",
                    [$mp,$p['generico'],$p['presentacion']]);
                if (!$actual->rowCount()) throw new DomainException('La presentación ya no admite la reactivación.');
            } else {
                $farmaco = $this->comprobarAlta($p['generico'],$p['presentacion'])
                    ?? $this->db->insertar("INSERT INTO farmacos(nombre_generico,estado,activo) VALUES(?,'aprobado',1)",[$p['generico']]);
                $mp = $this->db->insertar("INSERT INTO medicamento_presentaciones
                    (id_farmaco,presentacion,es_cronico,observaciones,estado,activo) VALUES(?,?,?,?,'aprobado',1)",
                    [$farmaco,$p['presentacion'],$p['cronico'],$p['observaciones']]);
            }
        }
        $this->db->consulta('UPDATE catalogo_propuestas SET estado=?,motivo=?,revisor=?,revisada=NOW(),id_presentacion=? WHERE id=?',
            [$decision,$motivo,$_SESSION['id'],$mp,$p['id']]);
        $this->db->auditar('Propuesta '.mb_strtolower($decision),'propuesta',$p['id']);
        return $decision==='Aprobada' ? 'Presentación habilitada en el catálogo interno.' : 'Propuesta rechazada. El motivo quedó registrado.';
    }

    public function suspender(Entrada $e): string
    {
        Sesion::exigir(self::EQUIPO);
        $p = $this->presentacion($e);
        if (!$p['activo'] || $p['estado']!=='aprobado') throw new DomainException('La presentación ya está fuera de uso.');
        $this->db->consulta("INSERT INTO catalogo_suspensiones(id_presentacion,actor,motivo) VALUES(?,?,?)",
            [$p['id'],$_SESSION['id'],$e->texto('motivo',500,true)]);
        $this->db->consulta("UPDATE medicamento_presentaciones SET estado='suspendido',activo=0,version=version+1 WHERE id=?",[$p['id']]);
        $this->db->auditar('Suspensión del catálogo','presentacion',$p['id']);
        return 'Presentación suspendida. Las atenciones anteriores conservan el registro.';
    }
}
