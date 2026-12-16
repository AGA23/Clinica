-- MariaDB 11.4. Ejecutar una vez, con copia comprobada y sin escritores concurrentes.
-- Compatible con fase 1 del adjunto y del repositorio. No usar --force.
SET NAMES utf8mb4;
SET time_zone = '-03:00';
-- Detectar conflictos antes del primer cambio persistente.
DELIMITER $$
BEGIN NOT ATOMIC
    IF EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='paciente_cobertura' AND column_name='desde')
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Migración ya iniciada. Comprobar versión o restaurar antes de continuar.'; END IF;
    IF EXISTS (SELECT 1 FROM obras_sociales WHERE NULLIF(REPLACE(REPLACE(cuit,'-',''),' ',''),'') IS NOT NULL
        GROUP BY REPLACE(REPLACE(cuit,'-',''),' ','') HAVING COUNT(*)>1)
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Revisar CUIT repetidos antes de migrar.'; END IF;
    IF EXISTS (SELECT 1 FROM paciente_cobertura WHERE activa=1
        GROUP BY id_paciente,id_obra_social,COALESCE(id_plan,0) HAVING COUNT(*)>1)
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Revisar afiliaciones activas duplicadas antes de migrar.'; END IF;
    IF EXISTS (SELECT 1 FROM citas WHERE eliminado_en IS NULL AND estado NOT IN ('Cancelada','Ausente')
        AND (fin<=inicio OR TIMESTAMPDIFF(MINUTE,inicio,fin)>480))
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Revisar duración de turnos antes de migrar.'; END IF;
END$$
DELIMITER ;

