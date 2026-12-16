<?php
declare(strict_types=1);
namespace Clinica;

use DomainException;

final class Coberturas
{
    public function __construct(private Db $db) {}

    public function catalogo(): array
    {
        Sesion::exigir(Sesion::RECEPCION);
        $obras = $this->db->lista("SELECT o.*, (SELECT COUNT(DISTINCT pc.id_paciente)
            FROM paciente_cobertura pc LEFT JOIN planes_obras po ON pc.id_plan=po.id
            WHERE pc.id_obra_social=o.id AND pc.activa=1 AND o.activo=1 AND (pc.id_plan IS NULL OR po.activo=1)
              AND (pc.desde IS NULL OR pc.desde<=CURDATE()) AND (pc.hasta IS NULL OR pc.hasta>=CURDATE())) afiliados
            FROM obras_sociales o WHERE o.tipo<>'particular' ORDER BY o.activo DESC,o.nombre");
        $planes = [];
        foreach ($this->db->lista('SELECT * FROM planes_obras ORDER BY activo DESC,nombre_plan') as $plan) {
            $planes[$plan['id_obra_social']][] = $plan;
        }
        foreach ($obras as &$obra) $obra['planes'] = $planes[$obra['id']] ?? [];
        return $obras;
    }

    public function gestionar(string $accion, Entrada $e): string
    {
        Sesion::exigir(['Administrador']);
        $id = $e->id('id',$accion !== 'obra');
        if ($id) {
            $obra = $this->db->fila("SELECT * FROM obras_sociales WHERE id=? AND tipo<>'particular' FOR UPDATE",[$id]);
            if (!$obra || $obra['version'] !== $e->id('version')) throw new DomainException('El catálogo cambió. Actualizá la página.');
        }
        switch ($accion) {
            case 'obra':
                $datos = [$e->texto('nombre',150,true),$e->texto('sigla',20),$e->opcion('tipo',['obra_social','prepaga']),
                    $e->cuit(),$e->texto('registro',32)];
                if (!$id) {
                    $id = $this->db->insertar('INSERT INTO obras_sociales(nombre,sigla,tipo,cuit,registro) VALUES(?,?,?,?,?)',$datos);
                } else {
                    $this->db->consulta('UPDATE obras_sociales SET nombre=?,sigla=?,tipo=?,cuit=?,registro=? WHERE id=?',[...$datos,$id]);
                }
                break;
            case 'estadoObra':
                $this->db->consulta('UPDATE obras_sociales SET activo=1-activo WHERE id=?',[$id]);
                break;
            case 'plan':
                if (!$obra['activo']) throw new DomainException('Activá la entidad antes de cargar un plan.');
                $plan = $this->db->insertar('INSERT INTO planes_obras(id_obra_social,nombre_plan) VALUES(?,?)',[$id,$e->texto('plan',100,true)]);
                break;
            case 'estadoPlan':
                $plan = $e->id('plan');
                if (!$this->db->consulta('UPDATE planes_obras SET activo=1-activo WHERE id=? AND id_obra_social=?',[$plan,$id])->rowCount()) {
                    throw new DomainException('El plan no corresponde a la entidad.');
                }
                break;
            default: throw new DomainException('Acción desconocida.');
        }
        $this->db->consulta('UPDATE obras_sociales SET version=version+1 WHERE id=?',[$id]);
        $this->db->auditar($accion,isset($plan)?'plan':'obra_social',$plan ?? $id);
        return 'Catálogo actualizado.';
    }

    private function validarAcceso(int $paciente): void
    {
        if ($_SESSION['rol']==='Paciente') {
            if ($_SESSION['perfil']!==$paciente) Sesion::denegar();
        } else {
            Sesion::exigir(Sesion::RECEPCION);
        }
    }

    // La verificación definitiva se realiza al escribir el turno, dentro de la transacción.
    public const HABILITADAS = " FROM paciente_cobertura pc
        JOIN obras_sociales os ON os.id=pc.id_obra_social AND os.activo=1 AND os.tipo<>'particular'
        LEFT JOIN planes_obras po ON po.id=pc.id_plan AND po.id_obra_social=os.id AND po.activo=1
        WHERE pc.activa=1 AND (pc.id_plan IS NULL OR po.id IS NOT NULL)";

    public function disponibles(int $paciente, string $fecha): array
    {
        $this->validarAcceso($paciente);
        return $this->db->lista("SELECT pc.id,os.nombre,po.nombre_plan,pc.numero_afiliado".self::HABILITADAS.
            " AND pc.id_paciente=? AND (pc.desde IS NULL OR pc.desde<=?) AND (pc.hasta IS NULL OR pc.hasta>=?)
              ORDER BY os.nombre,po.nombre_plan,pc.id",[$paciente,$fecha,$fecha]);
    }

    public function afiliaciones(int $paciente): array
    {
        $this->validarAcceso($paciente);
        return $this->db->lista("SELECT pc.*,o.nombre,po.nombre_plan,
            (pc.activa=1 AND o.activo=1 AND (pc.id_plan IS NULL OR po.activo=1)) habilitada
            FROM paciente_cobertura pc JOIN obras_sociales o ON o.id=pc.id_obra_social
            LEFT JOIN planes_obras po ON po.id=pc.id_plan
            WHERE pc.id_paciente=? AND o.tipo<>'particular' ORDER BY pc.activa DESC,pc.id DESC",[$paciente]);
    }

    public function afiliar(int $paciente, Entrada $e): void
    {
        Sesion::exigir(Sesion::RECEPCION);
        $obra = $e->id('obra');
        $plan = $e->id('plan',false);
        $desde = $e->fecha('desde',false);
        $hasta = $e->fecha('hasta',false);
        if ($desde && $hasta && $hasta<$desde) throw new DomainException('El vencimiento es anterior al inicio.');
        if (!$this->db->fila("SELECT id FROM obras_sociales WHERE id=? AND activo=1 AND tipo<>'particular' FOR UPDATE",[$obra])) {
            throw new DomainException('Elegí una entidad activa.');
        }
        $id = $this->db->insertar('INSERT INTO paciente_cobertura(id_paciente,id_obra_social,id_plan,numero_afiliado,desde,hasta)
            VALUES(?,?,?,?,?,?)',[$paciente,$obra,$plan,$e->texto('afiliado',50,true),$desde,$hasta]);
        $this->db->auditar('Alta de afiliación','afiliacion',$id);
    }

    public function cambiar(Entrada $e, bool $renovar): string
    {
        Sesion::exigir(Sesion::RECEPCION);
        $paciente = $e->id('paciente');
        if (!$this->db->fila('SELECT id FROM pacientes WHERE id=? AND eliminado_en IS NULL FOR UPDATE',[$paciente])) {
            throw new DomainException('Paciente no disponible.');
        }
        $anterior = $e->id('anterior',!$renovar);
        if ($anterior) {
            $baja = $this->db->consulta('UPDATE paciente_cobertura SET activa=0 WHERE id=? AND id_paciente=? AND activa=1',[$anterior,$paciente]);
            if (!$baja->rowCount()) throw new DomainException('La afiliación ya cambió. Revisá la ficha.');
            $this->db->auditar('Baja de afiliación','afiliacion',$anterior);
        }
        if ($renovar) $this->afiliar($paciente,$e);
        return 'Afiliaciones actualizadas. Los turnos ya registrados conservan su cobertura original.';
    }
}
