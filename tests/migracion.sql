-- Exclusivamente en la segunda base vacía que prepara verificar.sh.
SET NAMES utf8mb4;
INSERT INTO usuarios(id,usuario,clave,rol) VALUES
    (1,'prueba_migracion_admin','!','Administrador'),(2,'prueba_migracion_medico','!','Doctor');
INSERT INTO administradores(id_usuario,nombre,apellido) VALUES(1,'Administración','Ensayo');
INSERT INTO consultorios(id,nombre) VALUES(1,'Sede de ensayo');
INSERT INTO doctores(id,id_usuario,nombre,apellido) VALUES(1,2,'Profesional','Ensayo');
INSERT INTO doctor_consultorio(id_doctor,id_consultorio) VALUES(1,1);
INSERT INTO horarios_consultorios(id_consultorio,dia_semana,hora_apertura,hora_cierre) VALUES(1,1,'08:00','13:00');
INSERT INTO horarios_doctores(id_doctor,id_consultorio,dia_semana,hora_inicio,hora_fin) VALUES(1,1,1,'08:00','12:00');
INSERT INTO pacientes(id,nombre,apellido,tipo_documento,numero_documento) VALUES(1,'Paciente','Ensayo','Otro','FICTICIO-1');
INSERT INTO obras_sociales(id,nombre,cuit) VALUES(1,'Obra de ensayo','30-50001091-2');
INSERT INTO planes_obras(id,id_obra_social,nombre_plan) VALUES(1,1,'Plan de ensayo');
INSERT INTO paciente_cobertura(id,id_paciente,id_obra_social,id_plan,numero_afiliado) VALUES(1,1,1,1,'00001/02');
SET @lunes=DATE_ADD(CURDATE(),INTERVAL (7-WEEKDAY(CURDATE())) DAY);
INSERT INTO citas(id,id_doctor,id_consultorio,id_paciente,inicio,fin,modificado_por,id_cobertura_aplicada) VALUES
    (1,1,1,1,TIMESTAMP(@lunes,'08:00'),TIMESTAMP(@lunes,'08:30'),1,1),
    (2,1,1,1,TIMESTAMP(@lunes,'09:00'),TIMESTAMP(@lunes,'09:30'),1,1),
    (3,1,1,1,TIMESTAMP(@lunes,'10:00'),TIMESTAMP(@lunes,'10:30'),1,1);
UPDATE citas SET estado='Cancelada',motivo_cancelacion='Cancelación de ensayo' WHERE id=2;
UPDATE citas SET estado='En Espera',hora_llegada=inicio WHERE id=3;
UPDATE citas SET estado='En Curso',hora_atencion=inicio,modificado_por=2 WHERE id=3;
INSERT INTO atenciones_medicas(id_cita,observaciones) VALUES(3,'Evolución de ensayo');
INSERT INTO tratamientos(nombre) VALUES('Práctica previa');
INSERT INTO atencion_tratamiento(id_atencion,id_tratamiento)
SELECT id,LAST_INSERT_ID() FROM atenciones_medicas WHERE id_cita=3;
UPDATE citas SET estado='Completada',hora_fin_real=fin WHERE id=3;
INSERT INTO farmacos(id,nombre_generico) VALUES(1,'Genérico ficticio previo');
INSERT INTO medicamento_presentaciones(id_farmaco,presentacion) VALUES(1,'Presentación previa');
