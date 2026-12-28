<?php
declare(strict_types=1);
namespace Clinica;

use DomainException;

final class Historia
{
    public function __construct(private Db $db) {}

    public function tratamientos(int $sede): array
    {
        Sesion::exigir(['Doctor']);
        // Las asignaciones priorizan prácticas en la lista. No reemplazan la matrícula.
        return $this->db->lista("SELECT t.id,t.nombre,dt.id_doctor IS NOT NULL profesional,
            ct.id_consultorio IS NOT NULL sede FROM tratamientos t
            LEFT JOIN doctor_tratamiento dt ON dt.id_tratamiento=t.id AND dt.id_doctor=?
            LEFT JOIN consultorio_tratamiento ct ON ct.id_tratamiento=t.id AND ct.id_consultorio=?
            WHERE t.activo=1 ORDER BY profesional DESC,sede DESC,t.nombre",[$_SESSION['perfil'],$sede]);
    }

    private const CATALOGO = " FROM medicamento_presentaciones mp JOIN farmacos f ON f.id=mp.id_farmaco
        WHERE mp.activo=1 AND f.activo=1 AND mp.estado='aprobado' AND f.estado='aprobado'";

    public function presentaciones(): array
    {
        Sesion::exigir(['Doctor']);
        return $this->db->lista("SELECT mp.id,f.nombre_generico,mp.presentacion".self::CATALOGO.
            " ORDER BY f.nombre_generico,mp.presentacion");
    }

    public function condiciones(int $paciente): array
    {
        Sesion::exigir(['Doctor','Paciente']);
        if ($_SESSION['rol']==='Paciente') {
            if ($paciente!==$_SESSION['perfil']) Sesion::denegar();
        } elseif (!$this->db->fila("SELECT id FROM citas WHERE id_paciente=? AND id_doctor=?
            AND estado='En Curso' AND eliminado_en IS NULL",[$paciente,$_SESSION['perfil']])) {
            Sesion::denegar();
        }
        $this->db->auditar('Antecedentes','paciente',$paciente);
        return $this->db->lista("SELECT pc.id_condicion,cc.tipo,cc.nombre,pc.fecha_verificacion,
            CONCAT(d.nombre,' ',d.apellido) profesional FROM paciente_condicion pc
            LEFT JOIN doctores d ON d.id=pc.verificado_por
            JOIN condiciones_clinicas cc ON cc.id=pc.id_condicion WHERE pc.id_paciente=? ORDER BY cc.tipo,cc.nombre",[$paciente]);
    }

    public function informar(Entrada $e): string
    {
        Sesion::exigir(['Paciente']);
        $tipo = $e->opcion('tipo',['alergia','enfermedad','antecedente','habito']);
        $nombre = $e->texto('nombre',255,true);
        $paciente = $_SESSION['perfil'];
        $this->db->consulta('SELECT id FROM pacientes WHERE id=? FOR UPDATE',[$paciente]);
        $id = $this->db->fila('SELECT id FROM condiciones_clinicas WHERE nombre=? AND tipo=?',[$nombre,$tipo])['id']
            ?? $this->db->insertar('INSERT INTO condiciones_clinicas(nombre,tipo) VALUES(?,?)',[$nombre,$tipo]);
        $this->db->consulta('INSERT INTO paciente_condicion(id_paciente,id_condicion) VALUES(?,?)',[$paciente,$id]);
        $this->db->auditar('Antecedente informado','paciente',$paciente);
        return 'Antecedente informado. El profesional deberá revisarlo durante la consulta.';
    }

    public function registrar(int $id, Entrada $e): void
    {
        Sesion::exigir(['Doctor']);
        $peso = $e->texto('peso',6);
        $talla = $e->id('talla',false);
        $presion = $e->texto('presion',15);
        if (($peso && !preg_match('/^\d{1,3}(\.\d{1,2})?$/D',$peso)) || ($talla && $talla>300)
            || ($presion && !preg_match('~^\d{1,3}/\d{1,3}$~D',$presion))) throw new DomainException('Revisá los signos vitales.');
        $medicamento = $e->texto('medicamento',255);
        $indicaciones = $e->texto('indicaciones',2000);
        $presentacion = $e->id('presentacion',false);
        if ($presentacion !== null) {
            if ($medicamento !== null) {
                throw new DomainException('Elegí una presentación del catálogo o completá el nombre manual.');
            }
            if (!$this->db->fila('SELECT mp.id'.self::CATALOGO.' AND mp.id=? FOR UPDATE',[$presentacion])) {
                throw new DomainException('La presentación ya no está disponible. Revisá el catálogo.');
            }
        } elseif ($indicaciones !== null && $medicamento === null) {
            throw new DomainException('Completá el medicamento al que corresponden las observaciones.');
        }
        $atencion = $this->db->insertar("INSERT INTO atenciones_medicas(id_cita,observaciones,peso,talla,presion_arterial)
          VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id),observaciones=CONCAT_WS(CHAR(10),NULLIF(observaciones,''),VALUES(observaciones)),
          peso=COALESCE(VALUES(peso),peso),talla=COALESCE(VALUES(talla),talla),presion_arterial=COALESCE(VALUES(presion_arterial),presion_arterial)",
          [$id,$e->texto('evolucion',12000,true),$peso,$talla,$presion]);
        if ($tratamiento = $e->id('tratamiento',false)) {
            if (!$this->db->consulta('INSERT INTO atencion_tratamiento(id_atencion,id_tratamiento)
                SELECT ?,id FROM tratamientos WHERE id=? AND activo=1',[$atencion,$tratamiento])->rowCount()) {
                throw new DomainException('Tratamiento no disponible.');
            }
        }
        if ($medicamento !== null || $presentacion !== null) {
            $this->db->consulta('INSERT INTO atencion_medicamento(id_atencion,id_presentacion,nombre_manual,instrucciones)
                VALUES(?,?,?,?)',[$atencion,$presentacion,$medicamento,$indicaciones]);
        }
        // La verificación corresponde al paciente de esta cita y al profesional que la cierra.
        foreach ($e->ids('verificados') as $condicion) {
            $cambio = $this->db->consulta("UPDATE paciente_condicion pc JOIN citas c ON c.id_paciente=pc.id_paciente
                SET pc.fecha_verificacion=NOW(),pc.verificado_por=c.id_doctor
                WHERE c.id=? AND c.id_doctor=? AND c.estado='En Curso' AND c.eliminado_en IS NULL
                AND pc.id_condicion=? AND pc.fecha_verificacion IS NULL",[$id,$_SESSION['perfil'],$condicion]);
            if (!$cambio->rowCount()) throw new DomainException('El antecedente cambió. Revisá la selección.');
            $this->db->auditar('Verificación de antecedente','atencion',$atencion);
        }
        $this->db->auditar('Cierre de atención','atencion',$atencion);
    }

    public function consultar(): array
    {
        Sesion::exigir(['Doctor','Paciente']);
        $paciente = $_SESSION['rol']==='Paciente';
        $condicion = $paciente?'c.id_paciente=?':'c.id_doctor=?';
        $this->db->auditar('Lectura de historia','perfil',$_SESSION['perfil']);
        $filas = $this->db->lista("SELECT am.*,c.inicio,EXISTS(SELECT 1 FROM atencion_medicamento m WHERE m.id_atencion=am.id AND m.id_presentacion IS NOT NULL) con_catalogo,
            (SELECT GROUP_CONCAT(CONCAT_WS(' · ',COALESCE(m.nombre_manual,f.nombre_generico),mp.presentacion,
                  m.dosis,m.frecuencia,m.instrucciones) ORDER BY m.id SEPARATOR '\n')
              FROM atencion_medicamento m LEFT JOIN medicamento_presentaciones mp ON m.id_presentacion=mp.id
              LEFT JOIN farmacos f ON mp.id_farmaco=f.id WHERE m.id_atencion=am.id) medicamentos,
            (SELECT uuid FROM atencion_receta WHERE id_atencion=am.id LIMIT 1) receta,
            (SELECT uuid FROM atencion_certificado WHERE id_atencion=am.id LIMIT 1) certificado,
            (SELECT uuid FROM atencion_orden WHERE id_atencion=am.id LIMIT 1) orden,CONCAT_WS(' ',p.nombre,p.apellido) paciente, p.id id_paciente,
            CONCAT_WS(' ',d.nombre,d.apellido) profesional,d.matricula_nacional,d.matricula_provincial,
            (SELECT GROUP_CONCAT(p.nombre SEPARATOR ', ') FROM atencion_tratamiento a
             JOIN practica_cerrada p ON p.id_registro=a.id WHERE a.id_atencion=am.id) tratamientos
            FROM citas c JOIN atenciones_medicas am ON am.id_cita=c.id JOIN pacientes p ON p.id=c.id_paciente
            JOIN doctores d ON d.id=c.id_doctor WHERE c.estado='Completada' AND $condicion ORDER BY c.inicio DESC",[$_SESSION['perfil']]);
        $anexos = $this->db->lista("SELECT a.id_atencion,a.nota_adicional,a.fecha_registro FROM atenciones_anexos a
            JOIN atenciones_medicas am ON a.id_atencion=am.id JOIN citas c ON c.id=am.id_cita
            WHERE c.estado='Completada' AND $condicion ORDER BY a.id",[$_SESSION['perfil']]);
        $porId = [];
        foreach ($anexos as $nota) $porId[$nota['id_atencion']][] = $nota;
        foreach ($filas as &$fila) $fila['anexos'] = $porId[$fila['id']] ?? [];
        return $filas;
    }

    public function anexo(Entrada $e): string
    {
        Sesion::exigir(['Doctor']);
        $id = $e->id();
        $autor = $_SESSION['perfil'];
        $stmt = $this->db->consulta("INSERT INTO atenciones_anexos(id_atencion,id_doctor,nota_adicional)
            SELECT a.id,c.id_doctor,? FROM atenciones_medicas a JOIN citas c ON c.id=a.id_cita
            WHERE a.id=? AND c.id_doctor=? AND c.estado='Completada'",[$e->texto('nota',10000,true),$id,$autor]);
        if (!$stmt->rowCount()) throw new DomainException('Atención no disponible.');
        $this->db->auditar('Anexo','atencion',$id);
        return 'Anexo registrado. Se conservó la evolución original.';
    }

    public function solicitudes(): array
    {
        Sesion::exigir(['Administrador','Paciente']);
        $propias = $_SESSION['rol']==='Paciente';
        return $this->db->lista("SELECT s.*,p.nombre,p.apellido,DATE_ADD(s.solicitada,INTERVAL 48 HOUR) vence
            FROM solicitudes_historia s JOIN pacientes p ON p.id=s.id_paciente ".
            ($propias?'WHERE s.id_paciente=? ':'').'ORDER BY s.entregada IS NULL DESC,s.solicitada',
            $propias ? [$_SESSION['perfil']] : []);
    }

    public function copia(Entrada $e, bool $entrega): string
    {
        if ($entrega) {
            Sesion::exigir(['Administrador']);
            $id = $e->id();
            $stmt = $this->db->consulta('UPDATE solicitudes_historia SET entregada=NOW(),responsable=?,comprobante=?
                WHERE id=? AND entregada IS NULL',[$_SESSION['id'],$e->texto('comprobante',80,true),$id]);
            if (!$stmt->rowCount()) throw new DomainException('La solicitud ya no está pendiente.');
        } else {
            Sesion::exigir(['Paciente']);
            $id = $this->db->insertar('INSERT INTO solicitudes_historia(id_paciente) VALUES(?)',[$_SESSION['perfil']]);
        }
        $this->db->auditar($entrega?'Entrega registrada':'Solicitud de copia','solicitud',$id);
        return $entrega?'Se registró la entrega.':'Solicitud recibida. En una emergencia, contactá de inmediato a la clínica.';
    }
}
