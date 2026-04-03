<?php
// En Modelos/BloqueosM.php

require_once "ConexionBD.php";

class BloqueosM {

    // =========================================================================
    //  OBTENER BLOQUEOS
    // =========================================================================
    public static function ObtenerBloqueosM($filtros) {
        try {
            $pdo = ConexionBD::getInstancia();
            $sql = "SELECT b.id, b.id_doctor, b.motivo, b.inicio, b.fin, d.nombre, d.apellido
                    FROM bloqueos_doctor b 
                    LEFT JOIN doctores d ON b.id_doctor = d.id
                    WHERE 1=1";
            
            $params = [];

            if (!empty($filtros['start']) && !empty($filtros['end'])) {
                 $sql .= " AND b.fin >= :start AND b.inicio <= :end";
                 $params[':start'] = $filtros['start'];
                 $params[':end'] = $filtros['end'];
            } else {
                 $sql .= " AND b.fin >= NOW()";
            }

            if (!empty($filtros['id_consultorio'])) {
                $sql .= " AND d.id_consultorio = :id_consultorio";
                $params[':id_consultorio'] = $filtros['id_consultorio'];
            }
            if (!empty($filtros['id_doctor'])) {
                $sql .= " AND b.id_doctor = :id_doctor";
                $params[':id_doctor'] = $filtros['id_doctor'];
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params); 
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Error en ObtenerBloqueosM: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerHorariosOcupadosPorBloqueosM($id_doctor, $fecha) {
        try {
            $pdo = ConexionBD::getInstancia();
            $sql = "SELECT inicio, fin FROM bloqueos_doctor 
                    WHERE id_doctor = :id_doctor AND DATE(inicio) = :fecha"; 
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id_doctor' => $id_doctor, ':fecha' => $fecha]);
            $bloqueos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $slots_ocupados = [];
            $duracion_slot = 30 * 60; 

            foreach ($bloqueos as $bloqueo) {
                $inicio = strtotime($bloqueo['inicio']); 
                $fin = strtotime($bloqueo['fin']);     
                for ($slot = $inicio; $slot < $fin; $slot += $duracion_slot) {
                    $slots_ocupados[] = date('H:i', $slot);
                }
            }
            return $slots_ocupados;

        } catch (PDOException $e) {
            error_log("Error en ObtenerHorariosOcupadosPorBloqueosM: " . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    //  CREAR BLOQUEO
    // =========================================================================
    public static function CrearBloqueoM($datos) {
        $pdo = ConexionBD::getInstancia();

        try {
            if (strtotime($datos['inicio']) >= strtotime($datos['fin'])) {
                return "Error: La hora de inicio debe ser anterior a la hora de fin.";
            }

            // 1. Validar solapamiento con citas
            $sql_citas = "SELECT COUNT(*) FROM citas 
                          WHERE id_doctor = :id_doctor 
                          AND estado IN ('Pendiente', 'Confirmada')
                          AND (inicio < :fin AND fin > :inicio)";
            $stmt_citas = $pdo->prepare($sql_citas);
            $stmt_citas->execute([
                ':id_doctor' => $datos['id_doctor'],
                ':inicio' => $datos['inicio'], 
                ':fin' => $datos['fin']       
            ]);
            if ($stmt_citas->fetchColumn() > 0) {
                return "Error: El bloqueo se superpone con una cita ya agendada.";
            }

            // 2. Validar solapamiento con otros bloqueos
            $sql_bloqueos = "SELECT COUNT(*) FROM bloqueos_doctor 
                             WHERE id_doctor = :id_doctor 
                             AND (inicio < :fin AND fin > :inicio)"; 
            $stmt_bloqueos = $pdo->prepare($sql_bloqueos);
            $stmt_bloqueos->execute([
                ':id_doctor' => $datos['id_doctor'],
                ':inicio' => $datos['inicio'], 
                ':fin' => $datos['fin']       
            ]);
            if ($stmt_bloqueos->fetchColumn() > 0) {
                return "Error: El bloqueo se superpone con otro bloqueo ya existente.";
            }

            // 3. Insertar el Bloqueo (AHORA SÍ RECIBE id_consultorio)
            $sql_insert = "INSERT INTO bloqueos_doctor (id_doctor, id_consultorio, inicio, fin, motivo, creado_por) 
                           VALUES (:id_doctor, :id_consultorio, :inicio, :fin, :motivo, :creado_por)";
            $stmt_insert = $pdo->prepare($sql_insert);
            $stmt_insert->execute([
                ':id_doctor' => $datos['id_doctor'],
                ':id_consultorio' => $datos['id_consultorio'],
                ':inicio' => $datos['inicio'],     
                ':fin' => $datos['fin'],        
                ':motivo' => $datos['motivo'],
                ':creado_por' => $datos['creado_por'] 
            ]);
            
            return true;

        } catch (PDOException $e) {
            error_log("Error en CrearBloqueoM: " . $e->getMessage());
            return "Error interno al guardar el bloqueo.";
        }
    }

    // =========================================================================
    //  ELIMINAR BLOQUEO
    // =========================================================================
    public static function EliminarBloqueoM($id_bloqueo, $id_usuario, $rol) {
        try {
            $pdo = ConexionBD::getInstancia();
            
            $sql_verif = "SELECT id_doctor, inicio FROM bloqueos_doctor WHERE id = :id";
            $stmt_verif = $pdo->prepare($sql_verif);
            $stmt_verif->execute([':id' => $id_bloqueo]);
            $bloqueo = $stmt_verif->fetch(PDO::FETCH_ASSOC);

            if (!$bloqueo) {
                return "Error: El bloqueo no existe.";
            }

            // REGLA DE NEGOCIO PARA DOCTORES
          if ($rol === 'Doctor') {
    if ($bloqueo['id_doctor'] != $id_usuario) {
        return "Error: No tienes permiso.";
    }

    $tz = new DateTimeZone('America/Argentina/Buenos_Aires');
    $ahora = new DateTime('now', $tz); 
    $inicio_bloqueo = new DateTime($bloqueo['inicio'], $tz);
    
    // Creamos el límite (Inicio + 10 minutos)
    $limite_gracia = clone $inicio_bloqueo;
    $limite_gracia->modify('+10 minutes');

    // COMPARACIÓN MATEMÁTICA DE TIMESTAMPS (Segundos desde 1970)
    // Es la forma más precisa de comparar dos momentos en el tiempo.
    if ($ahora->getTimestamp() > $limite_gracia->getTimestamp()) {
        return "Error: Plazo vencido. <br>" . 
               "Actual: " . $ahora->format('Y-m-d H:i') . "<br>" .
               "Límite: " . $limite_gracia->format('Y-m-d H:i');
    }
}

            // Si es Administrador, o el Doctor cumple la regla, procedemos:
            $sql_delete = "DELETE FROM bloqueos_doctor WHERE id = :id";
            $stmt_delete = $pdo->prepare($sql_delete);
            $stmt_delete->execute([':id' => $id_bloqueo]);

            return true;

        } catch (PDOException $e) {
            error_log("Error en EliminarBloqueoM: " . $e->getMessage());
            return "Error interno del servidor.";
        }
    }
}