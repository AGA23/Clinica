<?php
declare(strict_types=1);
namespace Clinica;

use DomainException;

final class Aplicacion
{
    public function __construct(private Db $db) {}

    public function menu(string $rol): array
    {
        $menu = ['inicio'=>['Inicio','layout-dashboard'], 'calendario'=>['Agenda','calendar-days']];
        if (in_array($rol,Sesion::RECEPCION,true)) {
            $menu += ['pacientes'=>['Pacientes','users-round'],'obras-sociales'=>['Obras sociales','shield-check']];
        }
        if ($rol==='Paciente') {
            $menu += ['historial'=>['Mis turnos','clock-3'],'mi-historia-clinica'=>['Mi historia clínica','heart-pulse'],
                'coberturas'=>['Mis coberturas','shield-check']];
        }
        if ($rol==='Doctor') $menu['historia-clinica'] = ['Mis atenciones','notebook-tabs'];
        if ($rol==='Administrador' || $rol==='Paciente') $menu['solicitudes'] = ['Copias de historia','files'];
        if ($rol==='Administrador') {
            $menu += ['reportes'=>['Reportes','chart-column'],'doctores'=>['Profesionales','stethoscope'],
                'consultorios'=>['Consultorios','hospital'],'secretarios'=>['Recepción','contact'],
                'tratamientos'=>['Tratamientos','briefcase-medical'],'medicamentos'=>['Medicamentos','pill'],
                'admins'=>['Administradores','user-cog'],'auditoria'=>['Auditoría','history'],
                'clinica'=>['Configuración','settings-2'],'plantillas-correo'=>['Plantillas de correo','mail'],
                'plantillas-documentos'=>['Plantillas médicas','file-text'],'exportar-reportes'=>['Exportaciones','download']];
        }
        if ($rol==='Doctor') $menu['medicamentos'] = ['Medicamentos','pill'];
        $menu['cobertura-medicacion'] = ['Cobertura de medicación','shield-plus'];
        return $menu;
    }

