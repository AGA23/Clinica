<?php

require_once 'ConexionBD.php';

class MedicamentosM {

    // =========================================================================
    //  GESTIÓN DE FÁRMACOS (Nombres Genéricos)
    // =========================================================================
    
    public static function ListarFarmacosM() {
        try {
            // ADAPTACIÓN: Listamos todos, pero ordenados por activo primero
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM farmacos ORDER BY activo DESC, nombre_generico ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ListarFarmacosM: " . $e->getMessage());
            return [];
        }
    }

    public static function CrearFarmacoM($nombre_generico) {
        try {
            $pdo = ConexionBD::getInstancia();
            // Comprueba si existe, independientemente de si está activo o no
            $stmt_check = $pdo->prepare("SELECT id FROM farmacos WHERE TRIM(LOWER(nombre_generico)) = TRIM(LOWER(:nombre))");
            $stmt_check->execute([':nombre' => $nombre_generico]);
            
            if ($stmt_check->fetch()) { 
                return 'duplicado'; 
            }
            
            // Insertamos con estado 'aprobado' y activo por defecto (1)
            $stmt_insert = $pdo->prepare("INSERT INTO farmacos (nombre_generico, estado, activo) VALUES (:nombre, 'aprobado', 1)");
            return $stmt_insert->execute([':nombre' => $nombre_generico]);
        } catch (PDOException $e) {
            error_log("Error en CrearFarmacoM: " . $e->getMessage());
            return false;
        }
    }

    public static function EliminarFarmacoM($id_farmaco) {
        $pdo = ConexionBD::getInstancia();
        try {
            // ON DELETE CASCADE en MySQL borrará sus presentaciones asociadas automáticamente
            $stmt = $pdo->prepare("DELETE FROM farmacos WHERE id = :id");
            return $stmt->execute([':id' => $id_farmaco]);
        } catch (PDOException $e) {
            // ADAPTACIÓN: Soft-Delete Fallback.
            // SQLSTATE 23000 es violación de llave foránea (ya se usó en una receta de la historia clínica)
            if ($e->getCode() == '23000') {
                error_log("Fármaco en uso. Desactivando lógicamente ID: " . $id_farmaco);
                $stmt = $pdo->prepare("UPDATE farmacos SET activo = 0 WHERE id = :id");
                return $stmt->execute([':id' => $id_farmaco]);
            }
            error_log("Error en EliminarFarmacoM: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    //  GESTIÓN DE PRESENTACIONES (Formas y Dosis)
    // =========================================================================
    
    public static function ObtenerPresentacionesAprobadasAgrupadasM() {
        try {
            // ADAPTACIÓN: Se añade AND p.activo = 1 AND f.activo = 1
            $sql = "SELECT p.id, p.presentacion, f.nombre_generico 
                    FROM medicamento_presentaciones p
                    INNER JOIN farmacos f ON p.id_farmaco = f.id
                    WHERE p.estado = 'aprobado' AND p.activo = 1 AND f.activo = 1
                    ORDER BY f.nombre_generico, p.presentacion ASC";
            
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $agrupado = [];
            foreach ($resultado as $row) {
                $agrupado[$row['nombre_generico']][] = [
                    'id' => $row['id'],
                    'presentacion' => $row['presentacion']
                ];
            }
            return $agrupado;
        } catch (PDOException $e) {
            error_log("Error en ObtenerPresentacionesAprobadasAgrupadasM: " . $e->getMessage());
            return [];
        }
    }

    public static function ObtenerPresentacionesPorFarmacoM($id_farmaco) {
        try {
            // Aquí mostramos todas las presentaciones del fármaco en el panel de admin (incluso las inactivas)
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM medicamento_presentaciones WHERE id_farmaco = :id_farmaco ORDER BY activo DESC, presentacion ASC");
            $stmt->execute([':id_farmaco' => $id_farmaco]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function CrearPresentacionM($datos) {
        try {
            // ADAPTACIÓN: Incluimos activo = 1 por defecto
            $sql = "INSERT INTO medicamento_presentaciones (id_farmaco, presentacion, es_cronico, observaciones, estado, activo) 
                    VALUES (:id_farmaco, :presentacion, :es_cronico, :observaciones, 'aprobado', 1)";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            return $stmt->execute([
                ':id_farmaco' => $datos['id_farmaco'],
                ':presentacion' => $datos['presentacion'],
                ':es_cronico' => $datos['es_cronico'],
                ':observaciones' => $datos['observaciones']
            ]);
        } catch (PDOException $e) {
            error_log("Error en CrearPresentacionM: " . $e->getMessage());
            return false;
        }
    }

    public static function EliminarPresentacionM($id_presentacion) {
        $pdo = ConexionBD::getInstancia();
        try {
            $stmt = $pdo->prepare("DELETE FROM medicamento_presentaciones WHERE id = :id");
            return $stmt->execute([':id' => $id_presentacion]);
        } catch (PDOException $e) {
             // ADAPTACIÓN: Soft-Delete Fallback para presentaciones
            if ($e->getCode() == '23000') {
                error_log("Presentación en uso. Desactivando lógicamente ID: " . $id_presentacion);
                $stmt = $pdo->prepare("UPDATE medicamento_presentaciones SET activo = 0 WHERE id = :id");
                return $stmt->execute([':id' => $id_presentacion]);
            }
            error_log("Error en EliminarPresentacionM: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    //  MÉTODOS PARA EL DOCTOR (Vistas de Recetas)
    // =========================================================================
    
    public static function ObtenerTodasPresentacionesAprobadasM() {
        try {
            // ADAPTACIÓN: Se añade AND p.activo = 1 AND f.activo = 1
            $sql = "SELECT p.id, p.presentacion, p.es_cronico, f.nombre_generico, f.id as id_farmaco 
                    FROM medicamento_presentaciones p
                    INNER JOIN farmacos f ON p.id_farmaco = f.id
                    WHERE p.estado = 'aprobado' AND p.activo = 1 AND f.activo = 1
                    ORDER BY f.nombre_generico, p.presentacion ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}
