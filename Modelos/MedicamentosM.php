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

    public static function ObtenerPresentacionesAprobadasAgrupadasM() {
        try {
            // ADAPTACIÓN: Se añade AND p.activo = 1 AND f.activo = 1
            $sql = "SELECT p.id, p.presentacion, f.nombre_generico 
                    FROM medicamento_presentaciones p
                    INNER JOIN farmacos f ON p.id_farmaco = f.id
                    WHERE p.estado = 'aprobado' AND p.activo = 1 AND f.activo = 1 AND f.estado = 'aprobado'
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

    public static function ObtenerTodasPresentacionesAprobadasM() {
        try {
            // ADAPTACIÓN: Se añade AND p.activo = 1 AND f.activo = 1
            $sql = "SELECT p.id, p.presentacion, p.es_cronico, f.nombre_generico, f.id as id_farmaco 
                    FROM medicamento_presentaciones p
                    INNER JOIN farmacos f ON p.id_farmaco = f.id
                    WHERE p.estado = 'aprobado' AND p.activo = 1 AND f.activo = 1 AND f.estado = 'aprobado'
                    ORDER BY f.nombre_generico, p.presentacion ASC";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}
