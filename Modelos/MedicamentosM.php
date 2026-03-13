<?php

require_once 'ConexionBD.php';

class MedicamentosM {

    // =========================================================================
    //  GESTIÓN DE FÁRMACOS (Nombres Genéricos)
    // =========================================================================
    public static function ListarFarmacosM() {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM farmacos ORDER BY nombre_generico ASC");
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
            $stmt_check = $pdo->prepare("SELECT id FROM farmacos WHERE TRIM(LOWER(nombre_generico)) = TRIM(LOWER(:nombre))");
            $stmt_check->execute([':nombre' => $nombre_generico]);
            
            if ($stmt_check->fetch()) { 
                return 'duplicado'; 
            }
            
            // Lo insertamos directamente como aprobado para mantener compatibilidad con tu BD
            $stmt_insert = $pdo->prepare("INSERT INTO farmacos (nombre_generico, estado) VALUES (:nombre, 'aprobado')");
            return $stmt_insert->execute([':nombre' => $nombre_generico]);
        } catch (PDOException $e) {
            error_log("Error en CrearFarmacoM: " . $e->getMessage());
            return false;
        }
    }

    public static function EliminarFarmacoM($id_farmaco) {
        try {
            // ON DELETE CASCADE en MySQL borrará sus presentaciones asociadas automáticamente
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM farmacos WHERE id = :id");
            return $stmt->execute([':id' => $id_farmaco]);
        } catch (PDOException $e) {
            error_log("Error en EliminarFarmacoM: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    //  GESTIÓN DE PRESENTACIONES (Formas y Dosis)
    // =========================================================================
    public static function ObtenerPresentacionesAprobadasAgrupadasM() {
        try {
            $sql = "SELECT p.id, p.presentacion, f.nombre_generico 
                    FROM medicamento_presentaciones p
                    INNER JOIN farmacos f ON p.id_farmaco = f.id
                    WHERE p.estado = 'aprobado'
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
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM medicamento_presentaciones WHERE id_farmaco = :id_farmaco ORDER BY presentacion ASC");
            $stmt->execute([':id_farmaco' => $id_farmaco]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function CrearPresentacionM($datos) {
        try {
            // Mantenemos el 'aprobado' para compatibilidad con la base de datos
            $sql = "INSERT INTO medicamento_presentaciones (id_farmaco, presentacion, es_cronico, observaciones, estado) 
                    VALUES (:id_farmaco, :presentacion, :es_cronico, :observaciones, 'aprobado')";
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
        try {
            $stmt = ConexionBD::getInstancia()->prepare("DELETE FROM medicamento_presentaciones WHERE id = :id");
            return $stmt->execute([':id' => $id_presentacion]);
        } catch (PDOException $e) {
            error_log("Error en EliminarPresentacionM: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    //  MÉTODOS PARA EL DOCTOR (Vistas de Recetas)
    // =========================================================================
    public static function ObtenerTodasPresentacionesAprobadasM() {
        try {
            $sql = "SELECT p.id, p.presentacion, p.es_cronico, f.nombre_generico, f.id as id_farmaco 
                    FROM medicamento_presentaciones p
                    INNER JOIN farmacos f ON p.id_farmaco = f.id
                    WHERE p.estado = 'aprobado'
                    ORDER BY f.nombre_generico, p.presentacion ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}