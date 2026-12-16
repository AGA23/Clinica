<?php
declare(strict_types=1);
namespace Clinica;

use DomainException;

final class Pacientes
{
    public function __construct(private Db $db) {}

    public function preferencias(): array
    {
        Sesion::exigir(['Paciente']);
        return $this->db->fila('SELECT p.recordatorios,u.email FROM pacientes p JOIN usuarios u ON u.id=p.id_usuario
            WHERE p.id=? AND p.eliminado_en IS NULL',[$_SESSION['perfil']]) ?? [];
    }

    public function buscar(string $buscar, int $pagina): array
    {
        Sesion::exigir(Sesion::RECEPCION);
        $filtro = '%'.strtr($buscar,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $offset = ($pagina-1)*20;
        $this->db->auditar('Directorio','paciente');
        return $this->db->lista("SELECT p.id,p.nombre,p.apellido,p.tipo_documento,p.numero_documento,p.telefono,
            (SELECT GROUP_CONCAT(DISTINCT COALESCE(NULLIF(o.sigla,''),o.nombre) ORDER BY o.nombre SEPARATOR ' · ')
             FROM paciente_cobertura pc JOIN obras_sociales o ON o.id=pc.id_obra_social AND o.activo=1
             LEFT JOIN planes_obras po ON po.id=pc.id_plan
             WHERE pc.id_paciente=p.id AND pc.activa=1 AND (pc.id_plan IS NULL OR po.activo=1)
               AND (pc.desde IS NULL OR pc.desde<=CURDATE()) AND (pc.hasta IS NULL OR pc.hasta>=CURDATE())) cobertura
            FROM pacientes p WHERE p.eliminado_en IS NULL AND
            (CONCAT_WS(' ',p.nombre,p.apellido) LIKE ? ESCAPE '!' OR p.numero_documento LIKE ? ESCAPE '!'
              OR CONCAT_WS(' ',p.apellido,p.nombre) LIKE ? ESCAPE '!')
            ORDER BY p.apellido,p.nombre,p.id LIMIT 21 OFFSET $offset",[$filtro,$filtro,$filtro]);
    }

    public function opcionReserva(int $id): ?array
    {
        Sesion::exigir(Sesion::RECEPCION);
        $this->db->auditar('Directorio','paciente',$id);
        return $this->db->fila("SELECT id,nombre,apellido,numero_documento FROM pacientes
            WHERE id=? AND eliminado_en IS NULL AND estado_historial='Activo'",[$id]);
    }

    public function ficha(int $id): array
    {
        if ($_SESSION['rol']==='Paciente') {
            if ($_SESSION['perfil']!==$id) Sesion::denegar();
        } else {
            Sesion::exigir(Sesion::RECEPCION);
        }
        $p = $this->db->fila('SELECT p.*,u.usuario,u.email FROM pacientes p LEFT JOIN usuarios u ON u.id=p.id_usuario
            WHERE p.id=? AND p.eliminado_en IS NULL',[$id]);
        if (!$p) Sesion::denegar(404);
        $this->db->auditar('Consulta de ficha','paciente',$id);
        return $p;
    }

    public function guardar(Entrada $e): int
    {
        Sesion::exigir(Sesion::RECEPCION);
        $id = $e->id('id',false);
        $tipo = $e->opcion('tipo_documento',['DNI','Pasaporte','Cédula','Otro']);
        $numero = $e->texto('numero_documento',50,true);
        if ($tipo === 'DNI') {
            $numero = str_replace(['.',' '],'',$numero);
            if (!preg_match('/^\d{6,8}$/D',$numero)) throw new DomainException('Revisá el número de DNI.');
        }
        $nacimiento = $e->fecha('nacimiento',false);
        if ($nacimiento > date('Y-m-d')) throw new DomainException('La fecha de nacimiento es futura.');
        $datos = [$e->texto('nombre',100,true),$e->texto('apellido',100,true),$tipo,$numero,
            $nacimiento,$e->texto('telefono',20),$e->texto('direccion',255)];
        if ($id) {
            $actualizado = $this->db->consulta('UPDATE pacientes SET nombre=?,apellido=?,tipo_documento=?,numero_documento=?,
                fecha_nacimiento=?,telefono=?,direccion=?,version=version+1 WHERE id=? AND version=? AND eliminado_en IS NULL',
                [...$datos,$id,$e->id('version')]);
            if (!$actualizado->rowCount()) throw new DomainException('La ficha cambió. Recargá antes de editar.');
        } else {
            $id = $this->db->insertar('INSERT INTO pacientes(nombre,apellido,tipo_documento,numero_documento,
                fecha_nacimiento,telefono,direccion) VALUES(?,?,?,?,?,?,?)',$datos);
            if ($e->id('obra',false)) (new Coberturas($this->db))->afiliar($id,$e);
        }
        $this->db->auditar('Guardar ficha','paciente',$id);
        return $id;
    }

    public function portal(Entrada $e): void
    {
        Sesion::exigir(['Administrador']);
        $id = $e->id();
        $clave = $e->claveNueva('clave');
        $email = $e->texto('email',255,true);
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Revisá el correo electrónico.');
        $uid = $this->db->insertar("INSERT INTO usuarios(usuario,clave,email,rol) VALUES(?,?,?,'Paciente')",
            [$e->texto('usuario',100,true),password_hash($clave,PASSWORD_DEFAULT),$email]);
        if (!$this->db->consulta('UPDATE pacientes SET id_usuario=?,version=version+1 WHERE id=? AND id_usuario IS NULL AND eliminado_en IS NULL',[$uid,$id])->rowCount()) {
            throw new DomainException('No se pudo vincular el acceso.');
        }
        $this->db->auditar('Habilitar portal','paciente',$id);
    }
}
