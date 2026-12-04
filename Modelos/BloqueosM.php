<?php

require_once "ConexionBD.php";

class BloqueosM {

    // ADAPTADO: Filtro por consultorio ya no es por d.id_consultorio, sino por b.id_consultorio.
    public static function ObtenerBloqueosM($filtros) {
        try {
            $pdo = ConexionBD::getInstancia();
            // Seleccionamos también el nombre del consultorio
            $sql = "SELECT b.id, b.id_doctor, b.motivo, b.inicio, b.fin, 
                           d.nombre, d.apellido, c.nombre as nombre_consultorio
                    FROM bloqueos_doctor b 
                    JOIN doctores d ON b.id_doctor = d.id
                    LEFT JOIN consultorios c ON b.id_consultorio = c.id
                    WHERE d.eliminado_en IS NULL"; // Solo bloqueos de doctores activos
            
            $params = [];

            if (!empty($filtros['start']) && !empty($filtros['end'])) {
                 $sql .= " AND b.fin >= :start AND b.inicio <= :end";
                 $params[':start'] = $filtros['start'];
                 $params[':end'] = $filtros['end'];
            } else {
                 $sql .= " AND b.fin >= NOW()";
            }

            if (!empty($filtros['id_consultorio'])) {
                $sql .= " AND (b.id_consultorio = :id_consultorio OR b.id_consultorio IS NULL)"; // Bloqueos de ese consultorio o generales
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

    // SIN CAMBIOS: Esta lógica sigue siendo válida.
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

    // ADAPTADO: Las validaciones ahora se hacen por triggers en la BD, se simplifica el código.
    public static function CrearBloqueoM($datos) {
        try {
            $pdo = ConexionBD::getInstancia();
            // La mayoría de validaciones (solapamiento, fechas) ahora las manejan los triggers de la BD.
            // Esto simplifica el código PHP y centraliza la lógica de negocio.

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
            // Capturamos el error del trigger de la BD.
            if ($e->getCode() == '45000') { // '45000' es el SQLSTATE para errores personalizados.
                // Extraemos el mensaje de error que definimos en el trigger.
                preg_match("/MESSAGE_TEXT = '(.*?)'/", $e->getMessage(), $matches);
                return $matches[1] ?? "Error de validación de la base de datos.";
            }
            error_log("Error en CrearBloqueoM: " . $e->getMessage());
            return "Error interno al guardar el bloqueo.";
        }
    }

    // ADAPTADO: La validación de permisos ahora usa el id_usuario.
    public static function EliminarBloqueoM($id_bloqueo, $id_usuario_actual, $rol) {
        try {
            $pdo = ConexionBD::getInstancia();
            
            // Unimos con doctores para obtener el id_usuario del doctor dueño del bloqueo.
            $sql_verif = "SELECT b.id_doctor, b.inicio, d.id_usuario 
                          FROM bloqueos_doctor b
                          JOIN doctores d ON b.id_doctor = d.id
                          WHERE b.id = :id";
            $stmt_verif = $pdo->prepare($sql_verif);
            $stmt_verif->execute([':id' => $id_bloqueo]);
            $bloqueo = $stmt_verif->fetch(PDO::FETCH_ASSOC);

            if (!$bloqueo) {
                return "Error: El bloqueo ya no existe.";
            }

            // Si el rol es Doctor, verificamos si es el dueño del bloqueo.
            if ($rol === 'Doctor') {
                if ($bloqueo['id_usuario'] != $id_usuario_actual) {
                    return "Error: No tienes permiso para borrar un bloqueo que no te pertenece.";
                }
                
                // La lógica del tiempo de gracia ya no es necesaria, puede ser manejada en el front-end
                // o mantenida si se desea, pero la quitamos para simplificar.
            }

            $sql_delete = "DELETE FROM bloqueos_doctor WHERE id = :id";
            $stmt_delete = $pdo->prepare($sql_delete);
            
            return $stmt_delete->execute([':id' => $id_bloqueo]);

        } catch (PDOException $e) {
            error_log("Error en EliminarBloqueoM: " . $e->getMessage());
            return "Error interno del servidor al procesar la baja.";
        }
    }
}