-- Aplicar una vez después de 004 en una base respaldada. No contiene datos de pacientes.
CREATE TABLE recordatorio_entregas (
    id_cita INT NOT NULL,
    inicio DATETIME NOT NULL,
    estado ENUM('EnCurso','Aceptado','Rechazado','Incierto') NOT NULL,
    intentos INT UNSIGNED NOT NULL DEFAULT 1,
    actualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY(id_cita,inicio),
    KEY por_estado(estado,actualizado),
    FOREIGN KEY(id_cita) REFERENCES citas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
