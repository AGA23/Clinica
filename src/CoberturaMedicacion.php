<?php
declare(strict_types=1);
namespace Clinica;

use DomainException;

final class CoberturaMedicacion
{
    public function __construct(private Db $db) {}

    private const ORIGEN = " FROM atencion_medicamento m
        JOIN atenciones_medicas a ON a.id=m.id_atencion JOIN citas c ON c.id=a.id_cita
        JOIN medicamento_presentaciones mp ON mp.id=m.id_presentacion JOIN farmacos f ON f.id=mp.id_farmaco
        JOIN pacientes p ON p.id=c.id_paciente";
    private const DISPONIBLE = "mp.activo=1 AND f.activo=1 AND mp.estado='aprobado' AND f.estado='aprobado'";
    private const CERRADA = "c.estado='Completada' AND c.eliminado_en IS NULL AND p.eliminado_en IS NULL";
    private const VIGENTE = " EXISTS (SELECT 1".Coberturas::HABILITADAS."
        AND pc.id=s.id_afiliacion AND pc.id_paciente=c.id_paciente
        AND os.ciclo=s.ciclo_entidad AND COALESCE(po.ciclo,0)=s.ciclo_plan AND mp.version=s.version_presentacion
        AND (pc.desde IS NULL OR pc.desde<=CURDATE()) AND (pc.hasta IS NULL OR pc.hasta>=CURDATE()))";

    public function opciones(int $atencion): array
    {
        Sesion::exigir(['Doctor']);
        $lineas = $this->db->lista("SELECT m.id,c.id_paciente,f.nombre_generico,mp.presentacion,p.nombre,p.apellido".
            self::ORIGEN." WHERE ".self::CERRADA." AND ".self::DISPONIBLE."
            AND a.id=? AND c.id_doctor=? AND p.estado_historial='Activo'
            AND NOT EXISTS(SELECT 1 FROM cobertura_medicacion s WHERE s.pendiente=m.id)",[$atencion,$_SESSION['perfil']]);
        if (!$lineas) return [[],[]];
        $this->db->auditar('Consulta de planes para medicación','atencion',$atencion);
        $planes = $this->db->lista('SELECT pc.id,os.nombre,po.nombre_plan'.Coberturas::HABILITADAS.
            ' AND pc.id_paciente=? AND (pc.desde IS NULL OR pc.desde<=CURDATE())
            AND (pc.hasta IS NULL OR pc.hasta>=CURDATE()) ORDER BY os.nombre,po.nombre_plan',[$lineas[0]['id_paciente']]);
        return [$lineas,$planes];
    }

    public function solicitar(Entrada $e): string
    {
        Sesion::exigir(['Doctor']);
        if ($e->texto('confirmado',1)!=='1') throw new DomainException('Confirmá la gestión con el paciente antes de continuar.');
        $id = $e->id('medicacion');
        $linea = $this->db->fila("SELECT c.id_paciente,mp.version".self::ORIGEN." WHERE ".self::CERRADA." AND ".self::DISPONIBLE."
            AND p.estado_historial='Activo' AND c.id_doctor=? AND m.id=? AND a.id=? FOR UPDATE",
            [$_SESSION['perfil'],$id,$e->id('atencion')]);
        if (!$linea) throw new DomainException('La medicación ya no está disponible para esta gestión.');
        $plan = $this->db->fila('SELECT pc.id,os.nombre,po.nombre_plan,os.ciclo,COALESCE(po.ciclo,0) ciclo_plan'.Coberturas::HABILITADAS.
            ' AND pc.id_paciente=? AND pc.id=? AND (pc.desde IS NULL OR pc.desde<=CURDATE())
            AND (pc.hasta IS NULL OR pc.hasta>=CURDATE()) FOR UPDATE',[$linea['id_paciente'],$e->id('afiliacion')]);
        if (!$plan) throw new DomainException('Elegí una afiliación vigente de este paciente.');
        if ($this->db->fila("SELECT id FROM cobertura_medicacion WHERE id_medicacion=? AND
            (estado='Pendiente' OR (id_afiliacion=? AND estado IN ('Autorizada','No requiere') AND (hasta IS NULL OR hasta>=CURDATE())
            AND ciclo_entidad=? AND ciclo_plan=? AND version_presentacion=?))
            LIMIT 1 FOR UPDATE",[$id,$plan['id'],$plan['ciclo'],$plan['ciclo_plan'],$linea['version']])) {
            throw new DomainException('Ya hay una gestión pendiente o una respuesta vigente para esta medicación.');
        }
        $solicitud = $this->db->insertar('INSERT INTO cobertura_medicacion(id_medicacion,id_afiliacion,entidad,plan,solicitante,
            ciclo_entidad,ciclo_plan,version_presentacion) VALUES(?,?,?,?,?,?,?,?)',
            [$id,$plan['id'],$plan['nombre'],$plan['nombre_plan'],$_SESSION['id'],$plan['ciclo'],$plan['ciclo_plan'],$linea['version']]);
        $this->db->auditar('Solicitar cobertura de medicación','cobertura_medicacion',$solicitud);
        return 'Solicitud interna registrada. Recepción debe consultar a la entidad.';
    }

    private function alcance(): array
    {
        return match ($_SESSION['rol']) {
            'Administrador'=>['1=1',[]],
            'Secretario'=>['c.id_consultorio=?',[$_SESSION['id_consultorio']]],
            'Doctor'=>['c.id_doctor=?',[$_SESSION['perfil']]],
            'Paciente'=>['c.id_paciente=?',[$_SESSION['perfil']]],
            default=>Sesion::denegar()
        };
    }

    public function listar(): array
    {
        Sesion::exigir(Sesion::ROLES);
        [$filtro,$args] = $this->alcance();
        $afiliado = in_array($_SESSION['rol'],Sesion::RECEPCION,true) ? ',af.numero_afiliado' : '';
        $this->db->auditar('Consulta de gestiones','cobertura_medicacion');
        return $this->db->lista("SELECT s.id,s.estado,s.referencia,s.solicitada,s.resuelta,s.hasta,s.motivo,s.entidad,s.plan,
            p.nombre,p.apellido,mp.presentacion,f.nombre_generico,(".self::DISPONIBLE.") disponible,
            (".self::VIGENTE." AND p.estado_historial='Activo') vigente $afiliado".self::ORIGEN."
            JOIN cobertura_medicacion s ON s.id_medicacion=m.id
            JOIN paciente_cobertura af ON af.id=s.id_afiliacion AND af.id_paciente=c.id_paciente
            WHERE ".self::CERRADA." AND $filtro ORDER BY s.estado='Pendiente' DESC,s.id DESC",$args);
    }

    public function resolver(Entrada $e): string
    {
        Sesion::exigir(Sesion::RECEPCION);
        [$filtro,$args] = $this->alcance();
        $s = $this->db->fila('SELECT s.id,('.self::DISPONIBLE.') disponible,('.self::VIGENTE."
            AND p.estado_historial='Activo') vigente".self::ORIGEN."
            JOIN cobertura_medicacion s ON s.id_medicacion=m.id WHERE ".self::CERRADA."
            AND $filtro AND s.id=? AND s.estado='Pendiente' FOR UPDATE",[...$args,$e->id()]);
        if (!$s) throw new DomainException('Gestión no disponible o ya resuelta.');
        $estado = $e->opcion('resultado',['Autorizada','Rechazada','No requiere','Cancelada']);
        $positiva = in_array($estado,['Autorizada','No requiere'],true);
        if ($positiva && (!$s['vigente'] || !$s['disponible'])) {
            throw new DomainException('Revisá la vigencia de la afiliación y de la presentación. Podés cancelar esta gestión.');
        }
        $codigo = $e->texto('referencia',80,$positiva);
        $motivo = $e->texto('motivo',500,!$positiva);
        $hasta = $e->fecha('hasta',false);
        if ($hasta && ($estado!=='Autorizada' || $hasta<date('Y-m-d'))) {
            throw new DomainException('Solo las autorizaciones admiten vencimiento desde hoy.');
        }
        $this->db->consulta('UPDATE cobertura_medicacion SET estado=?,referencia=?,motivo=?,hasta=?,responsable=?,resuelta=NOW() WHERE id=?',
            [$estado,$codigo,$motivo,$hasta,$_SESSION['id'],$s['id']]);
        $this->db->auditar('Cobertura de medicación · '.$estado,'cobertura_medicacion',$s['id']);
        return 'Respuesta registrada. El estado ya está disponible en el portal del paciente.';
    }
}
