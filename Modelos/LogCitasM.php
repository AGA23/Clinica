<?php
require_once "ConexionBD.php";

class LogCitasM {

    // =========================================================================
    //  VER LOGS
    // =========================================================================
    public function VerLogsCitasM() {
        try {
            // 🟢 Usamos getInstancia() como indica tu archivo de conexión
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM historial_cambios_citas ORDER BY fecha_cambio DESC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error leyendo logs: " . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    //  REGISTRAR UN CAMBIO EN EL HISTORIAL (Con IP y Navegador)
    // =========================================================================
    public function RegistrarCambioCitaM($id_cita, $campo, $valor_anterior, $valor_nuevo, $usuario_nombre_completo, $id_usuario, $rol_usuario, $ip_usuario, $navegador) {
        try {
            // 🟢 Usamos getInstancia()
            $stmt = ConexionBD::getInstancia()->prepare("INSERT INTO historial_cambios_citas (id_cita, campo_modificado, valor_anterior, valor_nuevo, usuario_modifico, id_usuario, rol_usuario, ip_usuario, navegador) VALUES (:id_cita, :campo, :v_ant, :v_nue, :user, :id_user, :rol, :ip, :nav)");

            $stmt->bindParam(":id_cita", $id_cita, PDO::PARAM_INT);
            $stmt->bindParam(":campo", $campo, PDO::PARAM_STR);
            $stmt->bindParam(":v_ant", $valor_anterior, PDO::PARAM_STR);
            $stmt->bindParam(":v_nue", $valor_nuevo, PDO::PARAM_STR);
            $stmt->bindParam(":user", $usuario_nombre_completo, PDO::PARAM_STR);
            $stmt->bindParam(":id_user", $id_usuario, PDO::PARAM_INT);
            $stmt->bindParam(":rol", $rol_usuario, PDO::PARAM_STR);
            $stmt->bindParam(":ip", $ip_usuario, PDO::PARAM_STR);
            $stmt->bindParam(":nav", $navegador, PDO::PARAM_STR);

            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error guardando log: " . $e->getMessage());
            return false;
        }
    }
}