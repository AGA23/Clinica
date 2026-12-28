-- Aplicar una vez después de 005, con respaldo y escrituras detenidas.
-- Los nombres anteriores a la migración son los disponibles en ese momento.
CREATE TABLE practica_cerrada (
    id_registro INT NOT NULL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    origen ENUM('cierre','migracion') NOT NULL,
    FOREIGN KEY (id_registro) REFERENCES atencion_tratamiento(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO practica_cerrada(id_registro,nombre,origen)
SELECT a.id,t.nombre,'migracion'
FROM atencion_tratamiento a
JOIN tratamientos t ON t.id=a.id_tratamiento
JOIN atenciones_medicas m ON m.id=a.id_atencion
JOIN citas c ON c.id=m.id_cita
WHERE c.estado='Completada';

ALTER TABLE usuarios ADD COLUMN version_acceso INT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE citas
    ADD COLUMN id_practica INT NULL,
    ADD COLUMN practica_programada VARCHAR(100) NULL,
    ADD CONSTRAINT fk_cita_practica FOREIGN KEY(id_practica) REFERENCES tratamientos(id);

DELIMITER $$
CREATE TRIGGER sellar_practica AFTER UPDATE ON citas FOR EACH ROW
BEGIN
    IF NEW.estado='Completada' AND OLD.estado<>'Completada' THEN
        INSERT INTO practica_cerrada(id_registro,nombre,origen)
        SELECT a.id,t.nombre,'cierre'
        FROM atenciones_medicas m JOIN atencion_tratamiento a ON a.id_atencion=m.id
        JOIN tratamientos t ON t.id=a.id_tratamiento
        WHERE m.id_cita=NEW.id;
    END IF;
END$$
CREATE TRIGGER proteger_practica BEFORE UPDATE ON practica_cerrada FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='El tratamiento de una atención cerrada es inmutable.'$$
CREATE TRIGGER conservar_practica BEFORE DELETE ON practica_cerrada FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='El tratamiento de una atención cerrada es inmutable.'$$
DELIMITER ;

CREATE OR REPLACE SQL SECURITY INVOKER VIEW cita_tratamiento AS
SELECT a.id,m.id_cita,a.id_tratamiento,COALESCE(p.nombre,t.nombre) AS nombre
FROM atencion_tratamiento a JOIN atenciones_medicas m ON m.id=a.id_atencion
JOIN tratamientos t ON t.id=a.id_tratamiento
LEFT JOIN practica_cerrada p ON p.id_registro=a.id;