-- Reconstruir ocupación también para turnos anteriores a esta versión.
-- La PK temporal hace abortar un solapamiento sin tocar la agenda.
CREATE TEMPORARY TABLE ocupacion_previa (
 recurso ENUM('doctor','consultorio','paciente') NOT NULL,
 id_recurso INT NOT NULL,
 minuto DATETIME NOT NULL,
 id_cita INT NOT NULL,
 PRIMARY KEY (recurso,id_recurso,minuto),
 KEY idx_ocupacion_cita (id_cita)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT INTO ocupacion_previa (recurso,id_recurso,minuto,id_cita)
SELECT r.tipo, CASE r.tipo WHEN 'doctor' THEN c.id_doctor WHEN 'paciente' THEN c.id_paciente ELSE c.id_consultorio END,
       DATE_FORMAT(c.inicio,'%Y-%m-%d %H:%i:00') + INTERVAL s.seq MINUTE, c.id
FROM citas c JOIN seq_0_to_480 s ON DATE_FORMAT(c.inicio,'%Y-%m-%d %H:%i:00') + INTERVAL s.seq MINUTE < c.fin
CROSS JOIN (SELECT 'doctor' tipo UNION ALL SELECT 'paciente' UNION ALL SELECT 'consultorio') r
WHERE c.eliminado_en IS NULL AND c.estado NOT IN ('Cancelada','Ausente');

CREATE TABLE IF NOT EXISTS cita_ocupacion_minuto LIKE ocupacion_previa;
START TRANSACTION;
DELETE FROM cita_ocupacion_minuto;
INSERT INTO cita_ocupacion_minuto SELECT * FROM ocupacion_previa;
COMMIT;
DROP TEMPORARY TABLE ocupacion_previa;

DELIMITER $$
CREATE OR REPLACE TRIGGER cita_ocupacion_insert AFTER INSERT ON citas FOR EACH ROW
BEGIN
    DECLARE v_minuto DATETIME;
    IF NEW.eliminado_en IS NULL AND NEW.estado NOT IN ('Cancelada','Ausente') THEN
        SET v_minuto = DATE_FORMAT(NEW.inicio, '%Y-%m-%d %H:%i:00');
        WHILE v_minuto < NEW.fin DO
            INSERT INTO cita_ocupacion_minuto (recurso,id_recurso,minuto,id_cita) VALUES
                ('doctor',NEW.id_doctor,v_minuto,NEW.id),
                ('consultorio',NEW.id_consultorio,v_minuto,NEW.id),
                ('paciente',NEW.id_paciente,v_minuto,NEW.id);
            SET v_minuto = DATE_ADD(v_minuto, INTERVAL 1 MINUTE);
        END WHILE;
    END IF;
END
$$

CREATE OR REPLACE TRIGGER cita_ocupacion_update AFTER UPDATE ON citas FOR EACH ROW
BEGIN
    DECLARE v_minuto DATETIME;
    IF NOT (NEW.inicio <=> OLD.inicio AND NEW.fin <=> OLD.fin AND NEW.id_doctor <=> OLD.id_doctor AND NEW.id_consultorio <=> OLD.id_consultorio AND NEW.id_paciente <=> OLD.id_paciente AND NEW.eliminado_en <=> OLD.eliminado_en AND (NEW.estado IN ('Cancelada','Ausente')) = (OLD.estado IN ('Cancelada','Ausente'))) THEN
        DELETE FROM cita_ocupacion_minuto WHERE id_cita = OLD.id;
    IF NEW.eliminado_en IS NULL AND NEW.estado NOT IN ('Cancelada','Ausente') THEN
        SET v_minuto = DATE_FORMAT(NEW.inicio, '%Y-%m-%d %H:%i:00');
        WHILE v_minuto < NEW.fin DO
            INSERT INTO cita_ocupacion_minuto (recurso,id_recurso,minuto,id_cita) VALUES
                ('doctor',NEW.id_doctor,v_minuto,NEW.id),
                ('consultorio',NEW.id_consultorio,v_minuto,NEW.id),
                ('paciente',NEW.id_paciente,v_minuto,NEW.id);
            SET v_minuto = DATE_ADD(v_minuto, INTERVAL 1 MINUTE);
        END WHILE;
    END IF;
    END IF;
END
$$

CREATE OR REPLACE TRIGGER `trg_citas_audit_after_update` AFTER UPDATE ON `citas` FOR EACH ROW BEGIN
    DECLARE v_nombre     VARCHAR(150);
    DECLARE v_rol        VARCHAR(50);
    DECLARE v_user_id    INT;
    DECLARE v_hash_prev  CHAR(64);

    IF NEW.estado != OLD.estado
       OR NEW.inicio != OLD.inicio
       OR NEW.fin != OLD.fin THEN

        SET v_user_id = COALESCE(NEW.modificado_por, NEW.eliminado_por);

        -- Snapshot de identidad
        SELECT
            COALESCE(
                (SELECT CONCAT_WS(' ', nombre, apellido) FROM doctores        WHERE id_usuario = u.id LIMIT 1),
                (SELECT CONCAT_WS(' ', nombre, apellido) FROM administradores WHERE id_usuario = u.id LIMIT 1),
                (SELECT CONCAT_WS(' ', nombre, apellido) FROM secretarios     WHERE id_usuario = u.id LIMIT 1),
                u.usuario,
                CONCAT('Usuario #', v_user_id)
            ),
            COALESCE(u.rol, 'Desconocido')
          INTO v_nombre, v_rol
          FROM usuarios u
         WHERE u.id = v_user_id
         LIMIT 1;

        -- Encadenamiento: hash del último registro de esta cita
        SELECT hash_fila INTO v_hash_prev
          FROM historial_cambios_citas
         WHERE id_cita = NEW.id
         ORDER BY id DESC LIMIT 1;

        IF NEW.estado != OLD.estado THEN
            INSERT INTO `historial_cambios_citas`
                (`id_cita`, `id_usuario`, `usuario_modifico`, `rol_usuario`,
                 `campo_modificado`, `motivo_cambio`, `origen`,
                 `valor_anterior`, `valor_nuevo`, `ip_usuario`, `hash_anterior`)
            VALUES
                (NEW.id, v_user_id, v_nombre, v_rol,
                 'estado', 'Cambio automático de estado en cita', 'Trigger',
                 OLD.estado, NEW.estado, 'Trigger BD', v_hash_prev);
        END IF;

        IF NEW.inicio != OLD.inicio OR NEW.fin != OLD.fin THEN
            SET v_hash_prev = (SELECT hash_fila FROM historial_cambios_citas WHERE id_cita = NEW.id ORDER BY id DESC LIMIT 1);
            INSERT INTO `historial_cambios_citas`
                (`id_cita`, `id_usuario`, `usuario_modifico`, `rol_usuario`,
                 `campo_modificado`, `motivo_cambio`, `origen`,
                 `valor_anterior`, `valor_nuevo`, `ip_usuario`, `hash_anterior`)
            VALUES
                (NEW.id, v_user_id, v_nombre, v_rol,
                 'horario', 'Cambio automático de horario en cita', 'Trigger',
                 CONCAT(OLD.inicio, ' - ', OLD.fin),
                 CONCAT(NEW.inicio, ' - ', NEW.fin),
                 'Trigger BD', v_hash_prev);
        END IF;
    END IF;
END
$$
CREATE OR REPLACE TRIGGER historial_calcular_hash BEFORE INSERT ON historial_cambios_citas FOR EACH ROW
BEGIN
    SET NEW.id_sesion = NULL;
    SET NEW.hash_fila = SHA2(JSON_ARRAY(NEW.id_cita,NEW.id_usuario,NEW.usuario_modifico,NEW.rol_usuario,NEW.campo_modificado,NEW.motivo_cambio,NEW.origen,NEW.valor_anterior,NEW.valor_nuevo,NEW.fecha_cambio,NEW.ip_usuario,NEW.navegador,NEW.hash_anterior),256);
END
$$

DELIMITER ;
ALTER TABLE paciente_cobertura DROP FOREIGN KEY paciente_cobertura_ibfk_1,
    ADD CONSTRAINT fk_paciente_cobertura_paciente FOREIGN KEY(id_paciente) REFERENCES pacientes(id) ON DELETE RESTRICT;
ALTER TABLE paciente_condicion DROP FOREIGN KEY paciente_condicion_ibfk_1,
    ADD CONSTRAINT fk_paciente_condicion_paciente FOREIGN KEY(id_paciente) REFERENCES pacientes(id) ON DELETE RESTRICT;
ALTER TABLE sugerencias_cambios_paciente DROP FOREIGN KEY sugerencias_cambios_paciente_ibfk_1,
    ADD CONSTRAINT fk_sugerencias_cambios_paciente_paciente FOREIGN KEY(id_paciente) REFERENCES pacientes(id) ON DELETE RESTRICT;

ALTER TABLE obras_sociales
    ADD registro VARCHAR(32) NULL COMMENT 'RNAS u otro registro según jurisdicción',
    ADD version INT UNSIGNED NOT NULL DEFAULT 1,
    ADD cuit_normalizado VARCHAR(20) GENERATED ALWAYS AS
        (NULLIF(REPLACE(REPLACE(cuit,'-',''),' ',''),'')) STORED,
    ADD UNIQUE KEY uq_os_cuit (cuit_normalizado);

ALTER TABLE paciente_cobertura
    DROP INDEX idx_pc_paciente_obra,
    ADD desde DATE NULL,
    ADD hasta DATE NULL,
    ADD plan_activo INT GENERATED ALWAYS AS (IF(activa=1,COALESCE(id_plan,0),NULL)) STORED,
    ADD UNIQUE KEY uq_afiliacion (id_paciente,id_obra_social,plan_activo),
    ADD CONSTRAINT ck_vigencia CHECK (desde IS NULL OR hasta IS NULL OR desde<=hasta);
ALTER TABLE pacientes ADD version INT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE citas ADD version INT UNSIGNED NOT NULL DEFAULT 1,
    ADD INDEX idx_agenda_inicio(inicio,estado);

CREATE TABLE auditoria (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    actor INT NOT NULL,
    accion VARCHAR(60) NOT NULL,
    entidad VARCHAR(32) NOT NULL,
    referencia INT NULL,
    FOREIGN KEY (actor) REFERENCES usuarios(id),
    INDEX idx_auditoria_objeto(entidad,referencia,fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE intentos_acceso (
    clave CHAR(64) PRIMARY KEY,
    inicio DATETIME NOT NULL,
    intentos INT UNSIGNED NOT NULL,
    INDEX idx_inicio(inicio)
) ENGINE=InnoDB;

CREATE TABLE solicitudes_historia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_paciente INT NOT NULL,
    solicitada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    entregada DATETIME NULL,
    responsable INT NULL,
    comprobante VARCHAR(80) NULL,
    pendiente INT GENERATED ALWAYS AS (IF(entregada IS NULL,id_paciente,NULL)) STORED UNIQUE,
    FOREIGN KEY (id_paciente) REFERENCES pacientes(id),
    FOREIGN KEY (responsable) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER $$
CREATE TRIGGER auditoria_no_editar BEFORE UPDATE ON auditoria FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Evento de auditoría inmutable'$$
CREATE TRIGGER auditoria_no_borrar BEFORE DELETE ON auditoria FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Evento de auditoría inmutable'$$

CREATE TRIGGER afiliacion_inmutable BEFORE UPDATE ON paciente_cobertura FOR EACH ROW
BEGIN
    IF OLD.activa <> 1 OR NEW.activa IS NULL OR NEW.activa <> 0
       OR NOT (NEW.id_paciente=OLD.id_paciente AND NEW.id_obra_social=OLD.id_obra_social
           AND NEW.id_plan <=> OLD.id_plan AND NEW.numero_afiliado <=> OLD.numero_afiliado
           AND NEW.desde <=> OLD.desde AND NEW.hasta <=> OLD.hasta)
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Solo se permite dar de baja la afiliación.'; END IF;
END$$
CREATE TRIGGER afiliacion_no_borrar BEFORE DELETE ON paciente_cobertura FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Conserve el historial de afiliaciones.'$$

CREATE PROCEDURE validar_afiliacion(IN afiliacion INT, IN paciente INT, IN fecha DATE)
BEGIN
    DECLARE disponible INT DEFAULT NULL;
    IF afiliacion IS NOT NULL THEN
        SELECT pc.id INTO disponible FROM paciente_cobertura pc
        JOIN obras_sociales os ON os.id=pc.id_obra_social AND os.activo=1
        LEFT JOIN planes_obras po ON po.id=pc.id_plan AND po.id_obra_social=os.id AND po.activo=1
        WHERE pc.id=afiliacion AND pc.id_paciente=paciente AND pc.activa=1
          AND (pc.id_plan IS NULL OR po.id IS NOT NULL)
          AND (pc.desde IS NULL OR pc.desde<=fecha)
          AND (pc.hasta IS NULL OR pc.hasta>=fecha)
        LOCK IN SHARE MODE;
        IF disponible IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='La cobertura no está vigente para el turno.';
        END IF;
    END IF;
END$$
CREATE TRIGGER turno_cobertura_alta BEFORE INSERT ON citas FOR EACH ROW
    CALL validar_afiliacion(NEW.id_cobertura_aplicada,NEW.id_paciente,DATE(NEW.inicio))$$
CREATE TRIGGER turno_cobertura_cambio BEFORE UPDATE ON citas FOR EACH ROW
BEGIN
    SET NEW.version = OLD.version + 1;
    IF NEW.estado NOT IN ('Cancelada','Ausente') AND
       (NOT (NEW.id_cobertura_aplicada <=> OLD.id_cobertura_aplicada) OR NEW.id_paciente<>OLD.id_paciente
        OR NEW.inicio<>OLD.inicio OR (NEW.estado='En Espera' AND OLD.estado='Pendiente')) THEN
        CALL validar_afiliacion(NEW.id_cobertura_aplicada,NEW.id_paciente,DATE(NEW.inicio));
    END IF;
    IF NEW.id_cobertura_aplicada <=> OLD.id_cobertura_aplicada AND NEW.id_paciente=OLD.id_paciente THEN
        SET NEW.obra_social_snapshot=OLD.obra_social_snapshot, NEW.plan_snapshot=OLD.plan_snapshot,
            NEW.numero_afiliado_snapshot=OLD.numero_afiliado_snapshot;
    END IF;
END$$
DELIMITER ;

INSERT INTO inicio (id,intro,horaE,horaS,direccion,telefono,correo,logo,favicon)
SELECT 1,'Clínica','08:00','18:00','','','','','' WHERE NOT EXISTS (SELECT 1 FROM inicio WHERE id=1);

-- La preferencia de correo es voluntaria y no equivale a consentimiento clínico.
ALTER TABLE pacientes ADD recordatorios TINYINT(1) NOT NULL DEFAULT 0;

-- Cada verificación conserva la afiliación y la fecha que se controlaron.
CREATE TABLE autorizaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_cita INT NOT NULL,
    id_cobertura INT NOT NULL,
    inicio DATETIME NOT NULL,
    id_doctor INT NOT NULL,
    id_consultorio INT NOT NULL,
    fin DATETIME NOT NULL,
    estado ENUM('Pendiente','Autorizada','Rechazada','No requiere') NOT NULL,
    codigo VARCHAR(60) NULL,
    coseguro DECIMAL(12,2) UNSIGNED NULL,
    actor INT NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cita) REFERENCES citas(id),
    FOREIGN KEY (id_cobertura) REFERENCES paciente_cobertura(id),
    FOREIGN KEY (actor) REFERENCES usuarios(id),
    INDEX idx_autorizacion (id_cita,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER $$
CREATE TRIGGER autorizacion_no_editar BEFORE UPDATE ON autorizaciones FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Registre una nueva verificación.'$$
CREATE TRIGGER autorizacion_no_borrar BEFORE DELETE ON autorizaciones FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Conserve las verificaciones previas.'$$
DELIMITER ;
