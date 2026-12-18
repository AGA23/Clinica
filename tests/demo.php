<?php
declare(strict_types=1);
// Solo una base de ensayo vacía. La clave se genera al ejecutar y no se guarda en Git.
if (PHP_SAPI !== 'cli' || getenv('CLINICA_PRUEBA')!=='1') exit(2);
require getcwd().'/loader.php';

$db=new Clinica\Db(ConexionBD::getInstancia());
$clave=bin2hex(random_bytes(12));
$db->transaccion(function () use ($db,$clave) {
    foreach (['usuarios','pacientes','consultorios','obras_sociales'] as $tabla) {
        if ($db->fila("SELECT id FROM $tabla LIMIT 1")) throw new RuntimeException('Se requiere una base de ensayo vacía.');
    }
    $usuarios=[];
    foreach (['admin'=>'Administrador','secretario'=>'Secretario','doctor'=>'Doctor','paciente'=>'Paciente'] as $usuario=>$rol) {
        $usuarios[$usuario]=$db->insertar('INSERT INTO usuarios(usuario,clave,email,rol) VALUES(?,?,?,?)',
            [$usuario,password_hash($clave,PASSWORD_DEFAULT),$usuario.'@example.invalid',$rol]);
    }
    $db->consulta("INSERT INTO administradores(id_usuario,nombre,apellido) VALUES(?,'Julia','Moreno')",[$usuarios['admin']]);
    $sede=$db->insertar("INSERT INTO consultorios(nombre) VALUES('Consultorio Norte')",[]);
    $db->consulta("INSERT INTO secretarios(id_usuario,id_consultorio,nombre,apellido) VALUES(?,?,'Tomás','Sosa')",[$usuarios['secretario'],$sede]);
    $medico=$db->insertar("INSERT INTO doctores(id_usuario,nombre,apellido) VALUES(?,'Clara','Molina')",[$usuarios['doctor']]);
    $db->consulta('INSERT INTO doctor_consultorio(id_doctor,id_consultorio) VALUES(?,?)',[$medico,$sede]);
    for ($dia=1;$dia<=7;++$dia) {
        $db->consulta("INSERT INTO horarios_consultorios(id_consultorio,dia_semana,hora_apertura,hora_cierre) VALUES(?,?,'08:00','19:00')",[$sede,$dia]);
        $db->consulta("INSERT INTO horarios_doctores(id_doctor,id_consultorio,dia_semana,hora_inicio,hora_fin) VALUES(?,?,?,'08:00','18:30')",[$medico,$sede,$dia]);
    }
    $coberturas=[];
    foreach (['Salud Austral','Mutual del Río','Vida Federal'] as $i=>$entidad) {
        $obra=$db->insertar('INSERT INTO obras_sociales(nombre,tipo) VALUES(?,?)',[$entidad,$i===2?'prepaga':'obra_social']);
        $plan=$db->insertar("INSERT INTO planes_obras(id_obra_social,nombre_plan) VALUES(?,'Integral')",[$obra]);
        $coberturas[]=[$obra,$plan];
    }
    $personas=['Lucía Acosta','Martín Peralta','Valentina Ruiz','Rafael Castro','Sofía Álvarez','Andrés Ferreyra','Carolina Méndez','Manuel Ríos'];
    foreach ($personas as $i=>$persona) {
        [$nombre,$apellido]=explode(' ',$persona);
        $id=$db->insertar("INSERT INTO pacientes(id_usuario,nombre,apellido,tipo_documento,numero_documento)
            VALUES(?,?,?,'Otro',?)",[$i===0?$usuarios['paciente']:null,$nombre,$apellido,'DEMO-00'.$i]);
        $cobertura=null;
        $indice=[0,1,3,2,0,1,3,0][$i];
        if ($indice!==3) {
            [$obra,$plan]=$coberturas[$indice];
            $cobertura=$db->insertar('INSERT INTO paciente_cobertura(id_paciente,id_obra_social,id_plan,numero_afiliado)
                VALUES(?,?,?,?)',[$id,$obra,$plan,'DEMO-000'.$i]);
        }
        $inicio=date('Y-m-d H:i:s',strtotime('today 09:00')+$i*1800);
        $fin=date('Y-m-d H:i:s',strtotime($inicio)+1800);
        $cita=$db->insertar('INSERT INTO citas(id_doctor,id_consultorio,id_paciente,inicio,fin,modificado_por,id_cobertura_aplicada)
            VALUES(?,?,?,?,?,?,?)',[$medico,$sede,$id,$inicio,$fin,$usuarios['secretario'],$cobertura]);
        if ($i<5) $db->consulta("UPDATE citas SET estado='En Espera',hora_llegada=inicio WHERE id=?",[$cita]);
        if ($i<3) $db->consulta("UPDATE citas SET estado='En Curso',hora_atencion=inicio,modificado_por=? WHERE id=?",[$usuarios['doctor'],$cita]);
        if ($i<2) {
            $atencion=$db->insertar("INSERT INTO atenciones_medicas(id_cita,observaciones) VALUES(?,'Consulta ficticia de demostración.')",[$cita]);
            if ($i===0) {
                // Una línea previa de catálogo para probar la cobertura sin cambiar la historia cerrada.
                $farmaco=$db->insertar("INSERT INTO farmacos(nombre_generico,estado,activo) VALUES('Muestra de ensayo','aprobado',1)",[]);
                $mp=$db->insertar("INSERT INTO medicamento_presentaciones(id_farmaco,presentacion,estado,activo)
                    VALUES(?,'Presentación histórica','aprobado',1)",[$farmaco]);
                $db->consulta('INSERT INTO atencion_medicamento(id_atencion,id_presentacion) VALUES(?,?)',[$atencion,$mp]);
            }
            // Documentos heredados de prueba sin indicaciones clínicas ni validez asistencial.
            foreach (['receta','orden','certificado'] as $tipo) {
                $db->consulta("INSERT INTO atencion_$tipo(id_atencion,texto_final,uuid) VALUES(?,?,UUID())",
                    [$atencion,'<p>Documento ficticio de ensayo.</p><p>Sin validez.</p>']);
            }
            $db->consulta("UPDATE citas SET estado='Completada',hora_fin_real=fin WHERE id=?",[$cita]);
        }
    }
});
echo "Usuarios de demostración: admin, secretario, doctor y paciente.\nClave temporal de prueba: $clave\n";
