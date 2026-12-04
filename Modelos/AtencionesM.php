<?php
declare(strict_types=1);

require_once "ConexionBD.php";

// =====================================================================
//  EXCEPCIONES DE DOMINIO
// =====================================================================

class AtencionException extends RuntimeException {}
final class AtencionNoEncontradaException extends AtencionException {}
final class AtencionDatosInvalidosException extends AtencionException {}
final class AtencionPersistenciaException   extends AtencionException {}

class AtencionesM {

    // =========================================================================
    // ATENCIÓN BASE Y SIGNOS VITALES
    // =========================================================================

    public static function ObtenerAtencionPorCitaM(int $id_cita): ?array {
        try {
            $stmt = ConexionBD::getInstancia()->prepare("SELECT * FROM atenciones_medicas WHERE id_cita = :id_cita LIMIT 1");
            $stmt->execute([':id_cita' => $id_cita]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row === false ? null : $row;
        } catch (PDOException $e) {
            error_log("Error en ObtenerAtencionPorCitaM: " . $e->getMessage());
            throw new AtencionPersistenciaException('Error al buscar la atención.', 0, $e);
        }
    }

    public static function IniciarAtencionM(int $id_cita): int {
        try {
            // Intentamos insertar. El trigger 'validar_atencion_insert' bloqueará esto si la cita no está 'En Curso'
            $sql = "INSERT IGNORE INTO atenciones_medicas (id_cita) VALUES (:id_cita)";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_cita' => $id_cita]);
            
            $atencion = self::ObtenerAtencionPorCitaM($id_cita);
            if (!$atencion) {
                throw new AtencionPersistenciaException('No se pudo crear la atención.');
            }
            return (int)$atencion['id'];
        } catch (PDOException $e) {
            $friendly = self::extraerMensajeTrigger($e);
            if ($friendly) {
                throw new AtencionDatosInvalidosException($friendly, 0, $e);
            }
            throw new AtencionPersistenciaException('Error al iniciar la atención.', 0, $e);
        }
    }

    public static function GuardarSignosVitalesM(array $datos): void {
        try {
            // El trigger 'validar_atencion_update' vigila esto
            $sql = "UPDATE atenciones_medicas SET 
                    peso = :peso, talla = :talla, presion_arterial = :presion, observaciones = :obs 
                    WHERE id = :id_atencion";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([
                ':peso'        => $datos['peso'],
                ':talla'       => $datos['talla'],
                ':presion'     => $datos['presion_arterial'],
                ':obs'         => $datos['observaciones'],
                ':id_atencion' => $datos['id_atencion']
            ]);
        } catch (PDOException $e) {
            $friendly = self::extraerMensajeTrigger($e);
            if ($friendly) {
                throw new AtencionDatosInvalidosException($friendly, 0, $e);
            }
            throw new AtencionPersistenciaException('Error al guardar los signos vitales.', 0, $e);
        }
    }

    // =========================================================================
    // TRATAMIENTOS APLICADOS EN LA CITA
    // =========================================================================

    public static function ObtenerTratamientosAtencionM(int $id_atencion): array {
        try {
            $sql = "SELECT at.id, t.nombre 
                    FROM atencion_tratamiento at 
                    JOIN tratamientos t ON at.id_tratamiento = t.id 
                    WHERE at.id_atencion = :id_atencion";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_atencion' => $id_atencion]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error en ObtenerTratamientosAtencionM: " . $e->getMessage());
            throw new AtencionPersistenciaException('Error al obtener tratamientos.', 0, $e);
        }
    }

    public static function AgregarTratamientoAtencionM(int $id_atencion, int $id_tratamiento): void {
        try {
            $sql = "INSERT INTO atencion_tratamiento (id_atencion, id_tratamiento) VALUES (:id_atencion, :id_tratamiento)";
            ConexionBD::getInstancia()->prepare($sql)->execute([':id_atencion' => $id_atencion, ':id_tratamiento' => $id_tratamiento]);
        } catch (PDOException $e) {
            $friendly = self::extraerMensajeTrigger($e);
            if ($friendly) {
                throw new AtencionDatosInvalidosException($friendly, 0, $e);
            }
            if ((string)$e->getCode() === '23000') {
                throw new AtencionDatosInvalidosException('Este tratamiento ya fue agregado a la atención.', 0, $e);
            }
            throw new AtencionPersistenciaException('Error al agregar el tratamiento.', 0, $e);
        }
    }

    public static function QuitarTratamientoAtencionM(int $id_registro): void {
        try {
            $sql = "DELETE FROM atencion_tratamiento WHERE id = :id";
            ConexionBD::getInstancia()->prepare($sql)->execute([':id' => $id_registro]);
        } catch (PDOException $e) {
            $friendly = self::extraerMensajeTrigger($e);
            if ($friendly) {
                throw new AtencionDatosInvalidosException($friendly, 0, $e);
            }
            throw new AtencionPersistenciaException('Error al quitar el tratamiento.', 0, $e);
        }
    }

    // =========================================================================
    // MEDICAMENTOS RECETADOS EN LA CITA
    // =========================================================================

    public static function ObtenerMedicamentosAtencionM(int $id_atencion): array {
        try {
            $sql = "SELECT am.*, COALESCE(mp.presentacion, am.nombre_manual) as nombre_medicamento 
                    FROM atencion_medicamento am 
                    LEFT JOIN medicamento_presentaciones mp ON am.id_presentacion = mp.id 
                    WHERE am.id_atencion = :id_atencion";
            $stmt = ConexionBD::getInstancia()->prepare($sql);
            $stmt->execute([':id_atencion' => $id_atencion]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error en ObtenerMedicamentosAtencionM: " . $e->getMessage());
            throw new AtencionPersistenciaException('Error al obtener medicamentos.', 0, $e);
        }
    }

    public static function AgregarMedicamentoAtencionM(array $datos): void {
        try {
            // El trigger exige que o haya 'id_presentacion' o 'nombre_manual', pero no ambos
            $sql = "INSERT INTO atencion_medicamento 
                    (id_atencion, id_presentacion, nombre_manual, dosis, frecuencia, instrucciones, fecha_inicio, fecha_fin) 
                    VALUES (:id_atencion, :id_presentacion, :nombre_manual, :dosis, :frecuencia, :instrucciones, :fecha_inicio, :fecha_fin)";
            
            // FIX: Bind explícito para evitar errores si el array trae claves extra
            ConexionBD::getInstancia()->prepare($sql)->execute([
                ':id_atencion'     => $datos['id_atencion'],
                ':id_presentacion' => $datos['id_presentacion'],
                ':nombre_manual'   => $datos['nombre_manual'],
                ':dosis'           => $datos['dosis'],
                ':frecuencia'      => $datos['frecuencia'],
                ':instrucciones'   => $datos['instrucciones'],
                ':fecha_inicio'    => $datos['fecha_inicio'],
                ':fecha_fin'       => $datos['fecha_fin']
            ]);
        } catch (PDOException $e) {
            $friendly = self::extraerMensajeTrigger($e);
            if ($friendly) {
                throw new AtencionDatosInvalidosException($friendly, 0, $e);
            }
            throw new AtencionPersistenciaException('Error al recetar el medicamento.', 0, $e);
        }
    }

    public static function QuitarMedicamentoAtencionM(int $id_registro): void {
        try {
            $sql = "DELETE FROM atencion_medicamento WHERE id = :id";
            ConexionBD::getInstancia()->prepare($sql)->execute([':id' => $id_registro]);
        } catch (PDOException $e) {
            $friendly = self::extraerMensajeTrigger($e);
            if ($friendly) {
                throw new AtencionDatosInvalidosException($friendly, 0, $e);
            }
            throw new AtencionPersistenciaException('Error al quitar el medicamento.', 0, $e);
        }
    }

    // =========================================================================
    // HELPER PARA CAPTURAR TRIGGERS
    // =========================================================================
    private static function extraerMensajeTrigger(PDOException $e): ?string {
        if ((string) $e->getCode() !== '45000') {
            return null;
        }
        $msg = $e->getMessage();
        // Extrae el mensaje real del formato SQLSTATE[45000]: <>: 1644 <mensaje>
        if (preg_match('/1644\s+(.+)$/s', $msg, $m)) {
            $texto = trim($m[1]);
            return preg_replace('/^Error:\s*/i', '', $texto) ?: null;
        }
        return null;
    }
}