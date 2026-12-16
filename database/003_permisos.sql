-- Solo durante la instalación dedicada de Compose, como administrador de la base.
-- El usuario de la aplicación no administra DDL ni borra historias o turnos.
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'clinica'@'%';
GRANT SELECT,INSERT,UPDATE ON `bd\_clinica`.* TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.intentos_acceso TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.doctor_consultorio TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.horarios_doctores TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.horarios_consultorios TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.estados_consultorios TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.doctor_tratamiento TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.consultorio_tratamiento TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.plantillas_documentos TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.tratamientos TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.consultorios TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.farmacos TO 'clinica'@'%';
GRANT DELETE ON bd_clinica.medicamento_presentaciones TO 'clinica'@'%';
