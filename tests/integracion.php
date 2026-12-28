<?php
declare(strict_types=1);

use Clinica\{Agenda, Coberturas, Db, Entrada, Historia, Pacientes, Recordatorios, Medicamentos, CoberturaMedicacion};

if (PHP_SAPI !== 'cli' || getenv('CLINICA_PRUEBA')!=='1') exit(2);
require getcwd().'/loader.php';
$pdo = ConexionBD::getInstancia();
$db = new Db($pdo);
$ok = 0;
function comprobar(bool $resultado, string $caso): void {
    global $ok;
    if (!$resultado) throw new RuntimeException("Falló $caso");
    echo 'OK '.(++$ok)." · $caso\n";
}
function rechaza(callable $prueba, string $caso, string $codigo='45000'): void {
    try {
        $prueba();
    } catch (PDOException $ex) {
        if ($ex->getCode()!==$codigo) throw $ex;
        comprobar(true,$caso);
        return;
    } catch (DomainException $ex) {
        if ($codigo!=='dominio') throw $ex;
        comprobar(true,$caso);
        return;
    }
    throw new RuntimeException("Se aceptó $caso");
}
function datos(array $datos): Entrada {
    return new Entrada(array_map('strval',$datos));
}
function sesion(int $id,string $rol,int $perfil,int $sede=0): void {
    $_SESSION=['Ingresar'=>true,'rol'=>$rol,'id'=>$id,'perfil'=>$perfil,'id_consultorio'=>$sede];
}

