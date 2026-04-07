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

            // 1. Validar solapamiento con OTROS BLOQUEOS del mismo doctor
            $sql_bloqueos = "SELECT COUNT(*) FROM bloqueos_doctor 
                             WHERE id_doctor = :id_doctor 
                               AND (inicio < :fin_nuevo AND fin > :inicio_nuevo)";
            
            $stmt_bloqueos = $pdo->prepare($sql_bloqueos);
            $stmt_bloqueos->execute([
                ':id_doctor'    => $datos['id_doctor'],
                ':inicio_nuevo' => $datos['inicio'],
                ':fin_nuevo'    => $datos['fin']
            ]);
            
            if ($stmt_bloqueos->fetchColumn() > 0) {
                return "Error: Ya tienes un bloqueo registrado en ese rango de horario.";
            }

            // 2. Validar solapamiento con CITAS YA EXISTENTES (Nombres de parámetros únicos)
            $sql_citas = "SELECT COUNT(*) FROM citas 
                          WHERE id_doctor = :id_doctor 
                          AND estado NOT IN ('Cancelada', 'Completada', 'Finalizada', 'Ausente')
                          AND (
                              (fin IS NOT NULL AND inicio < :fin1 AND fin > :inicio1)
                              OR
                              (fin IS NULL AND inicio < :fin2 AND DATE_ADD(inicio, INTERVAL 30 MINUTE) > :inicio2)
                          )";
            $stmt_citas = $pdo->prepare($sql_citas);
            $stmt_citas->execute([
                ':id_doctor' => $datos['id_doctor'],
                ':inicio1' => $datos['inicio'], ':fin1' => $datos['fin'],
                ':inicio2' => $datos['inicio'], ':fin2' => $datos['fin']
            ]);
            if ($stmt_citas->fetchColumn() > 0) {
                return "Error: No puedes bloquear este horario porque choca con citas ya agendadas. Debes reprogramar a los pacientes primero.";
            }

            // 3. Insertar el Bloqueo
            $sql_insert = "INSERT INTO bloqueos_doctor (id_doctor, id_consultorio, inicio, fin, motivo, creado_por) 
                           VALUES (:id_doctor, :id_consultorio, :inicio, :fin, :motivo, :creado_por)";
            $stmt_insert = $pdo->prepare($sql_insert);
            $stmt_insert->execute([
                ':id_doctor'      => $datos['id_doctor'],
                ':id_consultorio' => $datos['id_consultorio'],
                ':inicio'         => $datos['inicio'],     
                ':fin'            => $datos['fin'],        
                ':motivo'         => $datos['motivo'],
                ':creado_por'     => $datos['creado_por'] 
            ]);
            
            return true;

        } catch (PDOException $e) {
            error_log("Error en CrearBloqueoM: " . $e->getMessage());
            return "Error interno al guardar el bloqueo.";
        }
    } // <-- Aquí faltaba esta llave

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
                return "Error: El bloqueo ya no existe en la base de datos.";
            }

            if ($rol === 'Doctor') {
                if ($bloqueo['id_doctor'] != $id_usuario) {
                    return "Error: No tienes permiso para borrar un bloqueo que no te pertenece.";
                }

                $tz = new DateTimeZone('America/Argentina/Buenos_Aires');
                $ahora = new DateTime('now', $tz); 
                $inicio_bloqueo = new DateTime($bloqueo['inicio'], $tz);
                
                $limite_gracia = clone $inicio_bloqueo;
                $limite_gracia->modify('+5 minutes');

                if ($ahora->getTimestamp() > $limite_gracia->getTimestamp()) {
                    return "Error: Plazo de cancelación vencido (5 min). Para liberar este horario, contacte al secretario o administrador.";
                }
            }

            $sql_delete = "DELETE FROM bloqueos_doctor WHERE id = :id";
            $stmt_delete = $pdo->prepare($sql_delete);
            $resultado = $stmt_delete->execute([':id' => $id_bloqueo]);

            if ($resultado) {
                return true;
            } else {
                return "Error: No se pudo eliminar el registro de la base de datos.";
            }

        } catch (PDOException $e) {
            error_log("Error en EliminarBloqueoM: " . $e->getMessage());
            return "Error interno del servidor al procesar la baja.";
        }
    }
}