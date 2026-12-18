-- MariaDB 11.4. Aplicar una vez después de 002_gestion.sql. Conserva el catálogo previo.
SET NAMES utf8mb4;
DELIMITER $$
BEGIN NOT ATOMIC
    IF NOT EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='autorizaciones')
       OR EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='catalogo_propuestas')
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Revisar la versión del esquema antes de aplicar 004.'; END IF;
END$$
DELIMITER ;

CREATE TABLE catalogo_propuestas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    generico VARCHAR(255) NOT NULL,
    presentacion VARCHAR(255) NOT NULL,
    cronico TINYINT(1) NOT NULL DEFAULT 0,
    observaciones VARCHAR(1000) NULL,
    autor INT NOT NULL,
    creada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('Pendiente','Aprobada','Rechazada') NOT NULL DEFAULT 'Pendiente',
    revisor INT NULL,
    revisada DATETIME NULL,
    motivo VARCHAR(500) NULL,
    id_presentacion INT NULL,
    abierta TINYINT GENERATED ALWAYS AS (IF(estado='Pendiente',1,NULL)) STORED,
    UNIQUE KEY unica_propuesta (generico,presentacion,abierta),
    KEY por_estado (estado,id),
    FOREIGN KEY (autor) REFERENCES usuarios(id),
    FOREIGN KEY (revisor) REFERENCES usuarios(id),
    FOREIGN KEY (id_presentacion) REFERENCES medicamento_presentaciones(id),
    CHECK (autor<>revisor),
    CHECK ((estado='Pendiente' AND revisor IS NULL AND revisada IS NULL)
       OR (estado<>'Pendiente' AND revisor IS NOT NULL AND revisada IS NOT NULL)),
    CHECK (estado<>'Aprobada' OR id_presentacion IS NOT NULL),
    CHECK (estado<>'Rechazada' OR (motivo IS NOT NULL AND CHAR_LENGTH(TRIM(motivo))>0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE catalogo_suspensiones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_presentacion INT NOT NULL,
    actor INT NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(500) NOT NULL,
    FOREIGN KEY (id_presentacion) REFERENCES medicamento_presentaciones(id),
    FOREIGN KEY (actor) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Las altas sin decisión explícita quedan fuera del selector clínico.
ALTER TABLE farmacos ALTER COLUMN estado SET DEFAULT 'suspendido', ALTER COLUMN activo SET DEFAULT 0;
ALTER TABLE medicamento_presentaciones ALTER COLUMN estado SET DEFAULT 'suspendido',
    ALTER COLUMN activo SET DEFAULT 0, ADD version INT UNSIGNED NOT NULL DEFAULT 1;

-- Cada solicitud se refiere a una única línea de una atención cerrada.
ALTER TABLE obras_sociales ADD ciclo INT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE planes_obras ADD ciclo INT UNSIGNED NOT NULL DEFAULT 1;
CREATE TABLE cobertura_medicacion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_medicacion INT NOT NULL,
    id_afiliacion INT NOT NULL,
    ciclo_entidad INT UNSIGNED NOT NULL,
    ciclo_plan INT UNSIGNED NOT NULL,
    version_presentacion INT UNSIGNED NOT NULL,
    entidad VARCHAR(150) NOT NULL,
    plan VARCHAR(100) NULL,
    solicitante INT NOT NULL,
    solicitada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('Pendiente','Autorizada','Rechazada','No requiere','Cancelada') NOT NULL DEFAULT 'Pendiente',
    referencia VARCHAR(80) NULL,
    hasta DATE NULL,
    motivo VARCHAR(500) NULL,
    responsable INT NULL,
    resuelta DATETIME NULL,
    pendiente INT GENERATED ALWAYS AS (IF(estado='Pendiente',id_medicacion,NULL)) STORED UNIQUE,
    FOREIGN KEY (id_medicacion) REFERENCES atencion_medicamento(id),
    FOREIGN KEY (id_afiliacion) REFERENCES paciente_cobertura(id),
    FOREIGN KEY (solicitante) REFERENCES usuarios(id),
    FOREIGN KEY (responsable) REFERENCES usuarios(id),
    KEY por_estado (estado,id),
    CHECK ((estado='Pendiente' AND responsable IS NULL AND resuelta IS NULL)
        OR (estado<>'Pendiente' AND responsable IS NOT NULL AND resuelta IS NOT NULL)),
    CHECK (estado NOT IN ('Autorizada','No requiere') OR (referencia IS NOT NULL AND CHAR_LENGTH(TRIM(referencia))>0)),
    CHECK (estado NOT IN ('Rechazada','Cancelada') OR (motivo IS NOT NULL AND CHAR_LENGTH(TRIM(motivo))>0)),
    CHECK (hasta IS NULL OR (estado='Autorizada' AND hasta>=DATE(resuelta)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER $$
-- Una baja seguida de reactivación no renueva una autorización anterior.
CREATE TRIGGER ciclo_entidad BEFORE UPDATE ON obras_sociales FOR EACH ROW
    SET NEW.ciclo=OLD.ciclo+IF(OLD.activo=1 AND NEW.activo=0,1,0)$$
CREATE TRIGGER ciclo_plan BEFORE UPDATE ON planes_obras FOR EACH ROW
    SET NEW.ciclo=OLD.ciclo+IF(OLD.activo=1 AND NEW.activo=0,1,0)$$
CREATE TRIGGER propuesta_revision BEFORE UPDATE ON catalogo_propuestas FOR EACH ROW
BEGIN
    IF OLD.estado<>'Pendiente' OR NEW.estado='Pendiente' OR NEW.autor<>OLD.autor OR NEW.creada<>OLD.creada
       OR BINARY NEW.generico<>BINARY OLD.generico OR BINARY NEW.presentacion<>BINARY OLD.presentacion
       OR NEW.cronico<>OLD.cronico OR NOT (BINARY NEW.observaciones <=> BINARY OLD.observaciones)
       OR (OLD.id_presentacion IS NOT NULL AND NOT (OLD.id_presentacion <=> NEW.id_presentacion))
       OR NOT EXISTS (SELECT 1 FROM usuarios WHERE id=NEW.revisor AND rol='Doctor' AND estado='Activo' AND eliminado_en IS NULL)
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Revisión de catálogo no válida.'; END IF;
END$$
CREATE TRIGGER propuesta_no_borrar BEFORE DELETE ON catalogo_propuestas FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Conservar la revisión del catálogo.'$$
CREATE TRIGGER suspension_no_editar BEFORE UPDATE ON catalogo_suspensiones FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='La suspensión es histórica.'$$
CREATE TRIGGER suspension_no_borrar BEFORE DELETE ON catalogo_suspensiones FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Conservar la suspensión.'$$
CREATE TRIGGER cobertura_medicacion_resolver BEFORE UPDATE ON cobertura_medicacion FOR EACH ROW
BEGIN
    IF OLD.estado<>'Pendiente' OR NEW.estado='Pendiente' OR NEW.solicitante<>OLD.solicitante
       OR NEW.id_medicacion<>OLD.id_medicacion OR NEW.id_afiliacion<>OLD.id_afiliacion
       OR NEW.ciclo_entidad<>OLD.ciclo_entidad OR NEW.ciclo_plan<>OLD.ciclo_plan OR NEW.version_presentacion<>OLD.version_presentacion
       OR NEW.solicitada<>OLD.solicitada OR BINARY NEW.entidad<>BINARY OLD.entidad OR NOT (BINARY NEW.plan <=> BINARY OLD.plan)
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='La solicitud de cobertura no admite ese cambio.'; END IF;
END$$
CREATE TRIGGER cobertura_medicacion_no_borrar BEFORE DELETE ON cobertura_medicacion FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Conservar la respuesta del financiador.'$$
DELIMITER ;