$nombre='Test'.bin2hex(random_bytes(6));
$agenda=new Agenda($db);
$obras=new Coberturas($db);
$pacientes=new Pacientes($db);
$historia=new Historia($db);
$hoy=date('Y-m-d');
$dia=date('N');
$fecha=date('Y-m-d',strtotime('+7 days'));
$pdo->beginTransaction();
try {
    comprobar(datos(['cuit'=>'30-50001091-2'])->cuit()==='30500010912','CUIT normalizado');
    rechaza(fn()=>datos(['cuit'=>'30-50001091-3'])->cuit(),'dígito de control incorrecto','dominio');
    rechaza(fn()=>datos(['fecha'=>'2025-02-29'])->fecha('fecha'),'fecha imposible','dominio');
    $espacios = ' '.bin2hex(random_bytes(10)).' ';
    comprobar(datos(['clave'=>$espacios])->claveNueva('clave')===$espacios,'la contraseña conserva sus espacios');
    comprobar(datos([])->claveNueva('clave',true)==='','edición sin cambio de contraseña');
    foreach (['corta'=>str_repeat('z',11),'larga'=>str_repeat('á',37),'vacía'=>str_repeat(' ',14),'con byte nulo'=>$espacios."\0"] as $caso=>$clave) {
        rechaza(fn()=>datos(['clave'=>$clave])->claveNueva('clave'),'contraseña '.$caso,'dominio');
    }
    foreach (['Administrador','Doctor','Paciente','Secretario'] as $rol) {
        $uid[$rol]=$db->insertar('INSERT INTO usuarios(usuario,clave,rol) VALUES(?,?,?)',[$rol.$nombre,'!', $rol]);
    }
    $sede=$db->insertar('INSERT INTO consultorios(nombre) VALUES(?)',[$nombre]);
    $doctor=$db->insertar("INSERT INTO doctores(id_usuario,nombre,apellido) VALUES(?,'Profesional',?)",[$uid['Doctor'],$nombre]);
    $db->consulta('INSERT INTO doctor_consultorio(id_doctor,id_consultorio) VALUES(?,?)',[$doctor,$sede]);
    $db->consulta("INSERT INTO horarios_consultorios(id_consultorio,dia_semana,hora_apertura,hora_cierre) VALUES(?,?,'08:00','17:00')",[$sede,$dia]);
    $db->consulta("INSERT INTO horarios_doctores(id_doctor,id_consultorio,dia_semana,hora_inicio,hora_fin) VALUES(?,?,?,'08:00','13:00')",[$doctor,$sede,$dia]);
    sesion($uid['Administrador'],'Administrador',1);
    $obra=$db->insertar('INSERT INTO obras_sociales(nombre) VALUES(?)',[$nombre]);
    $otra=$db->insertar('INSERT INTO obras_sociales(nombre) VALUES(?)',[$nombre.'Otra']);
    $plan=$db->insertar("INSERT INTO planes_obras(id_obra_social,nombre_plan) VALUES(?,'Integral')",[$obra]);
    $persona=['nombre'=>'María','apellido'=>'Prueba','tipo_documento'=>'Otro','numero_documento'=>$nombre];
    $id=$pacientes->guardar(datos($persona));
    $db->consulta('UPDATE pacientes SET id_usuario=? WHERE id=?',[$uid['Paciente'],$id]);
    $otro=$pacientes->guardar(datos(['numero_documento'=>$nombre.'x']+$persona));
    $valida=['obra'=>$obra,'plan'=>$plan,'afiliado'=>'0001/02','desde'=>$hoy,'hasta'=>$fecha];
    rechaza(fn()=>$obras->afiliar($id,datos(['obra'=>$otra]+$valida)),'plan ajeno','dominio');
    $obras->afiliar($id,datos($valida));
    $afiliacion=$obras->afiliaciones($id)[0]['id'];
    $obras->afiliar($id,datos(['obra'=>$otra,'afiliado'=>'002']));
    rechaza(fn()=>$obras->afiliar($id,datos(['obra'=>$otra,'afiliado'=>'003'])),'duplicado sin plan','23000');
    $edicion=datos($persona+['id'=>$id,'version'=>1,'telefono'=>'1111']);
    $pacientes->guardar($edicion);
    comprobar(count($obras->afiliaciones($id))===2,'editar datos conserva ambas afiliaciones');
    rechaza(fn()=>$pacientes->guardar($edicion),'edición obsoleta','dominio');
    $reserva=['paciente'=>$id,'sede'=>$sede,'doctor'=>$doctor,'duracion'=>30,'fecha'=>$fecha,'hora'=>'09:00','cobertura'=>$afiliacion];
    rechaza(fn()=>$agenda->reservar(datos(['paciente'=>$otro]+$reserva)),'afiliación de tercero');
    rechaza(fn()=>$agenda->reservar(datos(['fecha'=>date('Y-m-d',strtotime('+14 days'))]+$reserva)),'vigencia vencida');
    $agenda->reservar(datos($reserva));
    $t=$agenda->dia($fecha)[0];
    comprobar($t['obra_social_snapshot']===$nombre && $t['plan_snapshot']==='Integral','cobertura y plan congelados');
    comprobar(!in_array('09:15',$agenda->horarios($doctor,$sede,$fecha,30,null),true),'exclusión de turnos superpuestos');
    // Dos profesionales distintos y dos consultorios distintos en el mismo horario.
    $uid2=$db->insertar("INSERT INTO usuarios(usuario,clave,rol) VALUES(?,'!','Doctor')",['Otro'.$nombre]);
    $sede2=$db->insertar('INSERT INTO consultorios(nombre) VALUES(?)',[$nombre.' B']);
    $prof2=$db->insertar("INSERT INTO doctores(id_usuario,nombre,apellido) VALUES(?,'Otro',?)",[$uid2,$nombre]);
    $db->consulta('INSERT INTO doctor_consultorio(id_doctor,id_consultorio) VALUES(?,?)',[$prof2,$sede2]);
    $db->consulta("INSERT INTO horarios_consultorios(id_consultorio,dia_semana,hora_apertura,hora_cierre) VALUES(?,?,'08:00','15:00')",[$sede2,$dia]);
    $db->consulta("INSERT INTO horarios_doctores(id_doctor,id_consultorio,dia_semana,hora_inicio,hora_fin) VALUES(?,?,?,'08:00','13:00')",[$prof2,$sede2,$dia]);
    $libres=$agenda->horarios($prof2,$sede2,$fecha,30,null,$id);
    comprobar(!in_array('08:45',$libres,true) && !in_array('09:15',$libres,true),'paciente ocupado con otro profesional');
    comprobar(in_array('09:30',$libres,true),'turnos consecutivos sin solaparse');
    comprobar(in_array('09:00',$agenda->horarios($prof2,$sede2,$fecha,30,null,$otro),true),'otro paciente puede elegir el horario');
    rechaza(fn()=>$agenda->reservar(datos(['doctor'=>$prof2,'sede'=>$sede2]+$reserva)),'doble reserva del mismo paciente','dominio');
    $db->consulta("UPDATE usuarios SET estado='Inactivo' WHERE id=?",[$uid2]);
    comprobar(!$agenda->horarios($prof2,$sede2,$fecha,30,null,$otro),'profesional inactivo sin horarios');
    comprobar(count($obras->disponibles($id,$fecha))===2,'vigencia inclusiva hasta el último día');
    comprobar(count($obras->disponibles($id,date('Y-m-d',strtotime($fecha.' +1 day'))))===1,'el selector excluye el plan vencido');
    $agenda->verificar(datos(['id'=>$t['id'],'version'=>1,'estado'=>'Autorizada','codigo'=>'T01','coseguro'=>'1220,50']));
    comprobar($agenda->turno($t['id'])['coseguro']==='1220.50','coseguro en pesos con precisión decimal');
    $agenda->reservar(datos(['id'=>$t['id'],'version'=>2,'hora'=>'09:30']+$reserva));
    comprobar($agenda->turno($t['id'])['autorizacion']==='Pendiente','reprogramación invalida autorización anterior');
    $agenda->verificar(datos(['id'=>$t['id'],'version'=>3,'estado'=>'Autorizada','codigo'=>'T02']));
    $cambio=['id'=>$t['id'],'version'=>4,'cobertura'=>'particular'];
    rechaza(fn()=>$agenda->cambiarCobertura(datos(['cobertura'=>$afiliacion]+$cambio)),'repetir la afiliación actual','dominio');
    $agenda->cambiarCobertura(datos($cambio));
    $particular=$agenda->turno($t['id']);
    comprobar($particular['inicio']==="$fecha 09:30:00" && $particular['obra_social_snapshot']===null
        && $particular['autorizacion']===null,'pasar a particular sin mover el turno');
    rechaza(fn()=>$agenda->cambiarCobertura(datos($cambio)),'cobertura editada desde otra sesión','dominio');
    $agenda->cambiarCobertura(datos(['version'=>5,'cobertura'=>$afiliacion]+$cambio));
    comprobar($agenda->turno($t['id'])['autorizacion']==='Pendiente','volver al plan no reactiva la autorización antigua');
    comprobar((int)$db->fila("SELECT COUNT(*) n FROM autorizaciones WHERE id_cita=? AND estado='Autorizada'",[$t['id']])['n']===2,
        'se conservan las verificaciones históricas');
    rechaza(fn()=>$obras->cambiar(datos(['paciente'=>$id,'anterior'=>$afiliacion,'desde'=>$fecha]+$valida),true),
        'no anticipar la baja de una cobertura vigente','dominio');
    $agenda->verificar(datos(['id'=>$t['id'],'version'=>6,'estado'=>'Autorizada','codigo'=>'T03']));
    $catalogoPlan = ['id'=>$obra,'plan'=>$plan];
    $obras->gestionar('estadoPlan',datos($catalogoPlan+['version'=>1]));
    comprobar(!$agenda->turno($t['id'])['vigente'],'desactivar un plan invalida la cobertura');
    comprobar(in_array($fecha,array_column($obras->pendientesRevision(),'dia'),true),'aviso de turnos afectados por la baja');
    $obras->gestionar('estadoPlan',datos($catalogoPlan+['version'=>2]));
    comprobar($agenda->turno($t['id'])['autorizacion']==='Pendiente','reactivar el plan no restablece la autorización');
    $agenda->verificar(datos(['id'=>$t['id'],'version'=>8,'estado'=>'Autorizada','codigo'=>'T04']));
    $obras->gestionar('estadoObra',datos(['id'=>$obra,'version'=>3]));
    comprobar(!$agenda->turno($t['id'])['vigente'],'se detecta la baja de la entidad');
    $obras->gestionar('estadoObra',datos(['id'=>$obra,'version'=>4]));
    comprobar($agenda->turno($t['id'])['autorizacion']==='Pendiente','reactivar la entidad exige una verificación nueva');
    $obras->gestionar('estadoObra',datos(['id'=>$obra,'version'=>5]));
    $agenda->cambiar(datos(['id'=>$t['id'],'version'=>10,'motivo'=>'Prueba']),'cancelar');
    rechaza(fn()=>$agenda->cambiarCobertura(datos(['version'=>11]+$cambio)),'cobertura de turno cancelado','dominio');
    comprobar(!$db->fila('SELECT * FROM cita_ocupacion_minuto WHERE id_cita=?',[$t['id']]),'cancelar libera la disponibilidad');
    comprobar($agenda->turno($t['id'])['obra_social_snapshot']===$nombre,'baja conserva los datos históricos');
    $turno=$db->insertar("INSERT INTO citas(id_doctor,id_consultorio,id_paciente,inicio,fin,modificado_por)
        VALUES(?,?,?,TIMESTAMP(CURDATE(),'09:00:00'),TIMESTAMP(CURDATE(),'09:30:00'),?)",[$doctor,$sede,$id,$uid['Administrador']]);
    sesion($uid['Secretario'],'Secretario',1,$sede+1);
    rechaza(fn()=>$agenda->turno($turno),'recepción de otra sede','dominio');
    sesion($uid['Secretario'],'Secretario',1,$sede);
    $rechazada=$db->insertar("INSERT INTO citas(id_doctor,id_consultorio,id_paciente,inicio,fin,modificado_por,id_cobertura_aplicada)
        VALUES(?,?,?,TIMESTAMP(CURDATE(),'11:00:00'),TIMESTAMP(CURDATE(),'11:30:00'),?,?)",
        [$doctor,$sede,$id,$uid['Secretario'],$obras->disponibles($id,$hoy)[0]['id']]);
    $agenda->verificar(datos(['id'=>$rechazada,'version'=>1,'estado'=>'Rechazada']));
    $llegada=['id'=>$rechazada,'version'=>2];
    rechaza(fn()=>$agenda->cambiar(datos($llegada),'recibir'),'llegada sin revisar el rechazo','dominio');
    $agenda->cambiar(datos($llegada+['revisar_rechazo'=>1]),'recibir');
    comprobar($agenda->turno($rechazada)['autorizacion']==='Rechazada' && $agenda->turno($rechazada)['estado']==='En Espera',
        'la llegada confirmada mantiene el rechazo visible');
    $agenda->cambiar(datos(['id'=>$turno,'version'=>1]),'recibir');
    $agenda->cambiarCobertura(datos(['id'=>$turno,'version'=>2,'cobertura'=>$obras->disponibles($id,$hoy)[0]['id']]));
    comprobar($agenda->turno($turno)['estado']==='En Espera','recepción conserva la llegada al cambiar la cobertura');
    sesion($uid['Doctor'],'Doctor',$doctor);
    $agenda->cambiar(datos(['id'=>$turno,'version'=>3]),'iniciar');
    $db->consulta("INSERT INTO atenciones_medicas(id_cita,observaciones) VALUES(?,'Observación previa')",[$turno]);
    $cierre=['id'=>$turno,'version'=>4,'evolucion'=>'Consulta ficticia','peso'=>'70.12','talla'=>171,'presion'=>'120/80','indicaciones'=>'Texto ficticio'];
    rechaza(fn()=>$agenda->cambiar(datos($cierre),'finalizar'),'indicaciones sin medicamento','dominio');
    $trat=$db->insertar('INSERT INTO tratamientos(nombre,duracion_minutos) VALUES(?,45)',[$nombre]);
    $db->consulta('INSERT INTO doctor_tratamiento(id_doctor,id_tratamiento) VALUES(?,?)',[$doctor,$trat]);
    rechaza(fn()=>$agenda->practica($trat,$doctor,$sede),'práctica sin asignación a la sede','dominio');
    $db->consulta('INSERT INTO consultorio_tratamiento(id_consultorio,id_tratamiento) VALUES(?,?)',[$sede,$trat]);
    sesion($uid['Paciente'],'Paciente',$id);
    $db->consulta("UPDATE usuarios SET estado='Activo' WHERE id=?",[$uid2]);
    $programada=['practica'=>$trat,'nombre_practica'=>$nombre,'duracion'=>45,'cobertura'=>'particular']+$reserva;
    rechaza(fn()=>$agenda->reservar(datos(['doctor'=>$prof2,'sede'=>$sede2]+$programada)),'combinación sin asignación','dominio');
    rechaza(fn()=>$agenda->reservar(datos(['duracion'=>30]+$programada)),'duración distinta del catálogo','dominio');
    rechaza(fn()=>$agenda->reservar(datos(['nombre_practica'=>'Anterior']+$programada)),'cambio de nombre durante la reserva','dominio');
    $agenda->reservar(datos($programada));
    $futura=array_column($agenda->misTurnos('proximos'),null,'id_practica')[$trat];
    comprobar($futura['practica_programada']===$nombre && strtotime($futura['fin'])-strtotime($futura['inicio'])===2700,
        'reserva por práctica durante 45 minutos en el portal');
    $mover=['id'=>$futura['id'],'version'=>1,'hora'=>'11:00'];
    rechaza(fn()=>$agenda->reservar(datos($mover+$reserva)),'reprogramar sin conservar la práctica','dominio');
    $agenda->reservar(datos($mover+$programada));
    comprobar($agenda->turno($futura['id'])['id_practica']===$trat,'reprogramación con la misma práctica');
    $db->consulta('INSERT INTO doctor_tratamiento(id_doctor,id_tratamiento) VALUES(?,?)',[$prof2,$trat]);
    $db->consulta('INSERT INTO consultorio_tratamiento(id_consultorio,id_tratamiento) VALUES(?,?)',[$sede2,$trat]);
    $db->consulta("UPDATE usuarios SET estado='Bloqueado' WHERE id=?",[$uid['Doctor']]);
    comprobar(!$agenda->turno($futura['id'])['profesional_activo'],'alerta por suspensión del profesional');
    $sustitutos=$agenda->practicas($agenda->profesionales())[$trat]['pares'];
    comprobar($sustitutos===[$prof2.'-'.$sede2],'solo se ofrece reemplazo habilitado');
    $agenda->reservar(datos(['version'=>2,'doctor'=>$prof2,'sede'=>$sede2]+$mover+$programada));
    $actual=$agenda->turno($futura['id']);
    comprobar($actual['profesional_activo'] && $actual['id_doctor']===$prof2 && $actual['id_practica']===$trat,
        'cambio de profesional sin perder el turno ni la práctica');
    $db->consulta("UPDATE usuarios SET estado='Activo' WHERE id=?",[$uid['Doctor']]);
    $historia->informar(datos(['tipo'=>'antecedente','nombre'=>$nombre]));
    $condicion=$historia->condiciones($id)[0]['id_condicion'];
    $db->consulta('INSERT INTO paciente_condicion(id_paciente,id_condicion) VALUES(?,?)',[$otro,$condicion]);
    sesion($uid['Doctor'],'Doctor',$doctor);
    $practica=array_column($historia->tratamientos($sede),null,'id')[$trat];
    comprobar($practica['profesional'] && $practica['sede'],'tratamiento asignado al profesional y sede');
    $meds = new Medicamentos($db);
    $gestiones = new CoberturaMedicacion($db);
    $propuesta = datos(['generico'=>$nombre,'descripcion'=>'Prueba ficticia','cronico'=>'0']);
    $meds->proponer($propuesta);
    $primera = $meds->propuestas()[0]['id'];
    rechaza(fn()=>$meds->revisar(datos(['id'=>$primera,'decision'=>'Aprobada'])),'autoaprobación del catálogo','dominio');
    rechaza(fn()=>$meds->proponer($propuesta),'dos propuestas pendientes iguales','dominio');
    comprobar(!$db->fila('SELECT id FROM farmacos WHERE nombre_generico=?',[$nombre]),'la propuesta pendiente queda fuera del catálogo');
    sesion($uid['Administrador'],'Administrador',1);
    $meds->proponer(datos(['generico'=>$nombre,'descripcion'=>'No publicar','cronico'=>0]));
    $rechazo = $meds->propuestas()[0]['id'];
    sesion($uid['Doctor'],'Doctor',$doctor);
    rechaza(fn()=>$meds->revisar(datos(['id'=>$rechazo,'decision'=>'Rechazada'])),'rechazo de catálogo sin motivo','dominio');
    $meds->revisar(datos(['id'=>$rechazo,'decision'=>'Rechazada','motivo'=>'Datos insuficientes']));
    rechaza(fn()=>$meds->revisar(datos(['id'=>$rechazo,'decision'=>'Aprobada'])),'segunda decisión sobre una propuesta','dominio');
    rechaza(fn()=>$db->consulta("UPDATE catalogo_propuestas SET motivo='nuevo' WHERE id=?",[$rechazo]),'decisión sellada en MariaDB');
    sesion($uid2,'Doctor',$prof2);
    $meds->revisar(datos(['id'=>$primera,'decision'=>'Aprobada']));
    $mp=$db->fila('SELECT id_presentacion FROM catalogo_propuestas WHERE id=?',[$primera])['id_presentacion'];
    $farmaco=$db->fila('SELECT id_farmaco FROM medicamento_presentaciones WHERE id=?',[$mp])['id_farmaco'];
    sesion($uid['Doctor'],'Doctor',$doctor);
    rechaza(fn()=>$meds->proponer($propuesta),'alta duplicada de presentación existente','dominio');
    comprobar(in_array($mp,array_column($historia->presentaciones(),'id'),true),'presentación del catálogo');
    rechaza(fn()=>$agenda->cambiar(datos($cierre+['presentacion'=>$mp,'medicamento'=>'Ejemplo']),'finalizar'),
        'origen de medicación ambiguo','dominio');
    $db->consulta('UPDATE farmacos SET activo=0 WHERE id=?',[$farmaco]);
    rechaza(fn()=>$agenda->cambiar(datos($cierre+['presentacion'=>$mp]),'finalizar'),'medicación de baja','dominio');
    $db->consulta('UPDATE farmacos SET activo=1 WHERE id=?',[$farmaco]);
    $fin=array_map('strval',$cierre+['presentacion'=>$mp,'tratamiento'=>$trat]);
    $agenda->cambiar(new Entrada($fin+['verificados'=>[(string)$condicion]]),'finalizar');
    $verificados=$db->lista('SELECT id_paciente,verificado_por FROM paciente_condicion
        WHERE id_condicion=? AND fecha_verificacion IS NOT NULL',[$condicion]);
    comprobar($verificados===[['id_paciente'=>$id,'verificado_por'=>$doctor]],'verificación limitada al titular y al médico de la consulta');
    $visita=$historia->consultar()[0];
    comprobar($visita['observaciones']==="Observación previa\nConsulta ficticia",'conserva observaciones preexistentes');
    comprobar(str_contains($visita['medicamentos'],'Texto ficticio'),'conserva indicaciones');
    comprobar(str_contains($visita['medicamentos'],'Prueba ficticia'),'historia con presentación registrada');
    comprobar($visita['tratamientos']===$nombre,'historia con tratamiento');
    $db->consulta('UPDATE tratamientos SET nombre=? WHERE id=?',[$nombre.' editado',$trat]);
    comprobar($historia->consultar()[0]['tratamientos']===$nombre,'el catálogo no modifica la historia cerrada');
    comprobar($db->fila('SELECT nombre FROM cita_tratamiento WHERE id_cita=?',[$turno])['nombre']===$nombre,
        'el informe conserva la práctica realizada');
    rechaza(fn()=>$db->consulta("UPDATE practica_cerrada SET nombre='otro' WHERE nombre=?",[$nombre]),'nombre de la práctica sellado');
    sesion($uid['Administrador'],'Administrador',1);
    $informe=ReportesM::AnalisisDetalladoTratamientos($hoy,$hoy,$sede);
    comprobar($informe[0]['tratamiento']===$nombre && (int)$informe[0]['cantidad_usos']===1,
        'análisis de uso con la denominación original');
    $detalle=ReportesM::ObtenerPerfilCompletoPaciente($id,$hoy,$hoy);
    comprobar(array_column($detalle['citas'],'tratamientos','id')[$turno]===$nombre,'detalle histórico del paciente');
    $detalle=ReportesM::ObtenerPerfilCompletoDoctorReportes($doctor,$hoy,$hoy);
    comprobar($detalle['tratamientos_frecuentes'][0]['nombre']===$nombre,'detalle histórico del profesional');
    sesion($uid['Doctor'],'Doctor',$doctor);
    [$lineas,$opciones] = $gestiones->opciones($visita['id']);
    comprobar(count($lineas)===1 && count($opciones)===1,'gestión limitada a presentaciones y afiliaciones vigentes');
    $solicitar=['atencion'=>$visita['id'],'medicacion'=>$lineas[0]['id'],'afiliacion'=>$opciones[0]['id'],'confirmado'=>1];
    rechaza(fn()=>$gestiones->solicitar(datos(['confirmado'=>0]+$solicitar)),'gestión sin confirmación','dominio');
    rechaza(fn()=>$gestiones->solicitar(datos(['afiliacion'=>$afiliacion]+$solicitar)),'gestión con afiliación inválida','dominio');
    sesion($uid2,'Doctor',$prof2);
    rechaza(fn()=>$gestiones->solicitar(datos($solicitar)),'gestión de una consulta ajena','dominio');
    sesion($uid['Doctor'],'Doctor',$doctor);
    $gestiones->solicitar(datos($solicitar));
    rechaza(fn()=>$gestiones->solicitar(datos($solicitar)),'gestión pendiente duplicada','dominio');
    $gestion = $gestiones->listar()[0]['id'];
    sesion($uid['Secretario'],'Secretario',1,$sede2);
    comprobar(!in_array($gestion,array_column($gestiones->listar(),'id'),true),'gestión oculta en otra sede');
    $decision=['id'=>$gestion,'resultado'=>'Autorizada','referencia'=>'OS-01','hasta'=>$fecha];
    rechaza(fn()=>$gestiones->resolver(datos($decision)),'respuesta desde otra sede','dominio');
    sesion($uid['Secretario'],'Secretario',1,$sede);
    rechaza(fn()=>$gestiones->resolver(datos(['referencia'=>'']+$decision)),'autorización sin referencia','dominio');
    rechaza(fn()=>$gestiones->resolver(datos(['resultado'=>'Rechazada','hasta'=>'']+$decision)),'rechazo sin motivo','dominio');
    rechaza(fn()=>$gestiones->resolver(datos(['hasta'=>'2001-01-01']+$decision)),'vencimiento anterior a la respuesta','dominio');
    $gestiones->resolver(datos($decision));
    rechaza(fn()=>$gestiones->resolver(datos($decision)),'respuesta de cobertura repetida','dominio');
    rechaza(fn()=>$db->consulta("UPDATE cobertura_medicacion SET referencia='otra' WHERE id=?",[$gestion]),'respuesta de cobertura sellada');
    sesion($uid['Paciente'],'Paciente',$otro);
    comprobar(!in_array($gestion,array_column($gestiones->listar(),'id'),true),'otro paciente no ve la gestión');
    sesion($uid['Paciente'],'Paciente',$id);
    comprobar($gestiones->listar()[0]['referencia']==='OS-01','el titular ve la respuesta');
    sesion($uid['Doctor'],'Doctor',$doctor);
    rechaza(fn()=>$gestiones->solicitar(datos($solicitar)),'renovación de autorización vigente duplicada','dominio');
    $meds->suspender(datos(['id'=>$mp,'version'=>1,'motivo'=>'Ensayo']));
    comprobar(!in_array($mp,array_column($historia->presentaciones(),'id'),true),'suspensión impide nuevas selecciones');
    comprobar(str_contains($historia->consultar()[0]['medicamentos'],'Prueba ficticia'),'suspender preserva el historial');
    $meds->proponer(datos(['id'=>$mp,'version'=>2]),true);
    $reactivacion=$meds->propuestas()[0]['id'];
    sesion($uid2,'Doctor',$prof2);
    $meds->revisar(datos(['id'=>$reactivacion,'decision'=>'Aprobada']));
    sesion($uid['Doctor'],'Doctor',$doctor);
    comprobar(in_array($mp,array_column($historia->presentaciones(),'id'),true),'reactivación tras una nueva revisión');
    comprobar(!$gestiones->listar()[0]['vigente'],'reactivar la presentación no recupera la autorización del financiador');
    $gestiones->solicitar(datos($solicitar));
    $nuevaGestion=$gestiones->listar()[0]['id'];
    $db->consulta('UPDATE obras_sociales SET activo=0 WHERE id=?',[$otra]);
    $db->consulta('UPDATE obras_sociales SET activo=1 WHERE id=?',[$otra]);
    sesion($uid['Secretario'],'Secretario',1,$sede);
    rechaza(fn()=>$gestiones->resolver(datos(['id'=>$nuevaGestion]+$decision)),'cobertura reactivada durante una gestión','dominio');
    $gestiones->resolver(datos(['id'=>$nuevaGestion,'resultado'=>'Cancelada','motivo'=>'Cambio de cobertura']));
    comprobar($gestiones->listar()[0]['estado']==='Cancelada','cancelación de una gestión desactualizada');
    sesion($uid['Doctor'],'Doctor',$doctor);
    $historia->anexo(datos(['id'=>$visita['id'],'nota'=>'Aclaración de prueba']));
    rechaza(fn()=>$db->consulta("UPDATE atenciones_medicas SET observaciones='otro' WHERE id=?",[$visita['id']]),'evolución sellada');
    sesion($uid['Paciente'],'Paciente',$otro);
    comprobar($historia->consultar()===[],'el perfil de otro paciente no ve la atención');
    sesion($uid['Paciente'],'Paciente',$id);
    comprobar(count($historia->consultar()[0]['anexos'])===1,'el titular ve el anexo');
    comprobar(in_array($turno,array_column($agenda->misTurnos('hoy'),'id'),true),'consulta cerrada visible hoy en Mis turnos');
    $historia->copia(datos([]),false);
    rechaza(fn()=>$historia->copia(datos([]),false),'solicitud pendiente duplicada','23000');
    comprobar((bool)$db->fila('SELECT id FROM historial_cambios_citas WHERE id_cita=? AND hash_fila IS NOT NULL AND id_sesion IS NULL',[$turno]),'auditoría sin ID de sesión');
    rechaza(fn()=>$db->consulta('UPDATE auditoria SET actor=actor WHERE actor=?',[$uid['Doctor']]),'auditoría inmutable');

    // Solo direcciones sintéticas y un transporte simulado dentro de la transacción.
    $avisos = new Recordatorios($db);
    if ($avisos->procesar(48)['pendientes'] !== 0) throw new RuntimeException('Usá una base de ensayo sin avisos pendientes.');
    $correo = $nombre.'@example.invalid';
    $db->consulta('UPDATE usuarios SET email=? WHERE id=?',[$correo,$uid['Paciente']]);
    $manana = date('Y-m-d',strtotime('+1 day'));
    $semana = date('N',strtotime($manana));
    $db->consulta("INSERT INTO horarios_consultorios(id_consultorio,dia_semana,hora_apertura,hora_cierre) VALUES(?,?,'08:00','17:00')",[$sede,$semana]);
    $db->consulta("INSERT INTO horarios_doctores(id_doctor,id_consultorio,dia_semana,hora_inicio,hora_fin) VALUES(?,?,?,'08:00','13:00')",[$doctor,$sede,$semana]);
    sesion($uid['Administrador'],'Administrador',1);
    foreach (['09:00','10:00','11:00'] as $hora) {
        $agenda->reservar(datos(['fecha'=>$manana,'hora'=>$hora,'cobertura'=>'particular']+$reserva));
    }
    $citas = $db->lista("SELECT id FROM citas WHERE id_paciente=? AND DATE(inicio)=? ORDER BY inicio",[$id,$manana]);
    comprobar($avisos->procesar(48)['pendientes']===0,'sin recordatorios por defecto');
    $db->consulta('UPDATE pacientes SET recordatorios=1 WHERE id=?',[$id]);
    comprobar($avisos->procesar(1)['pendientes']===0,'respeta la anticipación configurada');
    comprobar($avisos->procesar(48)['pendientes']===3,'conteo de avisos sin envío');
    $error = $avisos->procesar(48,static fn()=>false);
    comprobar($error['fallos']===3 && $avisos->procesar(48)['pendientes']===3,'rechazo confirmado permite reintentar');
    $enviados = [];
    $lote = $avisos->procesar(48,static function(array $fila) use ($db,$id,&$enviados): bool {
        $enviados[] = $fila['email'];
        $db->consulta('UPDATE pacientes SET recordatorios=0 WHERE id=?',[$id]);
        return true;
    });
    comprobar($enviados===[$correo] && $lote['enviados']===1 && $lote['omitidos']===2,'revocación durante el lote detiene los siguientes avisos');
    $db->consulta('UPDATE pacientes SET recordatorios=1 WHERE id=?',[$id]);
    $lote = $avisos->procesar(48,static function(array $fila) use ($agenda,$citas,&$enviados): bool {
        $enviados[] = $fila['email'];
        $agenda->cambiar(datos(['id'=>$citas[2]['id'],'version'=>1,'motivo'=>'Prueba']),'cancelar');
        return true;
    });
    comprobar($lote['pendientes']===2 && $lote['enviados']===1 && $lote['omitidos']===1 && $enviados===[$correo,$correo],
        'cancelación durante el lote evita el aviso de ese turno');
    comprobar($avisos->procesar(48)['pendientes']===0,'sin duplicados al repetir el proceso');
    $agenda->reservar(datos(['id'=>$citas[0]['id'],'version'=>2,'fecha'=>$manana,'hora'=>'12:00','cobertura'=>'particular']+$reserva));
    comprobar($avisos->procesar(48)['pendientes']===1,'reprogramar habilita el aviso de la nueva fecha');
    $lote = $avisos->procesar(48,static function(array $fila) use ($agenda,$citas,$manana,$reserva): bool {
        $agenda->reservar(datos(['id'=>$citas[0]['id'],'version'=>3,'fecha'=>$manana,'hora'=>'12:30','cobertura'=>'particular']+$reserva));
        return true;
    });
    comprobar($lote['fallos']===1 && $avisos->procesar(48)['pendientes']===1,'un traslado durante el envío no marca el horario nuevo');
    $lote = $avisos->procesar(48,static fn()=>throw new RuntimeException('Entrega incierta simulada'));
    comprobar($lote['fallos']===1 && $avisos->procesar(48)['pendientes']===0,'resultado SMTP incierto impide reenvío automático');
} finally {
    $pdo->rollBack();
}
echo "$ok comprobaciones completadas. Cambios revertidos.\n";