    public function ejecutar(): void
    {
        $db = $this->db;
        $post = $_SERVER['REQUEST_METHOD']==='POST';
        $url = ($_GET['url'] ?? '') ?: 'inicio';
        if (!is_string($url)) Sesion::denegar(404);
        if (empty($_SESSION['Ingresar'])) {
            $error = null;
            $claveActualizada = $_SESSION['clave_actualizada'] ?? false;
            unset($_SESSION['clave_actualizada']);
            if ($post && isset($_POST['usuario-Ing'])) {
                if (is_string($_POST['usuario-Ing']) && is_string($_POST['clave-Ing']??null)
                    && Sesion::entrar($db,$_POST['usuario-Ing'],$_POST['clave-Ing'])) self::ir('inicio');
                $error = 'No pudimos iniciar sesión. Revisá tus datos o intentá de nuevo más tarde.';
            }
            self::politica(false);
            require VIEWS_PATH.'login.php';
            return;
        }
        Sesion::exigir(Sesion::ROLES);
        $rol = $_SESSION['rol'];
        $administrador = $rol==='Administrador';
        $recepcion = in_array($rol,Sesion::RECEPCION,true);
        $menu = $this->menu($rol);
        $url = ['citas'=>'calendario','paciente'=>'pacientes','mis-pacientes'=>'historia-clinica'][$url] ?? $url;
        if ($url==='salir' && $post) {
            Sesion::limpiar();
            self::ir('inicio');
        }
        if ($url==='opciones' && $post) {
            Sesion::exigir([...Sesion::RECEPCION,'Paciente']);
            $this->opciones(new Entrada($_POST));
        }
        if ($url!=='perfil' && !isset($menu[$url])) Sesion::denegar();
        $legacy = in_array($url,['reportes','doctores','consultorios','secretarios','tratamientos',
            'admins','clinica','plantillas-correo','plantillas-documentos','exportar-reportes'],true);
        self::politica($legacy);
        if ($url==='exportar-reportes' && ($_GET['action']??'')==='exportar_excel') {
            (new \ReportesC())->manejarExportarExcelGET();
            return;
        }
        $agenda = new Agenda($db);
        $pacientes = new Pacientes($db);
        $obras = new Coberturas($db);
        $historia = new Historia($db);
        $medicamentos = new Medicamentos($db);
        $gestiones = new CoberturaMedicacion($db);
        $get = new Entrada($_GET);
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);
        $error = null;
        if ($legacy && $post && in_array($url,['admins','secretarios','doctores'],true)) {
            $alta = isset($_POST['crear_admin']) || isset($_POST['crear_doctor']) || isset($_POST['crearSecretario']);
            $campo = $alta ? 'clave' : ($url==='secretarios' ? 'claveE' : 'clave_editar');
            try {
                (new Entrada($_POST))->claveNueva($campo,!$alta);
            } catch (DomainException $ex) {
                $_SESSION['aviso'] = $ex->getMessage();
                self::ir($url);
            }
        }
        if (!$legacy && $post) {
            try {
                $e = new Entrada($_POST);
                [$mensaje,$destino] = $db->transaccion(fn()=> $this->procesar($url,$e));
                if ($url==='perfil' && $e->texto('accion',40)==='clave') {
                    Sesion::limpiar();
                    $_SESSION['clave_actualizada'] = true;
                } else {
                    $_SESSION['aviso'] = $mensaje;
                }
                self::ir($destino);
            } catch (DomainException $ex) {
                $error = $ex->getMessage();
            } catch (\PDOException $ex) {
                $error = match ((int)($ex->errorInfo[1]??0)) {
                    1062 => 'Ya existe un registro igual o se ocupó el horario. Revisá los datos.',
                    1205,1213 => 'Hubo otro cambio al mismo tiempo. Actualizá la página y volvé a intentar.',
                    1644 => 'Revisá la vigencia de la cobertura, el plan elegido y el estado del turno.',
                    default => throw $ex
                };
            }
        }
        $institucion = $db->fila('SELECT intro,correo FROM inicio WHERE id=1');
        $clinica = $institucion['intro'] ?? 'Clínica';
        $correoClinica = filter_var($institucion['correo'] ?? '',FILTER_VALIDATE_EMAIL) ?: null;
        try {
            require VIEWS_PATH.'ui/layout.php';
        } catch (DomainException) {
            ob_clean();
            Sesion::denegar(404);
        }
    }

    private function procesar(string $url, Entrada $e): array
    {
        $accion = $e->texto('accion',40,true);
        $agenda = new Agenda($this->db);
        $pacientes = new Pacientes($this->db);
        $obras = new Coberturas($this->db);
        $historia = new Historia($this->db);
        if (in_array($accion,['proponer','revisar','suspender','reactivar'],true)) {
            if ($url!=='medicamentos') Sesion::denegar();
            $catalogo = new Medicamentos($this->db);
            $mensaje = match ($accion) {
                'proponer','reactivar' => $catalogo->proponer($e,$accion==='reactivar'),
                'revisar' => $catalogo->revisar($e),
                'suspender' => $catalogo->suspender($e)
            };
            return [$mensaje,'medicamentos'];
        }
        if (in_array($accion,['solicitarMedicacion','resolverMedicacion'],true)) {
            if ($url!=='cobertura-medicacion') Sesion::denegar();
            $gestiones = new CoberturaMedicacion($this->db);
            return [$accion==='solicitarMedicacion' ? $gestiones->solicitar($e) : $gestiones->resolver($e),$url];
        }
        switch ($accion) {
            case 'obra': case 'plan': case 'estadoObra': case 'estadoPlan':
                return [$obras->gestionar($accion,$e),'obras-sociales'];
            case 'paciente':
                $id = $pacientes->guardar($e);
                return ['Ficha guardada.','pacientes?id='.$id];
            case 'portal':
                $pacientes->portal($e);
                return ['Acceso habilitado.','pacientes?id='.$e->id()];
            case 'afiliar': case 'baja':
                return [$obras->cambiar($e,$accion==='afiliar'),'pacientes?id='.$e->id('paciente')];
            case 'cambiarCobertura':
                $fecha = $agenda->cambiarCobertura($e);
                return ['Cobertura actualizada. Revisá si requiere autorización.','calendario?fecha='.$fecha];
            case 'verificar':
                return [$agenda->verificar($e),'calendario?fecha='.$e->fecha('fecha')];
            case 'reservar':
                $fecha = $agenda->reservar($e);
                return ['Turno guardado.','calendario?fecha='.$fecha];
            case 'recibir': case 'iniciar': case 'cancelar': case 'ausente': case 'finalizar':
                $fecha = $e->fecha('fecha',false) ?? date('Y-m-d');
                return [$agenda->cambiar($e,$accion),'calendario?fecha='.$fecha];
            case 'antecedente':
                return [$historia->informar($e),'mi-historia-clinica'];
            case 'anexo':
                return [$historia->anexo($e),'historia-clinica'];
            case 'solicitar': case 'entregar':
                return [$historia->copia($e,$accion==='entregar'),'solicitudes'];
            case 'avisos':
                Sesion::exigir(['Paciente']);
                $activar = (int)$e->opcion('recordatorios',['1','0']);
                $this->db->consulta('UPDATE pacientes SET recordatorios=? WHERE id=?',[$activar,$_SESSION['perfil']]);
                $this->db->auditar($activar?'Aceptar correos':'Revocar correos','paciente',$_SESSION['perfil']);
                return ['Preferencias de correo guardadas.','perfil'];
            case 'clave':
                if ($url!=='perfil') Sesion::denegar();
                $actual = $_POST['actual']??null;
                $nueva = $e->claveNueva('nueva');
                $datos = $this->db->fila('SELECT clave FROM usuarios WHERE id=? FOR UPDATE',[$_SESSION['id']]);
                if (!is_string($actual) || !password_verify($actual,$datos['clave']) || $actual===$nueva) {
                    throw new DomainException('Verificá tu clave actual y usá una nueva de 12 a 72 bytes.');
                }
                $this->db->consulta('UPDATE usuarios SET clave=? WHERE id=?',[password_hash($nueva,PASSWORD_DEFAULT),$_SESSION['id']]);
                $this->db->auditar('Cambio de clave','usuario',$_SESSION['id']);
                return ['Contraseña actualizada.','inicio'];
            default: throw new DomainException('Operación no reconocida.');
        }
    }

    private function opciones(Entrada $e): never
    {
        header('Content-Type: application/json');
        try {
            $agenda = new Agenda($this->db);
            $accion = $e->opcion('accion',['horarios','afiliaciones','buscar']);
            if ($accion==='horarios') {
                $id = $e->id('id',false);
                $paciente = $id ? $agenda->turno($id)['id_paciente'] : $e->id('paciente',false);
                $doctor = $e->id('doctor');
                $sede = $e->id('sede');
                $practica = $e->id('practica',false);
                $duracion = $practica ? (int)$agenda->practica($practica,$doctor,$sede)['minutos'] : $e->id('duracion');
                $datos = $agenda->horarios($doctor,$sede,$e->fecha('fecha'),$duracion,$id,$paciente);
            } elseif ($accion==='buscar') {
                Sesion::exigir(Sesion::RECEPCION);
                $datos = (new Pacientes($this->db))->buscar($e->texto('buscar',100,true),1);
                $datos = array_map(fn($p)=>['id'=>$p['id'],'nombre'=>$p['apellido'].', '.$p['nombre'].' · '.$p['numero_documento']],$datos);
            } else {
                $id = $_SESSION['rol']==='Paciente' ? $_SESSION['perfil'] : $e->id('paciente');
                $fecha = $e->fecha('fecha');
                $datos = (new Coberturas($this->db))->disponibles($id,$fecha);
                $this->db->auditar('Coberturas disponibles','paciente',$id);
            }
            echo json_encode($datos,JSON_THROW_ON_ERROR);
        } catch (DomainException) {
            http_response_code(422);
            echo '[]';
        }
        exit;
    }

    private static function politica(bool $legacy): void
    {
        $scripts = $legacy ? " 'unsafe-inline'" : '';
        header("Content-Security-Policy: default-src 'self'; script-src 'self'$scripts; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
    }

    private static function ir(string $ruta): never
    {
        header('Location: '.BASE_URL.$ruta,true,303);
        exit;
    }
}
