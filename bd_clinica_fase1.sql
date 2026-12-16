-- Instalación nueva, paso 1 de 2. Continuar con database/002_gestion.sql.
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;


CREATE TABLE `administradores` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `eliminado_en` timestamp NULL DEFAULT NULL,
  `eliminado_por` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE cita_ocupacion_minuto (
 recurso ENUM('doctor','consultorio','paciente') NOT NULL,
 id_recurso INT NOT NULL,
 minuto DATETIME NOT NULL,
 id_cita INT NOT NULL,
 PRIMARY KEY (recurso,id_recurso,minuto),
 KEY idx_ocupacion_cita (id_cita)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER $$
CREATE TRIGGER `trg_rol_admin` BEFORE INSERT ON `administradores` FOR EACH ROW BEGIN
    DECLARE v_rol VARCHAR(50);
    SELECT COALESCE((SELECT rol FROM usuarios WHERE id = NEW.id_usuario), '') INTO v_rol;
    IF v_rol != 'Administrador' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Usuario sin rol Administrador.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rol_admin_update_perfil` BEFORE UPDATE ON `administradores` FOR EACH ROW BEGIN
    DECLARE v_rol VARCHAR(50);
    IF NEW.id_usuario != OLD.id_usuario THEN
        SELECT COALESCE((SELECT rol FROM usuarios WHERE id = NEW.id_usuario), '') INTO v_rol;
        IF v_rol != 'Administrador' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Nuevo usuario sin rol Administrador.'; END IF;
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `atenciones_anexos` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_doctor` int(11) NOT NULL,
  `nota_adicional` text NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_atencion_anexo_delete` BEFORE DELETE ON `atenciones_anexos` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Auditoría Legal. Los anexos clínicos son inmutables.';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_anexo_insert` BEFORE INSERT ON `atenciones_anexos` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita NOT IN ('En Curso', 'Completada') THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Solo anexo en citas En Curso o Completadas.'; 
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_anexo_update` BEFORE UPDATE ON `atenciones_anexos` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Auditoría Legal. Los anexos clínicos son inmutables.';
END
$$
DELIMITER ;

CREATE TABLE `atenciones_medicas` (
  `id` int(11) NOT NULL,
  `id_cita` int(11) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `peso` decimal(5,2) DEFAULT NULL,
  `talla` smallint(5) UNSIGNED DEFAULT NULL,
  `presion_arterial` varchar(15) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `validar_atencion_delete` BEFORE DELETE ON `atenciones_medicas` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    SELECT estado INTO v_estado_cita FROM citas WHERE id = OLD.id_cita;
    IF v_estado_cita = 'Completada' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Historia Clínica Sellada. No se puede eliminar.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validar_atencion_insert` BEFORE INSERT ON `atenciones_medicas` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    SELECT estado INTO v_estado_cita FROM citas WHERE id = NEW.id_cita;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita no está En Curso.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validar_atencion_update` BEFORE UPDATE ON `atenciones_medicas` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    IF NEW.id_cita != OLD.id_cita THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: No se puede trasladar una atención a otra cita.'; END IF;
    SELECT estado INTO v_estado_cita FROM citas WHERE id = NEW.id_cita;
    IF v_estado_cita = 'Completada' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita Completada, atención sellada.'; END IF;
    IF v_estado_cita IN ('Cancelada', 'Ausente') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita cancelada o ausente.'; END IF;
END
$$
DELIMITER ;

CREATE TABLE `atencion_certificado` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `texto_final` mediumtext DEFAULT NULL,
  `uuid` char(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_atencion_certificado_delete` BEFORE DELETE ON `atencion_certificado` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Auditoría Legal. Certificados no eliminables.';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_certificado_insert` BEFORE INSERT ON `atencion_certificado` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Solo si cita está En Curso.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_certificado_update` BEFORE UPDATE ON `atencion_certificado` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    IF NOT (NEW.id_atencion <=> OLD.id_atencion) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite trasladar registros clinicos.'; END IF;
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Modificación denegada.'; END IF;
END
$$
DELIMITER ;

CREATE TABLE `atencion_medicamento` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_presentacion` int(11) DEFAULT NULL,
  `nombre_manual` varchar(255) DEFAULT NULL,
  `dosis` varchar(100) DEFAULT NULL,
  `frecuencia` varchar(100) DEFAULT NULL,
  `instrucciones` text DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_atencion_medicamento_delete` BEFORE DELETE ON `atencion_medicamento` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = OLD.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita no está En Curso.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_medicamento_insert` BEFORE INSERT ON `atencion_medicamento` FOR EACH ROW BEGIN
    DECLARE v_dups INT; DECLARE v_activo TINYINT; DECLARE v_est_mp VARCHAR(20); 
    DECLARE v_f_act TINYINT; DECLARE v_est_f VARCHAR(20);
    DECLARE v_estado_cita VARCHAR(20);
        
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita no está En Curso.'; END IF;
    IF NEW.fecha_inicio IS NOT NULL AND NEW.fecha_fin IS NOT NULL AND NEW.fecha_fin < NEW.fecha_inicio THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fecha fin < fecha inicio.'; 
    END IF;
    IF (NEW.id_presentacion IS NOT NULL AND TRIM(IFNULL(NEW.nombre_manual, '')) != '') OR
        (NEW.id_presentacion IS NULL AND TRIM(IFNULL(NEW.nombre_manual, '')) = '') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Ingrese catálogo o manual, no ambos.';
    END IF;
    IF NEW.id_presentacion IS NOT NULL THEN
        SELECT mp.activo, mp.estado, f.activo, f.estado INTO v_activo, v_est_mp, v_f_act, v_est_f 
         FROM medicamento_presentaciones mp JOIN farmacos f ON mp.id_farmaco = f.id 
         WHERE mp.id = NEW.id_presentacion;
        IF v_activo = 0 OR v_est_mp != 'aprobado' OR v_f_act = 0 OR v_est_f != 'aprobado' THEN 
             SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Medicamento inactivo/no aprobado.'; 
        END IF;
        SELECT COUNT(*) INTO v_dups FROM atencion_medicamento 
        WHERE id_atencion = NEW.id_atencion AND id_presentacion = NEW.id_presentacion;
        IF v_dups > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Medicamento duplicado.'; END IF;
    END IF;
    IF TRIM(IFNULL(NEW.nombre_manual, '')) != '' THEN
        SELECT COUNT(*) INTO v_dups FROM atencion_medicamento 
        WHERE id_atencion = NEW.id_atencion AND UPPER(TRIM(nombre_manual)) = UPPER(TRIM(NEW.nombre_manual));
        IF v_dups > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Medicamento duplicado.'; END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_medicamento_update` BEFORE UPDATE ON `atencion_medicamento` FOR EACH ROW BEGIN
    DECLARE v_dups INT; DECLARE v_activo TINYINT; DECLARE v_est_mp VARCHAR(20); 
    DECLARE v_f_act TINYINT; DECLARE v_est_f VARCHAR(20);
    DECLARE v_estado_cita VARCHAR(20);
        
    IF NOT (NEW.id_atencion <=> OLD.id_atencion) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite trasladar registros clinicos.'; END IF;
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita no está En Curso.'; END IF;
    IF NEW.fecha_inicio IS NOT NULL AND NEW.fecha_fin IS NOT NULL AND NEW.fecha_fin < NEW.fecha_inicio THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fecha fin < fecha inicio.'; 
    END IF;
    IF (NEW.id_presentacion IS NOT NULL AND TRIM(IFNULL(NEW.nombre_manual, '')) != '') OR
        (NEW.id_presentacion IS NULL AND TRIM(IFNULL(NEW.nombre_manual, '')) = '') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Ingrese catálogo o manual, no ambos.';
    END IF;
    IF NEW.id_presentacion IS NOT NULL AND NOT (NEW.id_presentacion <=> OLD.id_presentacion) THEN
        SELECT mp.activo, mp.estado, f.activo, f.estado INTO v_activo, v_est_mp, v_f_act, v_est_f 
         FROM medicamento_presentaciones mp JOIN farmacos f ON mp.id_farmaco = f.id 
         WHERE mp.id = NEW.id_presentacion;
        IF v_activo = 0 OR v_est_mp != 'aprobado' OR v_f_act = 0 OR v_est_f != 'aprobado' THEN 
             SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Medicamento inactivo/no aprobado.'; 
        END IF;
    END IF;
    IF NEW.id_presentacion IS NOT NULL THEN
        SELECT COUNT(*) INTO v_dups FROM atencion_medicamento 
        WHERE id_atencion = NEW.id_atencion AND id_presentacion = NEW.id_presentacion AND id != NEW.id;
        IF v_dups > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Medicamento duplicado.'; END IF;
    END IF;
    IF TRIM(IFNULL(NEW.nombre_manual, '')) != '' THEN
        SELECT COUNT(*) INTO v_dups FROM atencion_medicamento 
        WHERE id_atencion = NEW.id_atencion AND UPPER(TRIM(nombre_manual)) = UPPER(TRIM(NEW.nombre_manual)) AND id != NEW.id;
        IF v_dups > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Medicamento duplicado.'; END IF;
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `atencion_orden` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `texto_final` longtext DEFAULT NULL,
  `uuid` char(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_atencion_orden_delete` BEFORE DELETE ON `atencion_orden` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Auditoría Legal. Órdenes no eliminables.';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_orden_insert` BEFORE INSERT ON `atencion_orden` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Solo si cita está En Curso.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_orden_update` BEFORE UPDATE ON `atencion_orden` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    IF NOT (NEW.id_atencion <=> OLD.id_atencion) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite trasladar registros clinicos.'; END IF;
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Modificación denegada.'; END IF;
END
$$
DELIMITER ;

CREATE TABLE `atencion_receta` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `texto_final` mediumtext DEFAULT NULL,
  `receta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`receta_json`)),
  `uuid` char(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_atencion_receta_delete` BEFORE DELETE ON `atencion_receta` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Auditoría Legal. Recetas no eliminables.';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_receta_insert` BEFORE INSERT ON `atencion_receta` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Solo si cita está En Curso.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_receta_update` BEFORE UPDATE ON `atencion_receta` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    IF NOT (NEW.id_atencion <=> OLD.id_atencion) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite trasladar registros clinicos.'; END IF;
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Modificación denegada.'; END IF;
END
$$
DELIMITER ;

CREATE TABLE `atencion_tratamiento` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_tratamiento` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_atencion_tratamiento_delete` BEFORE DELETE ON `atencion_tratamiento` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = OLD.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita no está En Curso.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_tratamiento_insert` BEFORE INSERT ON `atencion_tratamiento` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita no está En Curso.'; END IF;
    IF (SELECT activo FROM tratamientos WHERE id = NEW.id_tratamiento) = 0 THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Tratamiento inactivo.'; 
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_atencion_tratamiento_update` BEFORE UPDATE ON `atencion_tratamiento` FOR EACH ROW BEGIN
    DECLARE v_estado_cita VARCHAR(20);
    IF NOT (NEW.id_atencion <=> OLD.id_atencion) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite trasladar registros clinicos.'; END IF;
    SELECT c.estado INTO v_estado_cita FROM citas c 
    JOIN atenciones_medicas am ON c.id = am.id_cita 
    WHERE am.id = NEW.id_atencion;
    IF v_estado_cita != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita no está En Curso.'; END IF;
    IF (SELECT activo FROM tratamientos WHERE id = NEW.id_tratamiento) = 0 THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Tratamiento inactivo.'; 
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `bloqueos_doctor` (
  `id` int(11) NOT NULL,
  `id_doctor` int(11) NOT NULL,
  `id_consultorio` int(11) DEFAULT NULL,
  `creado_por` int(11) NOT NULL,
  `inicio` datetime NOT NULL,
  `fin` datetime NOT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `validar_bloqueo_insert` BEFORE INSERT ON `bloqueos_doctor` FOR EACH ROW BEGIN
    DECLARE v_overlaps INT; DECLARE v_estado_rel VARCHAR(20);
    IF NEW.fin <= NEW.inicio THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fin <= Inicio.'; END IF;
    IF TIMESTAMPDIFF(DAY, NEW.inicio, NEW.fin) > 7 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Máximo 7 días.'; END IF;
    IF NEW.id_consultorio IS NOT NULL THEN
        SELECT estado INTO v_estado_rel FROM doctor_consultorio WHERE id_doctor = NEW.id_doctor AND id_consultorio = NEW.id_consultorio;
        IF v_estado_rel IS NULL OR v_estado_rel != 'Activo' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Relación inactiva.'; END IF;
    END IF;
    SELECT COUNT(*) INTO v_overlaps FROM bloqueos_doctor WHERE id_doctor = NEW.id_doctor AND (NEW.id_consultorio IS NULL OR id_consultorio IS NULL OR id_consultorio = NEW.id_consultorio) AND NEW.inicio < fin AND NEW.fin > inicio;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Bloqueo superpuesto.'; END IF;
    SELECT COUNT(*) INTO v_overlaps FROM citas WHERE id_doctor = NEW.id_doctor AND (NEW.id_consultorio IS NULL OR id_consultorio = NEW.id_consultorio) AND eliminado_en IS NULL AND estado NOT IN ('Cancelada', 'Ausente') AND NEW.inicio < fin AND NEW.fin > inicio;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Hay citas en este rango.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validar_bloqueo_update` BEFORE UPDATE ON `bloqueos_doctor` FOR EACH ROW BEGIN
    DECLARE v_overlaps INT; DECLARE v_estado_rel VARCHAR(20);
    IF NEW.inicio != OLD.inicio OR NEW.fin != OLD.fin OR NEW.id_doctor != OLD.id_doctor OR NOT (NEW.id_consultorio <=> OLD.id_consultorio) THEN
        IF NEW.fin <= NEW.inicio THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fin <= Inicio.'; END IF;
        IF TIMESTAMPDIFF(DAY, NEW.inicio, NEW.fin) > 7 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Máximo 7 días.'; END IF;
        IF NEW.id_consultorio IS NOT NULL THEN
            SELECT estado INTO v_estado_rel FROM doctor_consultorio WHERE id_doctor = NEW.id_doctor AND id_consultorio = NEW.id_consultorio;
            IF v_estado_rel IS NULL OR v_estado_rel != 'Activo' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Relación inactiva.'; END IF;
        END IF;
        SELECT COUNT(*) INTO v_overlaps FROM bloqueos_doctor WHERE id_doctor = NEW.id_doctor AND (NEW.id_consultorio IS NULL OR id_consultorio IS NULL OR id_consultorio = NEW.id_consultorio) AND id != NEW.id AND NEW.inicio < fin AND NEW.fin > inicio;
        IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Bloqueo superpuesto.'; END IF;
        SELECT COUNT(*) INTO v_overlaps FROM citas WHERE id_doctor = NEW.id_doctor AND (NEW.id_consultorio IS NULL OR id_consultorio IS NULL OR id_consultorio = NEW.id_consultorio) AND eliminado_en IS NULL AND estado NOT IN ('Cancelada', 'Ausente') AND NEW.inicio < fin AND NEW.fin > inicio;
        IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Hay citas en este rango.'; END IF;
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `citas` (
  `id` int(11) NOT NULL,
  `id_doctor` int(11) NOT NULL,
  `id_consultorio` int(11) NOT NULL,
  `id_paciente` int(11) NOT NULL,
  `id_cobertura_aplicada` int(11) DEFAULT NULL,
  `obra_social_snapshot` varchar(150) DEFAULT NULL,
  `plan_snapshot` varchar(100) DEFAULT NULL,
  `numero_afiliado_snapshot` varchar(50) DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `inicio` datetime NOT NULL,
  `fin` datetime NOT NULL,
  `estado` enum('Pendiente','Cancelada','Completada','Ausente','En Espera','En Curso') NOT NULL DEFAULT 'Pendiente',
  `motivo_cancelacion` varchar(255) DEFAULT NULL,
  `ruta_hoja_firmada` varchar(255) DEFAULT NULL COMMENT 'Escaneo físico subido con firmas de doctor y paciente',
  `hora_llegada` timestamp NULL DEFAULT NULL,
  `hora_atencion` timestamp NULL DEFAULT NULL,
  `hora_fin_real` timestamp NULL DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `recordatorio_enviado_fecha` timestamp NULL DEFAULT NULL,
  `eliminado_en` timestamp NULL DEFAULT NULL,
  `eliminado_por` int(11) DEFAULT NULL,
  `modificado_por` int(11) DEFAULT NULL,
  `ruta_hoja_generada` varchar(255) DEFAULT NULL COMMENT 'Documento PDF original generado por el sistema sin firmas'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER cita_ocupacion_insert AFTER INSERT ON citas FOR EACH ROW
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

CREATE TRIGGER cita_ocupacion_update AFTER UPDATE ON citas FOR EACH ROW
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

CREATE TRIGGER `trg_citas_audit_after_update` AFTER UPDATE ON `citas` FOR EACH ROW BEGIN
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
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_citas_prevent_hard_delete` BEFORE DELETE ON `citas` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Eliminación física denegada. Utilice soft-delete.';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validar_cita_insert` BEFORE INSERT ON `citas` FOR EACH ROW BEGIN
    DECLARE v_overlaps INT; DECLARE v_dia TINYINT UNSIGNED; DECLARE v_count INT; DECLARE v_duracion INT;
    DECLARE v_pac_cob INT; DECLARE v_cons_estado VARCHAR(20); DECLARE v_doc_estado VARCHAR(20);
    DECLARE v_os_snap VARCHAR(150); DECLARE v_plan_snap VARCHAR(100); DECLARE v_afil_snap VARCHAR(50);
    
    IF NEW.estado = 'En Espera' AND NEW.hora_llegada IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Falta hora de llegada.'; END IF;
    IF NEW.id_cobertura_aplicada IS NULL THEN SET NEW.obra_social_snapshot = NULL; SET NEW.plan_snapshot = NULL; SET NEW.numero_afiliado_snapshot = NULL; END IF;
    IF NEW.estado IN ('Completada', 'En Curso') THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita nueva no puede ser Completada o En Curso.'; 
    END IF;
    IF DATE(NEW.inicio) != DATE(NEW.fin) THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita no puede cruzar medianoche.'; 
    END IF;
        
    SET v_duracion = TIMESTAMPDIFF(MINUTE, NEW.inicio, NEW.fin);
    IF v_duracion <= 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fin <= Inicio.'; END IF;
    IF v_duracion < 15 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Duración mínima 15 mins.'; END IF;
    IF v_duracion > 480 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Duración máxima 8 hrs.'; END IF;
    
    IF (SELECT COUNT(*) FROM pacientes WHERE id = NEW.id_paciente AND estado_historial = 'Activo' AND eliminado_en IS NULL) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Paciente inactivo/fallecido.';
    END IF;
    
    SELECT estado INTO v_cons_estado FROM consultorios WHERE id = NEW.id_consultorio;
    IF v_cons_estado IN ('Mantenimiento', 'Inactivo') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Consultorio inhábil.'; END IF;
        
    SELECT COALESCE((SELECT estado FROM estados_consultorios WHERE id_consultorio = NEW.id_consultorio AND fecha = DATE(NEW.inicio) LIMIT 1), 'Disponible') INTO v_cons_estado;
    IF v_cons_estado IN ('Mantenimiento', 'Inactivo') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Consultorio cerrado.'; END IF;
    
    SELECT u.estado INTO v_doc_estado FROM doctores d JOIN usuarios u ON d.id_usuario = u.id WHERE d.id = NEW.id_doctor;
    IF v_doc_estado != 'Activo' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Doctor no activo.'; END IF;
    
    SELECT COUNT(*) INTO v_count FROM doctor_consultorio WHERE id_doctor = NEW.id_doctor AND id_consultorio = NEW.id_consultorio AND estado = 'Activo';
    IF v_count = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Doctor no activo en consultorio.'; END IF;
    
    IF NEW.id_cobertura_aplicada IS NOT NULL THEN
        SET v_pac_cob = NULL;
        SELECT pc.id_paciente INTO v_pac_cob FROM paciente_cobertura pc 
        JOIN obras_sociales os ON pc.id_obra_social = os.id 
        LEFT JOIN planes_obras po ON pc.id_plan = po.id 
        WHERE pc.id = NEW.id_cobertura_aplicada AND pc.activa = 1 AND os.activo = 1 AND (po.id IS NULL OR po.activo = 1) LIMIT 1;
        IF v_pac_cob IS NULL OR v_pac_cob != NEW.id_paciente THEN 
             SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cobertura inválida o inactiva.'; 
        END IF;
        SELECT os.nombre, po.nombre_plan, pc.numero_afiliado INTO v_os_snap, v_plan_snap, v_afil_snap 
        FROM paciente_cobertura pc JOIN obras_sociales os ON pc.id_obra_social = os.id 
        LEFT JOIN planes_obras po ON pc.id_plan = po.id WHERE pc.id = NEW.id_cobertura_aplicada LIMIT 1;
        SET NEW.obra_social_snapshot = v_os_snap; SET NEW.plan_snapshot = v_plan_snap; SET NEW.numero_afiliado_snapshot = v_afil_snap;
    END IF;
    
    SET v_dia = DAYOFWEEK(NEW.inicio) - 1; IF v_dia = 0 THEN SET v_dia = 7; END IF;
    SELECT COUNT(*) INTO v_count FROM horarios_doctores WHERE id_doctor = NEW.id_doctor AND id_consultorio = NEW.id_consultorio AND dia_semana = v_dia AND hora_inicio <= TIME(NEW.inicio) AND hora_fin >= TIME(NEW.fin);
    IF v_count = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fuera de horario del doctor.'; END IF;
    
    SELECT COUNT(*) INTO v_count FROM horarios_consultorios WHERE id_consultorio = NEW.id_consultorio AND dia_semana = v_dia AND hora_apertura <= TIME(NEW.inicio) AND hora_cierre >= TIME(NEW.fin);
    IF v_count = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fuera de horario del consultorio.'; END IF;
    
    SELECT COUNT(*) INTO v_overlaps FROM citas WHERE id_doctor = NEW.id_doctor AND eliminado_en IS NULL AND estado NOT IN ('Cancelada', 'Ausente') AND NEW.inicio < fin AND NEW.fin > inicio;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Superposición doctor.'; END IF;
    
    SELECT COUNT(*) INTO v_overlaps FROM citas WHERE id_consultorio = NEW.id_consultorio AND eliminado_en IS NULL AND estado NOT IN ('Cancelada', 'Ausente') AND NEW.inicio < fin AND NEW.fin > inicio;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Consultorio ocupado.'; END IF;
    
    SELECT COUNT(*) INTO v_overlaps FROM bloqueos_doctor WHERE id_doctor = NEW.id_doctor AND (id_consultorio IS NULL OR id_consultorio = NEW.id_consultorio) AND NEW.inicio < fin AND NEW.fin > inicio;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Bloqueo activo.'; END IF;
    
    SELECT COUNT(*) INTO v_overlaps FROM citas WHERE id_paciente = NEW.id_paciente AND eliminado_en IS NULL AND estado NOT IN ('Cancelada', 'Ausente') AND NEW.inicio < fin AND NEW.fin > inicio;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Paciente tiene otra cita.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validar_cita_update` BEFORE UPDATE ON `citas` FOR EACH ROW BEGIN
    DECLARE v_overlaps INT; DECLARE v_dia TINYINT UNSIGNED; DECLARE v_count INT; DECLARE v_duracion INT;
    DECLARE v_pac_cob INT; DECLARE v_cons_estado VARCHAR(20); DECLARE v_doc_estado VARCHAR(20);
    DECLARE v_os_snap VARCHAR(150); DECLARE v_plan_snap VARCHAR(100); DECLARE v_afil_snap VARCHAR(50);
    DECLARE v_atencion_exists INT;
    
    IF OLD.estado = 'Completada' AND (NOT (NEW.id_cobertura_aplicada <=> OLD.id_cobertura_aplicada) OR NOT (NEW.obra_social_snapshot <=> OLD.obra_social_snapshot) OR NOT (NEW.plan_snapshot <=> OLD.plan_snapshot) OR NOT (NEW.numero_afiliado_snapshot <=> OLD.numero_afiliado_snapshot) OR NOT (NEW.motivo <=> OLD.motivo) OR NOT (NEW.hora_llegada <=> OLD.hora_llegada) OR NOT (NEW.hora_atencion <=> OLD.hora_atencion) OR NOT (NEW.hora_fin_real <=> OLD.hora_fin_real) OR NOT (NEW.eliminado_en <=> OLD.eliminado_en) OR NOT (NEW.eliminado_por <=> OLD.eliminado_por)) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Historia clinica sellada.'; END IF;
    IF NEW.hora_atencion IS NOT NULL AND NEW.hora_llegada IS NOT NULL AND NEW.hora_atencion < NEW.hora_llegada THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Atención < Llegada.'; 
    END IF;
    IF NEW.hora_fin_real IS NOT NULL AND NEW.hora_atencion IS NOT NULL AND NEW.hora_fin_real < NEW.hora_atencion THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fin Real < Atención.'; 
    END IF;
    
    IF NEW.eliminado_en IS NOT NULL AND OLD.eliminado_en IS NULL AND NEW.estado NOT IN ('Cancelada', 'Ausente') THEN
        SET NEW.estado = 'Cancelada';
        SET NEW.motivo_cancelacion = 'Eliminación lógica.';
    END IF;
    
    IF OLD.estado IN ('Completada', 'Cancelada', 'Ausente') AND NEW.estado = OLD.estado THEN
        IF NOT (NEW.inicio <=> OLD.inicio) OR NOT (NEW.fin <=> OLD.fin) OR NOT (NEW.id_doctor <=> OLD.id_doctor) OR NOT (NEW.id_consultorio <=> OLD.id_consultorio) OR NOT (NEW.id_paciente <=> OLD.id_paciente) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita sellada, datos congelados.';
        END IF;
    END IF;
    
    IF OLD.estado = 'En Curso' AND NEW.estado = 'En Curso' AND (NEW.id_doctor != OLD.id_doctor OR NEW.id_paciente != OLD.id_paciente) THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: No cambiar doctor/paciente en proceso.'; 
    END IF;
    IF OLD.estado = 'Completada' AND NEW.estado != 'Completada' THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita Completada no se modifica.'; 
    END IF;
    IF OLD.estado IN ('Cancelada', 'Ausente') AND NEW.estado NOT IN ('Cancelada', 'Ausente') THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita Cancelada no se reactiva.'; 
    END IF;
        
    IF NEW.estado IN ('Cancelada', 'Ausente') THEN
        SELECT COUNT(*) INTO v_atencion_exists FROM atenciones_medicas WHERE id_cita = NEW.id;
        IF v_atencion_exists > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita con atención iniciada.'; END IF;
    END IF;
    
    IF NEW.estado = 'Completada' AND OLD.estado != 'Completada' THEN
        IF OLD.estado != 'En Curso' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Solo En Curso puede completarse.'; END IF;
        IF NEW.hora_fin_real IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Falta hora_fin_real.'; END IF;
        IF NEW.hora_atencion IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Falta hora_atencion.'; END IF;
        SELECT COUNT(*) INTO v_atencion_exists FROM atenciones_medicas WHERE id_cita = NEW.id;
        IF v_atencion_exists = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Sin atención médica.'; END IF;
    END IF;
        
    IF NEW.estado = 'En Curso' AND NEW.hora_atencion IS NULL THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Debe registrar hora_atencion.'; 
    END IF;
    IF NEW.estado = 'En Espera' AND NEW.hora_llegada IS NULL THEN 
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Debe registrar hora_llegada.'; 
    END IF;
    
    IF NEW.inicio != OLD.inicio OR NEW.fin != OLD.fin THEN
        IF DATE(NEW.inicio) != DATE(NEW.fin) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cita no puede cruzar medianoche.'; END IF;
        SET v_duracion = TIMESTAMPDIFF(MINUTE, NEW.inicio, NEW.fin);
        IF v_duracion <= 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fin <= Inicio.'; END IF;
        IF v_duracion < 15 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Duración mínima 15 mins.'; END IF;
        IF v_duracion > 480 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Duración máxima 8 hrs.'; END IF;
    END IF;
    
    IF NEW.id_paciente != OLD.id_paciente AND NEW.estado NOT IN ('Cancelada', 'Ausente') THEN
        IF (SELECT COUNT(*) FROM pacientes WHERE id = NEW.id_paciente AND estado_historial = 'Activo' AND eliminado_en IS NULL) = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Paciente inactivo/fallecido.';
        END IF;
    END IF;
    
    IF (NEW.id_consultorio != OLD.id_consultorio OR DATE(NEW.inicio) != DATE(OLD.inicio)) AND NEW.estado NOT IN ('Cancelada', 'Ausente') THEN
        SELECT estado INTO v_cons_estado FROM consultorios WHERE id = NEW.id_consultorio;
        IF v_cons_estado IN ('Mantenimiento', 'Inactivo') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Consultorio inhábil.'; END IF;
                
        SELECT COALESCE((SELECT estado FROM estados_consultorios WHERE id_consultorio = NEW.id_consultorio AND fecha = DATE(NEW.inicio) LIMIT 1), 'Disponible') INTO v_cons_estado;
        IF v_cons_estado IN ('Mantenimiento', 'Inactivo') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Consultorio cerrado.'; END IF;
    END IF;
    
    IF (NEW.id_doctor != OLD.id_doctor OR NEW.id_consultorio != OLD.id_consultorio) AND NEW.estado NOT IN ('Cancelada', 'Ausente') THEN
        SELECT u.estado INTO v_doc_estado FROM doctores d JOIN usuarios u ON d.id_usuario = u.id WHERE d.id = NEW.id_doctor;
        IF v_doc_estado != 'Activo' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Doctor inactivo.'; END IF;
                
        SELECT COUNT(*) INTO v_count FROM doctor_consultorio WHERE id_doctor = NEW.id_doctor AND id_consultorio = NEW.id_consultorio AND estado = 'Activo';
        IF v_count = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Relación inactiva.'; END IF;
    END IF;
    
    IF NOT (NEW.id_cobertura_aplicada <=> OLD.id_cobertura_aplicada) OR NEW.id_paciente != OLD.id_paciente THEN
        IF NEW.id_cobertura_aplicada IS NOT NULL THEN
            SET v_pac_cob = NULL;
            SELECT pc.id_paciente INTO v_pac_cob FROM paciente_cobertura pc 
            JOIN obras_sociales os ON pc.id_obra_social = os.id 
            LEFT JOIN planes_obras po ON pc.id_plan = po.id 
            WHERE pc.id = NEW.id_cobertura_aplicada AND pc.activa = 1 AND os.activo = 1 AND (po.id IS NULL OR po.activo = 1) LIMIT 1;
            IF v_pac_cob IS NULL OR v_pac_cob != NEW.id_paciente THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Cobertura inválida.'; END IF;
            IF OLD.estado != 'Completada' THEN
                SELECT os.nombre, po.nombre_plan, pc.numero_afiliado INTO v_os_snap, v_plan_snap, v_afil_snap 
                FROM paciente_cobertura pc JOIN obras_sociales os ON pc.id_obra_social = os.id 
                LEFT JOIN planes_obras po ON pc.id_plan = po.id WHERE pc.id = NEW.id_cobertura_aplicada LIMIT 1;
                SET NEW.obra_social_snapshot = v_os_snap; SET NEW.plan_snapshot = v_plan_snap; SET NEW.numero_afiliado_snapshot = v_afil_snap;
            END IF;
        ELSEIF NEW.id_cobertura_aplicada IS NULL AND OLD.estado != 'Completada' THEN
            SET NEW.obra_social_snapshot = NULL; SET NEW.plan_snapshot = NULL; SET NEW.numero_afiliado_snapshot = NULL;
        END IF;
    END IF;
    
    IF (NEW.inicio != OLD.inicio OR NEW.fin != OLD.fin OR NEW.id_doctor != OLD.id_doctor OR NEW.id_consultorio != OLD.id_consultorio OR NEW.id_paciente != OLD.id_paciente OR (OLD.estado IN ('Cancelada', 'Ausente') AND NEW.estado NOT IN ('Cancelada', 'Ausente'))) AND NEW.estado NOT IN ('Cancelada', 'Ausente') THEN
        SET v_dia = DAYOFWEEK(NEW.inicio) - 1; IF v_dia = 0 THEN SET v_dia = 7; END IF;
                
        SELECT COUNT(*) INTO v_count FROM horarios_doctores WHERE id_doctor = NEW.id_doctor AND id_consultorio = NEW.id_consultorio AND dia_semana = v_dia AND hora_inicio <= TIME(NEW.inicio) AND hora_fin >= TIME(NEW.fin);
        IF v_count = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fuera de horario doctor.'; END IF;
        SELECT COUNT(*) INTO v_count FROM horarios_consultorios WHERE id_consultorio = NEW.id_consultorio AND dia_semana = v_dia AND hora_apertura <= TIME(NEW.inicio) AND hora_cierre >= TIME(NEW.fin);
        IF v_count = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Fuera de horario consultorio.'; END IF;
        SELECT COUNT(*) INTO v_overlaps FROM citas WHERE id_doctor = NEW.id_doctor AND eliminado_en IS NULL AND estado NOT IN ('Cancelada', 'Ausente') AND id != NEW.id AND NEW.inicio < fin AND NEW.fin > inicio;
        IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Superposición doctor.'; END IF;
        SELECT COUNT(*) INTO v_overlaps FROM citas WHERE id_consultorio = NEW.id_consultorio AND eliminado_en IS NULL AND estado NOT IN ('Cancelada', 'Ausente') AND id != NEW.id AND NEW.inicio < fin AND NEW.fin > inicio;
        IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Consultorio ocupado.'; END IF;
        SELECT COUNT(*) INTO v_overlaps FROM bloqueos_doctor WHERE id_doctor = NEW.id_doctor AND (id_consultorio IS NULL OR id_consultorio = NEW.id_consultorio) AND NEW.inicio < fin AND NEW.fin > inicio;
        IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Bloqueo activo.'; END IF;
        SELECT COUNT(*) INTO v_overlaps FROM citas WHERE id_paciente = NEW.id_paciente AND eliminado_en IS NULL AND estado NOT IN ('Cancelada', 'Ausente') AND id != NEW.id AND NEW.inicio < fin AND NEW.fin > inicio;
        IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Paciente tiene otra cita.'; END IF;
    END IF;
END
$$
DELIMITER ;
CREATE TABLE `cita_medicamento` (
`id` int(11)
,`id_cita` int(11)
,`id_presentacion` int(11)
,`nombre_manual` varchar(255)
,`dosis` varchar(100)
,`frecuencia` varchar(100)
,`instrucciones` text
,`fecha_inicio` date
,`fecha_fin` date
);
CREATE TABLE `cita_tratamiento` (
`id` int(11)
,`id_cita` int(11)
,`id_tratamiento` int(11)
);

CREATE TABLE `condiciones_clinicas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `tipo` enum('alergia','enfermedad','antecedente','habito') NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `consultorios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `estado` enum('Disponible','Ocupado','Mantenimiento','Inactivo') DEFAULT 'Disponible',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `consultorio_tratamiento` (
  `id_consultorio` int(11) NOT NULL,
  `id_tratamiento` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `doctores` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `matricula_nacional` varchar(50) DEFAULT NULL,
  `matricula_provincial` varchar(50) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `firma_digital` varchar(255) DEFAULT NULL,
  `sexo` enum('M','F','Otro') NOT NULL DEFAULT 'Otro',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `eliminado_en` timestamp NULL DEFAULT NULL,
  `eliminado_por` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_rol_doctor` BEFORE INSERT ON `doctores` FOR EACH ROW BEGIN
    DECLARE v_rol VARCHAR(50);
    SELECT COALESCE((SELECT rol FROM usuarios WHERE id = NEW.id_usuario), '') INTO v_rol;
    IF v_rol != 'Doctor' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Usuario sin rol Doctor.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rol_doctor_update_perfil` BEFORE UPDATE ON `doctores` FOR EACH ROW BEGIN
    DECLARE v_rol VARCHAR(50);
    IF NEW.id_usuario != OLD.id_usuario THEN
        SELECT COALESCE((SELECT rol FROM usuarios WHERE id = NEW.id_usuario), '') INTO v_rol;
        IF v_rol != 'Doctor' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Nuevo usuario sin rol Doctor.'; END IF;
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `doctor_consultorio` (
  `id_doctor` int(11) NOT NULL,
  `id_consultorio` int(11) NOT NULL,
  `estado` enum('Activo','Inactivo') DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_doctor_consultorio_update` BEFORE UPDATE ON `doctor_consultorio` FOR EACH ROW BEGIN
    DECLARE v_futuras INT;
    IF NEW.estado = 'Inactivo' AND OLD.estado = 'Activo' THEN
        SELECT COUNT(*) INTO v_futuras FROM citas 
        WHERE id_doctor = NEW.id_doctor 
        AND id_consultorio = NEW.id_consultorio 
        AND inicio > NOW() 
        AND estado NOT IN ('Cancelada', 'Ausente');
        IF v_futuras > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Existen citas futuras activas. Reasigne los turnos antes de inactivar.'; END IF;
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `doctor_tratamiento` (
  `id_doctor` int(11) NOT NULL,
  `id_tratamiento` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `estados_consultorios` (
  `id` int(11) NOT NULL,
  `id_consultorio` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `estado` enum('Disponible','Ocupado','Mantenimiento','Inactivo') NOT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `validar_estado_consultorio_insert` BEFORE INSERT ON `estados_consultorios` FOR EACH ROW BEGIN
    DECLARE v_citas_activas INT;
    IF NEW.estado IN ('Mantenimiento', 'Inactivo') THEN
        SELECT COUNT(*) INTO v_citas_activas FROM citas 
        WHERE id_consultorio = NEW.id_consultorio 
        AND DATE(inicio) = NEW.fecha 
        AND estado NOT IN ('Cancelada', 'Ausente');
        IF v_citas_activas > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Hay citas activas en esa fecha.'; END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validar_estado_consultorio_update` BEFORE UPDATE ON `estados_consultorios` FOR EACH ROW BEGIN
    DECLARE v_citas_activas INT;
    IF NEW.estado IN ('Mantenimiento', 'Inactivo') THEN
        SELECT COUNT(*) INTO v_citas_activas FROM citas 
        WHERE id_consultorio = NEW.id_consultorio 
        AND DATE(inicio) = NEW.fecha 
        AND estado NOT IN ('Cancelada', 'Ausente');
        IF v_citas_activas > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Hay citas activas en esa fecha.'; END IF;
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `farmacos` (
  `id` int(11) NOT NULL,
  `nombre_generico` varchar(255) NOT NULL,
  `estado` enum('aprobado','suspendido','retirado') NOT NULL DEFAULT 'aprobado',
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `historial_cambios_citas` (
  `id` int(11) NOT NULL,
  `id_cita` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `usuario_modifico` varchar(150) DEFAULT NULL COMMENT 'Nombre completo AL MOMENTO del cambio (snapshot legal)',
  `rol_usuario` varchar(50) DEFAULT NULL COMMENT 'Rol AL MOMENTO del cambio (snapshot legal)',
  `campo_modificado` varchar(100) NOT NULL,
  `motivo_cambio` varchar(255) DEFAULT NULL COMMENT 'Motivo declarado. Obligatorio para origen=App.',
  `origen` enum('App','Trigger','Sistema') NOT NULL DEFAULT 'App' COMMENT 'Quién generó el registro',
  `hash_fila` char(64) DEFAULT NULL COMMENT 'SHA-256 de campos clave (detecta manipulación externa)',
  `hash_anterior` char(64) DEFAULT NULL COMMENT 'Hash del registro previo de la misma cita (cadena)',
  `valor_anterior` text DEFAULT NULL,
  `valor_nuevo` text DEFAULT NULL,
  `fecha_cambio` datetime NOT NULL DEFAULT current_timestamp(),
  `ip_usuario` varchar(45) DEFAULT 'Desconocida',
  `navegador` varchar(255) DEFAULT NULL COMMENT 'User-Agent completo (evidencia forense)',
  `id_sesion` varchar(64) DEFAULT NULL COMMENT 'ID de sesión PHP (correlaciona con otros logs)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER historial_calcular_hash BEFORE INSERT ON historial_cambios_citas FOR EACH ROW
BEGIN
    SET NEW.id_sesion = NULL;
    SET NEW.hash_fila = SHA2(JSON_ARRAY(NEW.id_cita,NEW.id_usuario,NEW.usuario_modifico,NEW.rol_usuario,NEW.campo_modificado,NEW.motivo_cambio,NEW.origen,NEW.valor_anterior,NEW.valor_nuevo,NEW.fecha_cambio,NEW.ip_usuario,NEW.navegador,NEW.hash_anterior),256);
END
$$

CREATE TRIGGER `trg_historial_no_delete` BEFORE DELETE ON `historial_cambios_citas` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'AUDITORÍA CLÍNICA: registro inmutable (Ley 26.529). Prohibido eliminar.';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_historial_no_update` BEFORE UPDATE ON `historial_cambios_citas` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Auditoria inmutable: modificacion prohibida.';
END
$$
DELIMITER ;

CREATE TABLE `horarios_consultorios` (
  `id` int(11) NOT NULL,
  `id_consultorio` int(11) NOT NULL,
  `dia_semana` tinyint(3) UNSIGNED NOT NULL,
  `hora_apertura` time NOT NULL,
  `hora_cierre` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `validar_horario_consultorio_insert` BEFORE INSERT ON `horarios_consultorios` FOR EACH ROW BEGIN
    DECLARE v_overlaps INT;
    IF NEW.hora_apertura >= NEW.hora_cierre THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Apertura >= Cierre.'; END IF;
    IF ((TIME_TO_SEC(NEW.hora_cierre) - TIME_TO_SEC(NEW.hora_apertura)) / 60) < 30 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Mínimo 30 min.'; END IF;
    IF TIMESTAMPDIFF(MINUTE, NEW.hora_apertura, NEW.hora_cierre) > 1080 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: Duración máxima 18 hrs.';
    END IF;
    SELECT COUNT(*) INTO v_overlaps FROM horarios_consultorios 
    WHERE id_consultorio = NEW.id_consultorio 
    AND dia_semana = NEW.dia_semana 
    AND NEW.hora_apertura < hora_cierre 
    AND NEW.hora_cierre > hora_apertura;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Superposición de horarios.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validar_horario_consultorio_update` BEFORE UPDATE ON `horarios_consultorios` FOR EACH ROW BEGIN
    DECLARE v_overlaps INT; DECLARE v_orphans INT;
    IF NEW.hora_apertura >= NEW.hora_cierre THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Apertura >= Cierre.'; END IF;
    IF ((TIME_TO_SEC(NEW.hora_cierre) - TIME_TO_SEC(NEW.hora_apertura)) / 60) < 30 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Mínimo 30 min.'; END IF;
    IF TIMESTAMPDIFF(MINUTE, NEW.hora_apertura, NEW.hora_cierre) > 1080 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: Duración máxima 18 hrs.';
    END IF;
    SELECT COUNT(*) INTO v_overlaps FROM horarios_consultorios 
    WHERE id_consultorio = NEW.id_consultorio 
    AND dia_semana = NEW.dia_semana 
    AND id != NEW.id 
    AND NEW.hora_apertura < hora_cierre 
    AND NEW.hora_cierre > hora_apertura;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Superposición de horarios.'; END IF;
    
    SELECT COUNT(*) INTO v_orphans FROM horarios_doctores 
    WHERE id_consultorio = NEW.id_consultorio 
    AND dia_semana = NEW.dia_semana 
    AND (hora_inicio < NEW.hora_apertura OR hora_fin > NEW.hora_cierre);
    IF v_orphans > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: La modificación deja horarios de doctores fuera del rango.'; END IF;
END
$$
DELIMITER ;

CREATE TABLE `horarios_doctores` (
  `id` int(11) NOT NULL,
  `id_doctor` int(11) NOT NULL,
  `id_consultorio` int(11) NOT NULL,
  `dia_semana` tinyint(3) UNSIGNED NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `validar_horario_doctor_before_insert` BEFORE INSERT ON `horarios_doctores` FOR EACH ROW BEGIN
    DECLARE v_count INT; DECLARE v_overlaps INT;
    IF NEW.hora_inicio >= NEW.hora_fin THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Inicio >= Fin.'; END IF;
    IF ((TIME_TO_SEC(NEW.hora_fin) - TIME_TO_SEC(NEW.hora_inicio)) / 60) < 15 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Mínimo 15 min.'; END IF;
    SELECT COUNT(*) INTO v_overlaps FROM horarios_doctores 
    WHERE id_doctor = NEW.id_doctor 
    AND dia_semana = NEW.dia_semana 
    AND NEW.hora_inicio < hora_fin 
    AND NEW.hora_fin > hora_inicio;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Superposición de horarios del doctor.'; END IF;
    
    SELECT COUNT(*) INTO v_count FROM horarios_consultorios 
    WHERE id_consultorio = NEW.id_consultorio 
    AND dia_semana = NEW.dia_semana 
    AND NEW.hora_inicio >= hora_apertura 
    AND NEW.hora_fin <= hora_cierre;
    IF v_count = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Excede horario del consultorio.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validar_horario_doctor_before_update` BEFORE UPDATE ON `horarios_doctores` FOR EACH ROW BEGIN
    DECLARE v_count INT; DECLARE v_overlaps INT;
    IF NEW.hora_inicio >= NEW.hora_fin THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Inicio >= Fin.'; END IF;
    IF ((TIME_TO_SEC(NEW.hora_fin) - TIME_TO_SEC(NEW.hora_inicio)) / 60) < 15 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Mínimo 15 min.'; END IF;
    SELECT COUNT(*) INTO v_overlaps FROM horarios_doctores 
    WHERE id_doctor = NEW.id_doctor 
    AND dia_semana = NEW.dia_semana 
    AND id != NEW.id 
    AND NEW.hora_inicio < hora_fin 
    AND NEW.hora_fin > hora_inicio;
    IF v_overlaps > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Superposición de horarios del doctor.'; END IF;
    
    SELECT COUNT(*) INTO v_count FROM horarios_consultorios 
    WHERE id_consultorio = NEW.id_consultorio 
    AND dia_semana = NEW.dia_semana 
    AND NEW.hora_inicio >= hora_apertura 
    AND NEW.hora_fin <= hora_cierre;
    IF v_count = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Excede horario del consultorio.'; END IF;
END
$$
DELIMITER ;

CREATE TABLE `inicio` (
  `id` tinyint(4) NOT NULL DEFAULT 1,
  `intro` text NOT NULL,
  `horaE` time NOT NULL,
  `horaS` time NOT NULL,
  `direccion` text NOT NULL,
  `telefono` text NOT NULL,
  `cuit` varchar(20) DEFAULT NULL,
  `correo` text NOT NULL,
  `logo` text NOT NULL,
  `favicon` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `medicamento_presentaciones` (
  `id` int(11) NOT NULL,
  `id_farmaco` int(11) NOT NULL,
  `presentacion` varchar(255) NOT NULL,
  `es_cronico` tinyint(1) NOT NULL DEFAULT 0,
  `observaciones` text DEFAULT NULL,
  `estado` enum('aprobado','suspendido','retirado') NOT NULL DEFAULT 'aprobado',
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `obras_sociales` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `sigla` varchar(20) DEFAULT NULL,
  `tipo` enum('obra_social','prepaga','particular') NOT NULL DEFAULT 'obra_social',
  `cuit` varchar(20) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pacientes` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `tipo_documento` enum('DNI','Pasaporte','Cédula','Otro') NOT NULL DEFAULT 'DNI',
  `numero_documento` varchar(50) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `sexo` enum('M','F','Otro') NOT NULL DEFAULT 'Otro',
  `estado_historial` enum('Activo','Inactivo','Fallecido') DEFAULT 'Activo',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `eliminado_en` timestamp NULL DEFAULT NULL,
  `eliminado_por` int(11) DEFAULT NULL,
  `documento_activo` varchar(50) GENERATED ALWAYS AS (if(`eliminado_en` is null,`numero_documento`,NULL)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_rol_paciente` BEFORE INSERT ON `pacientes` FOR EACH ROW BEGIN
    DECLARE v_rol VARCHAR(50);
    IF NEW.id_usuario IS NOT NULL THEN
        SELECT COALESCE((SELECT rol FROM usuarios WHERE id = NEW.id_usuario), '') INTO v_rol;
        IF v_rol != 'Paciente' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Usuario sin rol Paciente.'; END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rol_paciente_update_perfil` BEFORE UPDATE ON `pacientes` FOR EACH ROW BEGIN
    DECLARE v_rol VARCHAR(50);
    IF OLD.id_usuario IS NOT NULL AND NEW.id_usuario IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: No se puede desvincular usuario.';
    END IF;
    IF NEW.id_usuario IS NOT NULL AND NEW.id_usuario != OLD.id_usuario THEN
        SELECT COALESCE((SELECT rol FROM usuarios WHERE id = NEW.id_usuario), '') INTO v_rol;
        IF v_rol != 'Paciente' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Nuevo usuario sin rol Paciente.'; END IF;
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `paciente_cobertura` (
  `id` int(11) NOT NULL,
  `id_paciente` int(11) NOT NULL,
  `id_obra_social` int(11) NOT NULL,
  `id_plan` int(11) DEFAULT NULL,
  `numero_afiliado` varchar(50) DEFAULT NULL,
  `activa` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_cobertura_activa` BEFORE INSERT ON `paciente_cobertura` FOR EACH ROW BEGIN
    DECLARE v_os_activa TINYINT; DECLARE v_plan_activo TINYINT;
    SELECT IFNULL(activo, 0) INTO v_os_activa FROM obras_sociales WHERE id = NEW.id_obra_social;
    IF COALESCE(v_os_activa, 0) = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: O.S. inactiva.'; END IF;
    IF NEW.id_plan IS NOT NULL THEN
        SELECT IFNULL(activo, 0) INTO v_plan_activo FROM planes_obras WHERE id = NEW.id_plan AND id_obra_social = NEW.id_obra_social;
        IF COALESCE(v_plan_activo, 0) = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Plan inactivo o no pertenece a la O.S.'; END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_cobertura_activa_update` BEFORE UPDATE ON `paciente_cobertura` FOR EACH ROW BEGIN
    DECLARE v_os_activa TINYINT; DECLARE v_plan_activo TINYINT;
    IF NEW.id_obra_social != OLD.id_obra_social THEN
        SELECT IFNULL(activo, 0) INTO v_os_activa FROM obras_sociales WHERE id = NEW.id_obra_social;
        IF COALESCE(v_os_activa, 0) = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: O.S. inactiva.'; END IF;
    END IF;
    IF NEW.id_plan IS NOT NULL AND (NEW.id_plan != IFNULL(OLD.id_plan, 0) OR NEW.id_obra_social != OLD.id_obra_social) THEN
        SELECT IFNULL(activo, 0) INTO v_plan_activo FROM planes_obras WHERE id = NEW.id_plan AND id_obra_social = NEW.id_obra_social;
        IF COALESCE(v_plan_activo, 0) = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Plan inactivo o no pertenece a la O.S.'; END IF;
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `paciente_condicion` (
  `id_paciente` int(11) NOT NULL,
  `id_condicion` int(11) NOT NULL,
  `verificado_por` int(11) DEFAULT NULL,
  `fecha_verificacion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `planes_obras` (
  `id` int(11) NOT NULL,
  `id_obra_social` int(11) NOT NULL,
  `nombre_plan` varchar(100) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plantillas_correo` (
  `id` int(11) NOT NULL,
  `identificador` varchar(50) NOT NULL,
  `asunto` varchar(255) NOT NULL,
  `cuerpo_html` text NOT NULL,
  `tiempo_envio_horas` int(11) NOT NULL DEFAULT 24,
  `descripcion` varchar(255) DEFAULT NULL,
  `ultima_modificacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plantillas_documentos` (
  `id` int(11) NOT NULL,
  `tipo` enum('receta','certificado','orden','hoja_servicio') NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `contenido` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reportes_anuales` (
  `id` int(11) NOT NULL,
  `anio` smallint(5) UNSIGNED NOT NULL,
  `id_consultorio` int(11) NOT NULL,
  `citas_completadas` int(11) DEFAULT 0,
  `citas_canceladas` int(11) DEFAULT 0,
  `total_citas` int(11) DEFAULT 0,
  `promedio_mensual_citas` decimal(10,2) DEFAULT 0.00,
  `generado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reportes_mensuales` (
  `id` int(11) NOT NULL,
  `anio` smallint(5) UNSIGNED NOT NULL,
  `mes` tinyint(3) UNSIGNED NOT NULL,
  `id_consultorio` int(11) NOT NULL,
  `citas_completadas` int(11) DEFAULT 0,
  `citas_canceladas` int(11) DEFAULT 0,
  `total_citas` int(11) DEFAULT 0,
  `pacientes_nuevos` int(11) DEFAULT 0,
  `pacientes_recurrentes` int(11) DEFAULT 0,
  `generado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `secretarios` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_consultorio` int(11) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `eliminado_en` timestamp NULL DEFAULT NULL,
  `eliminado_por` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_rol_secretario` BEFORE INSERT ON `secretarios` FOR EACH ROW BEGIN
    DECLARE v_rol VARCHAR(50);
    SELECT COALESCE((SELECT rol FROM usuarios WHERE id = NEW.id_usuario), '') INTO v_rol;
    IF v_rol != 'Secretario' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Usuario sin rol Secretario.'; END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rol_secretario_update_perfil` BEFORE UPDATE ON `secretarios` FOR EACH ROW BEGIN
    DECLARE v_rol VARCHAR(50);
    IF NEW.id_usuario != OLD.id_usuario THEN
        SELECT COALESCE((SELECT rol FROM usuarios WHERE id = NEW.id_usuario), '') INTO v_rol;
        IF v_rol != 'Secretario' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Nuevo usuario sin rol Secretario.'; END IF;
    END IF;
END
$$
DELIMITER ;

CREATE TABLE `sugerencias_cambios_paciente` (
  `id` int(11) NOT NULL,
  `id_paciente` int(11) NOT NULL,
  `revisado_por` int(11) DEFAULT NULL,
  `campo` enum('alergia','enfermedad','antecedente','habito') NOT NULL,
  `sugerencia_texto` text NOT NULL,
  `fecha_sugerencia` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado` enum('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
  `fecha_revision` datetime DEFAULT NULL,
  `notas_revision` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_sugerencias_update` BEFORE UPDATE ON `sugerencias_cambios_paciente` FOR EACH ROW BEGIN
    IF OLD.estado IN ('aprobada', 'rechazada') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Ticket ya cerrado.'; END IF;
    IF NEW.estado != 'pendiente' AND NEW.revisado_por IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Se requiere ID doctor.'; END IF;
END
$$
DELIMITER ;

CREATE TABLE `tratamientos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `duracion_minutos` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `usuario` varchar(100) NOT NULL,
  `clave` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `rol` enum('Administrador','Secretario','Doctor','Paciente') NOT NULL,
  `estado` enum('Activo','Inactivo','Bloqueado') DEFAULT 'Activo',
  `ultimo_acceso` datetime DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `eliminado_en` timestamp NULL DEFAULT NULL,
  `eliminado_por` int(11) DEFAULT NULL,
  `usuario_activo` varchar(100) GENERATED ALWAYS AS (if(`eliminado_en` is null,`usuario`,NULL)) STORED,
  `email_activo` varchar(255) GENERATED ALWAYS AS (if(`eliminado_en` is null,`email`,NULL)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER $$
CREATE TRIGGER `trg_rol_admin_update_usuario` BEFORE UPDATE ON `usuarios` FOR EACH ROW BEGIN
    DECLARE v_count INT;
    IF NEW.rol != OLD.rol AND OLD.rol = 'Administrador' THEN
        SELECT COUNT(*) INTO v_count FROM administradores WHERE id_usuario = OLD.id AND eliminado_en IS NULL;
        IF v_count > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Administrador activo.'; END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rol_doctor_update_usuario` BEFORE UPDATE ON `usuarios` FOR EACH ROW BEGIN
    DECLARE v_count INT;
    IF NEW.rol != OLD.rol AND OLD.rol = 'Doctor' THEN
        SELECT COUNT(*) INTO v_count FROM doctores WHERE id_usuario = OLD.id AND eliminado_en IS NULL;
        IF v_count > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Doctor activo.'; END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rol_paciente_update_usuario` BEFORE UPDATE ON `usuarios` FOR EACH ROW BEGIN
    DECLARE v_count INT;
    IF NEW.rol != OLD.rol AND OLD.rol = 'Paciente' THEN
        SELECT COUNT(*) INTO v_count FROM pacientes WHERE id_usuario = OLD.id AND eliminado_en IS NULL;
        IF v_count > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Paciente activo.'; END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rol_secretario_update_usuario` BEFORE UPDATE ON `usuarios` FOR EACH ROW BEGIN
    DECLARE v_count INT;
    IF NEW.rol != OLD.rol AND OLD.rol = 'Secretario' THEN
        SELECT COUNT(*) INTO v_count FROM secretarios WHERE id_usuario = OLD.id AND eliminado_en IS NULL;
        IF v_count > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Secretario activo.'; END IF;
    END IF;
END
$$
DELIMITER ;
CREATE TABLE `v_historial_clinico_citas` (
`id` int(11)
,`id_cita` int(11)
,`fecha_cambio` datetime
,`usuario_modifico` varchar(150)
,`rol_usuario` varchar(50)
,`id_usuario` int(11)
,`campo_modificado` varchar(100)
,`motivo_cambio` varchar(255)
,`valor_anterior` text
,`valor_nuevo` text
,`origen` enum('App','Trigger','Sistema')
,`hash_fila` char(64)
,`hash_anterior` char(64)
,`ip_usuario` varchar(45)
,`navegador` varchar(255)
,`id_sesion` varchar(64)
,`cita_inicio` datetime
,`cita_fin` datetime
,`cita_estado_actual` enum('Pendiente','Cancelada','Completada','Ausente','En Espera','En Curso')
,`cita_motivo` varchar(255)
,`id_paciente` int(11)
,`paciente_apellido` varchar(100)
,`paciente_nombre` varchar(100)
,`paciente_documento` varchar(50)
,`id_doctor` int(11)
,`doctor_apellido` varchar(100)
,`doctor_nombre` varchar(100)
,`id_consultorio` int(11)
,`consultorio` varchar(150)
);


ALTER TABLE `administradores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_admin_usuario` (`id_usuario`);

ALTER TABLE `atenciones_anexos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_anexo_atencion` (`id_atencion`),
  ADD KEY `id_doctor` (`id_doctor`);

ALTER TABLE `atenciones_medicas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_atencion_cita` (`id_cita`);

ALTER TABLE `atencion_certificado`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_cert_uuid` (`uuid`),
  ADD KEY `idx_cert_atencion` (`id_atencion`);

ALTER TABLE `atencion_medicamento`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_amed_atencion` (`id_atencion`),
  ADD KEY `idx_amed_presentacion` (`id_presentacion`);

ALTER TABLE `atencion_orden`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_orden_uuid` (`uuid`),
  ADD KEY `idx_orden_atencion` (`id_atencion`);

ALTER TABLE `atencion_receta`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_receta_uuid` (`uuid`),
  ADD KEY `idx_receta_atencion` (`id_atencion`);

ALTER TABLE `atencion_tratamiento`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_atrat_unico` (`id_atencion`,`id_tratamiento`),
  ADD KEY `idx_atrat_atencion` (`id_atencion`),
  ADD KEY `idx_atrat_tratamiento` (`id_tratamiento`);

ALTER TABLE `bloqueos_doctor`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bloqueo_doctor_fecha` (`id_doctor`,`inicio`,`fin`),
  ADD KEY `idx_bloqueo_creado_por` (`creado_por`),
  ADD KEY `id_consultorio` (`id_consultorio`);

ALTER TABLE `citas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_agenda_doctor_fecha` (`id_doctor`,`inicio`),
  ADD KEY `idx_agenda_consultorio_fecha` (`id_consultorio`,`inicio`),
  ADD KEY `idx_efi_tiempos` (`hora_llegada`,`hora_atencion`,`hora_fin_real`),
  ADD KEY `idx_cita_estado` (`estado`),
  ADD KEY `idx_cita_paciente` (`id_paciente`),
  ADD KEY `idx_cita_inicio` (`inicio`),
  ADD KEY `idx_cita_cobertura` (`id_cobertura_aplicada`),
  ADD KEY `idx_reportes_consultorio_fecha` (`id_consultorio`,`inicio`,`estado`),
  ADD KEY `id_doctor` (`id_doctor`,`id_consultorio`);

ALTER TABLE `condiciones_clinicas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_condicion_nombre` (`nombre`);

ALTER TABLE `consultorios`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `consultorio_tratamiento`
  ADD PRIMARY KEY (`id_consultorio`,`id_tratamiento`),
  ADD KEY `idx_ct_tratamiento` (`id_tratamiento`);

ALTER TABLE `doctores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_doc_usuario` (`id_usuario`);

ALTER TABLE `doctor_consultorio`
  ADD PRIMARY KEY (`id_doctor`,`id_consultorio`),
  ADD KEY `id_consultorio` (`id_consultorio`);

ALTER TABLE `doctor_tratamiento`
  ADD PRIMARY KEY (`id_doctor`,`id_tratamiento`),
  ADD KEY `idx_dt_tratamiento` (`id_tratamiento`);

ALTER TABLE `estados_consultorios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_estado_cons_fecha` (`id_consultorio`,`fecha`),
  ADD KEY `idx_ec_usuario` (`id_usuario`);

ALTER TABLE `farmacos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_farmaco_nombre` (`nombre_generico`);

ALTER TABLE `historial_cambios_citas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_historial_cita` (`id_cita`,`fecha_cambio`),
  ADD KEY `idx_historial_usuario` (`id_usuario`),
  ADD KEY `idx_log_usuario` (`id_usuario`,`fecha_cambio`),
  ADD KEY `idx_log_campo` (`campo_modificado`),
  ADD KEY `idx_log_origen` (`origen`),
  ADD KEY `idx_log_fecha` (`fecha_cambio`);

ALTER TABLE `horarios_consultorios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_hc_unico` (`id_consultorio`,`dia_semana`,`hora_apertura`,`hora_cierre`);

ALTER TABLE `horarios_doctores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_hd_exacto` (`id_doctor`,`id_consultorio`,`dia_semana`,`hora_inicio`,`hora_fin`),
  ADD KEY `idx_hd_consultorio` (`id_consultorio`),
  ADD KEY `idx_hd_doctor_dia` (`id_doctor`,`dia_semana`);

ALTER TABLE `inicio`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `medicamento_presentaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mp_farmaco` (`id_farmaco`);

ALTER TABLE `obras_sociales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_os_nombre` (`nombre`);

ALTER TABLE `pacientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_paciente_usuario` (`id_usuario`),
  ADD UNIQUE KEY `idx_documento_activo_unico` (`tipo_documento`,`documento_activo`),
  ADD KEY `idx_paciente_apellido` (`apellido`),
  ADD KEY `idx_paciente_nombre` (`nombre`),
  ADD KEY `idx_paciente_fecha_nacimiento` (`fecha_nacimiento`);

ALTER TABLE `paciente_cobertura`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_pc_paciente_obra` (`id_paciente`,`id_obra_social`,`id_plan`),
  ADD KEY `idx_pc_paciente` (`id_paciente`),
  ADD KEY `idx_pc_obra_social` (`id_obra_social`),
  ADD KEY `id_plan` (`id_plan`);

ALTER TABLE `paciente_condicion`
  ADD PRIMARY KEY (`id_paciente`,`id_condicion`),
  ADD KEY `idx_condicion` (`id_condicion`),
  ADD KEY `verificado_por` (`verificado_por`);

ALTER TABLE `planes_obras`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_plan_os_nombre` (`id_obra_social`,`nombre_plan`);

ALTER TABLE `plantillas_correo`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_plantilla_id` (`identificador`);

ALTER TABLE `plantillas_documentos`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `reportes_anuales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reporte_anual_unico` (`anio`,`id_consultorio`),
  ADD KEY `idx_reporte_anual_fecha` (`anio`),
  ADD KEY `id_consultorio` (`id_consultorio`);

ALTER TABLE `reportes_mensuales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reporte_mensual_unico` (`anio`,`mes`,`id_consultorio`),
  ADD KEY `idx_reporte_mensual_fecha` (`anio`,`mes`),
  ADD KEY `id_consultorio` (`id_consultorio`);

ALTER TABLE `secretarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_sec_usuario` (`id_usuario`),
  ADD KEY `id_consultorio` (`id_consultorio`);

ALTER TABLE `sugerencias_cambios_paciente`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sugerencia_estado` (`estado`),
  ADD KEY `id_paciente` (`id_paciente`),
  ADD KEY `revisado_por` (`revisado_por`);

ALTER TABLE `tratamientos`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_usuario_activo_unico` (`usuario_activo`),
  ADD UNIQUE KEY `idx_email_activo_unico` (`email_activo`),
  ADD KEY `idx_usuario_simple` (`usuario`),
  ADD KEY `idx_email_simple` (`email`);


ALTER TABLE `administradores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `atenciones_anexos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `atenciones_medicas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `atencion_certificado`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `atencion_medicamento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `atencion_orden`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `atencion_receta`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `atencion_tratamiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `bloqueos_doctor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `citas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `condiciones_clinicas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `consultorios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `doctores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `estados_consultorios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `farmacos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `historial_cambios_citas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `horarios_consultorios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `horarios_doctores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `medicamento_presentaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `obras_sociales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pacientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `paciente_cobertura`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `planes_obras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `plantillas_correo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `plantillas_documentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `reportes_anuales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `reportes_mensuales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `secretarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `sugerencias_cambios_paciente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tratamientos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
DROP TABLE IF EXISTS `cita_medicamento`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `cita_medicamento`  AS SELECT `amed`.`id` AS `id`, `am`.`id_cita` AS `id_cita`, `amed`.`id_presentacion` AS `id_presentacion`, `amed`.`nombre_manual` AS `nombre_manual`, `amed`.`dosis` AS `dosis`, `amed`.`frecuencia` AS `frecuencia`, `amed`.`instrucciones` AS `instrucciones`, `amed`.`fecha_inicio` AS `fecha_inicio`, `amed`.`fecha_fin` AS `fecha_fin` FROM (`atencion_medicamento` `amed` join `atenciones_medicas` `am` on(`amed`.`id_atencion` = `am`.`id`)) ;
DROP TABLE IF EXISTS `cita_tratamiento`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `cita_tratamiento`  AS SELECT `atrat`.`id` AS `id`, `am`.`id_cita` AS `id_cita`, `atrat`.`id_tratamiento` AS `id_tratamiento` FROM (`atencion_tratamiento` `atrat` join `atenciones_medicas` `am` on(`atrat`.`id_atencion` = `am`.`id`)) ;
DROP TABLE IF EXISTS `v_historial_clinico_citas`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `v_historial_clinico_citas`  AS SELECT `h`.`id` AS `id`, `h`.`id_cita` AS `id_cita`, `h`.`fecha_cambio` AS `fecha_cambio`, `h`.`usuario_modifico` AS `usuario_modifico`, `h`.`rol_usuario` AS `rol_usuario`, `h`.`id_usuario` AS `id_usuario`, `h`.`campo_modificado` AS `campo_modificado`, `h`.`motivo_cambio` AS `motivo_cambio`, `h`.`valor_anterior` AS `valor_anterior`, `h`.`valor_nuevo` AS `valor_nuevo`, `h`.`origen` AS `origen`, `h`.`hash_fila` AS `hash_fila`, `h`.`hash_anterior` AS `hash_anterior`, `h`.`ip_usuario` AS `ip_usuario`, `h`.`navegador` AS `navegador`, `h`.`id_sesion` AS `id_sesion`, `c`.`inicio` AS `cita_inicio`, `c`.`fin` AS `cita_fin`, `c`.`estado` AS `cita_estado_actual`, `c`.`motivo` AS `cita_motivo`, `p`.`id` AS `id_paciente`, `p`.`apellido` AS `paciente_apellido`, `p`.`nombre` AS `paciente_nombre`, `p`.`numero_documento` AS `paciente_documento`, `d`.`id` AS `id_doctor`, `d`.`apellido` AS `doctor_apellido`, `d`.`nombre` AS `doctor_nombre`, `cons`.`id` AS `id_consultorio`, `cons`.`nombre` AS `consultorio` FROM ((((`historial_cambios_citas` `h` left join `citas` `c` on(`c`.`id` = `h`.`id_cita`)) left join `pacientes` `p` on(`p`.`id` = `c`.`id_paciente`)) left join `doctores` `d` on(`d`.`id` = `c`.`id_doctor`)) left join `consultorios` `cons` on(`cons`.`id` = `c`.`id_consultorio`)) ;


ALTER TABLE `administradores`
  ADD CONSTRAINT `administradores_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`);

ALTER TABLE `atenciones_anexos`
  ADD CONSTRAINT `atenciones_anexos_ibfk_1` FOREIGN KEY (`id_atencion`) REFERENCES `atenciones_medicas` (`id`),
  ADD CONSTRAINT `atenciones_anexos_ibfk_2` FOREIGN KEY (`id_doctor`) REFERENCES `doctores` (`id`);

ALTER TABLE `atenciones_medicas`
  ADD CONSTRAINT `atenciones_medicas_ibfk_1` FOREIGN KEY (`id_cita`) REFERENCES `citas` (`id`);

ALTER TABLE `atencion_certificado`
  ADD CONSTRAINT `atencion_certificado_ibfk_1` FOREIGN KEY (`id_atencion`) REFERENCES `atenciones_medicas` (`id`);

ALTER TABLE `atencion_medicamento`
  ADD CONSTRAINT `atencion_medicamento_ibfk_1` FOREIGN KEY (`id_atencion`) REFERENCES `atenciones_medicas` (`id`),
  ADD CONSTRAINT `atencion_medicamento_ibfk_2` FOREIGN KEY (`id_presentacion`) REFERENCES `medicamento_presentaciones` (`id`);

ALTER TABLE `atencion_orden`
  ADD CONSTRAINT `atencion_orden_ibfk_1` FOREIGN KEY (`id_atencion`) REFERENCES `atenciones_medicas` (`id`);

ALTER TABLE `atencion_receta`
  ADD CONSTRAINT `atencion_receta_ibfk_1` FOREIGN KEY (`id_atencion`) REFERENCES `atenciones_medicas` (`id`);

ALTER TABLE `atencion_tratamiento`
  ADD CONSTRAINT `atencion_tratamiento_ibfk_1` FOREIGN KEY (`id_atencion`) REFERENCES `atenciones_medicas` (`id`),
  ADD CONSTRAINT `atencion_tratamiento_ibfk_2` FOREIGN KEY (`id_tratamiento`) REFERENCES `tratamientos` (`id`);

ALTER TABLE `bloqueos_doctor`
  ADD CONSTRAINT `bloqueos_doctor_ibfk_1` FOREIGN KEY (`id_doctor`) REFERENCES `doctores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bloqueos_doctor_ibfk_2` FOREIGN KEY (`id_consultorio`) REFERENCES `consultorios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bloqueos_doctor_ibfk_3` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`);

ALTER TABLE `citas`
  ADD CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`id_doctor`,`id_consultorio`) REFERENCES `doctor_consultorio` (`id_doctor`, `id_consultorio`),
  ADD CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id`),
  ADD CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`id_cobertura_aplicada`) REFERENCES `paciente_cobertura` (`id`);

ALTER TABLE `consultorio_tratamiento`
  ADD CONSTRAINT `consultorio_tratamiento_ibfk_1` FOREIGN KEY (`id_consultorio`) REFERENCES `consultorios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `consultorio_tratamiento_ibfk_2` FOREIGN KEY (`id_tratamiento`) REFERENCES `tratamientos` (`id`) ON DELETE CASCADE;

ALTER TABLE `doctores`
  ADD CONSTRAINT `doctores_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`);

ALTER TABLE `doctor_consultorio`
  ADD CONSTRAINT `doctor_consultorio_ibfk_1` FOREIGN KEY (`id_doctor`) REFERENCES `doctores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctor_consultorio_ibfk_2` FOREIGN KEY (`id_consultorio`) REFERENCES `consultorios` (`id`) ON DELETE CASCADE;

ALTER TABLE `doctor_tratamiento`
  ADD CONSTRAINT `doctor_tratamiento_ibfk_1` FOREIGN KEY (`id_doctor`) REFERENCES `doctores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctor_tratamiento_ibfk_2` FOREIGN KEY (`id_tratamiento`) REFERENCES `tratamientos` (`id`) ON DELETE CASCADE;

ALTER TABLE `estados_consultorios`
  ADD CONSTRAINT `estados_consultorios_ibfk_1` FOREIGN KEY (`id_consultorio`) REFERENCES `consultorios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `estados_consultorios_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`);

ALTER TABLE `historial_cambios_citas`
  ADD CONSTRAINT `historial_cambios_citas_ibfk_1` FOREIGN KEY (`id_cita`) REFERENCES `citas` (`id`),
  ADD CONSTRAINT `historial_cambios_citas_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`);

ALTER TABLE `horarios_consultorios`
  ADD CONSTRAINT `horarios_consultorios_ibfk_1` FOREIGN KEY (`id_consultorio`) REFERENCES `consultorios` (`id`) ON DELETE CASCADE;

ALTER TABLE `horarios_doctores`
  ADD CONSTRAINT `horarios_doctores_ibfk_1` FOREIGN KEY (`id_doctor`,`id_consultorio`) REFERENCES `doctor_consultorio` (`id_doctor`, `id_consultorio`) ON DELETE CASCADE;

ALTER TABLE `medicamento_presentaciones`
  ADD CONSTRAINT `medicamento_presentaciones_ibfk_1` FOREIGN KEY (`id_farmaco`) REFERENCES `farmacos` (`id`) ON DELETE CASCADE;

ALTER TABLE `pacientes`
  ADD CONSTRAINT `pacientes_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`);

ALTER TABLE `paciente_cobertura`
  ADD CONSTRAINT `paciente_cobertura_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `paciente_cobertura_ibfk_2` FOREIGN KEY (`id_obra_social`) REFERENCES `obras_sociales` (`id`),
  ADD CONSTRAINT `paciente_cobertura_ibfk_3` FOREIGN KEY (`id_plan`) REFERENCES `planes_obras` (`id`);

ALTER TABLE `paciente_condicion`
  ADD CONSTRAINT `paciente_condicion_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `paciente_condicion_ibfk_2` FOREIGN KEY (`id_condicion`) REFERENCES `condiciones_clinicas` (`id`),
  ADD CONSTRAINT `paciente_condicion_ibfk_3` FOREIGN KEY (`verificado_por`) REFERENCES `doctores` (`id`) ON DELETE SET NULL;

ALTER TABLE `planes_obras`
  ADD CONSTRAINT `planes_obras_ibfk_1` FOREIGN KEY (`id_obra_social`) REFERENCES `obras_sociales` (`id`) ON DELETE CASCADE;

ALTER TABLE `reportes_anuales`
  ADD CONSTRAINT `reportes_anuales_ibfk_1` FOREIGN KEY (`id_consultorio`) REFERENCES `consultorios` (`id`) ON DELETE CASCADE;

ALTER TABLE `reportes_mensuales`
  ADD CONSTRAINT `reportes_mensuales_ibfk_1` FOREIGN KEY (`id_consultorio`) REFERENCES `consultorios` (`id`) ON DELETE CASCADE;

ALTER TABLE `secretarios`
  ADD CONSTRAINT `secretarios_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `secretarios_ibfk_2` FOREIGN KEY (`id_consultorio`) REFERENCES `consultorios` (`id`) ON DELETE SET NULL;

ALTER TABLE `sugerencias_cambios_paciente`
  ADD CONSTRAINT `sugerencias_cambios_paciente_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `sugerencias_cambios_paciente_ibfk_2` FOREIGN KEY (`revisado_por`) REFERENCES `doctores` (`id`) ON DELETE SET NULL;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
