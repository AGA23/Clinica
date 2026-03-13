<?php
// En Controladores/BloqueosC.php

class BloqueosC {

    // =========================================================================
    //  OBTENER BLOQUEOS Y FORMATO PARA JS
    // =========================================================================
    public static function VerBloqueosC() {
        return BloqueosM::ObtenerBloqueosM(['start' => date('Y-m-d'), 'end' => date('Y-m-d', strtotime('+5 years'))]);
    }

    public static function VerBloqueosFullCalendar($filtros = []) {
        $bloqueos = BloqueosM::ObtenerBloqueosM($filtros); 
        $eventos = [];

        foreach ($bloqueos as $b) {
            $doctor_nombre = 'Dr(a). ' . htmlspecialchars($b['nombre'] ?? '') . ' ' . htmlspecialchars($b['apellido'] ?? 'N/A');
            
            $eventos[] = [
                'id' => $b['id'], 
                'title' => 'BLOQUEO - ' . $doctor_nombre,
                'start' => $b['inicio'], 
                'end' => $b['fin'],     
                'color' => '#f56954', 
                'extendedProps' => [
                    'motivo' => htmlspecialchars($b['motivo']),
                    'id_doctor' => $b['id_doctor'],
                    'tipo' => 'bloqueo',
                    'doctor_nombre' => $doctor_nombre,
                    'hora_inicio' => date('H:i', strtotime($b['inicio'])),
                    'hora_fin' => date('H:i', strtotime($b['fin']))
                ]
            ];
        }
        return $eventos;
    }

    // =========================================================================
    //  CREAR BLOQUEO (Desde el Dashboard del Doctor)
    // =========================================================================
    public function CrearBloqueoDoctorC() {
        
        // 1. Validaciones básicas de entrada
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Doctor') {
            AlertasHelper::redirigir("inicio", "Error: Acción no permitida.", "danger", "mensaje_dashboard_doctor");
        }
        if (empty($_POST['bloqueo_fecha']) || empty($_POST['bloqueo_inicio']) || empty($_POST['bloqueo_fin']) || empty($_POST['bloqueo_motivo'])) {
            AlertasHelper::redirigir("inicio", "Error: Faltan datos (fecha, inicio, fin o motivo).", "danger", "mensaje_dashboard_doctor");
        }
        
        // 2. Preparar datos
        $id_doctor = $_SESSION['id'];
        $doctor_info = DoctoresM::ObtenerDoctorM($id_doctor); 
        
        if (!$doctor_info || empty($doctor_info['id_consultorio'])) {
            AlertasHelper::redirigir("inicio", "Error: No se pudo encontrar el consultorio asignado al doctor.", "danger", "mensaje_dashboard_doctor");
        }

        $datos = [
            'id_doctor' => $id_doctor,
            'id_consultorio' => $doctor_info['id_consultorio'],
            'inicio' => $_POST['bloqueo_fecha'] . ' ' . $_POST['bloqueo_inicio'],
            'fin' => $_POST['bloqueo_fecha'] . ' ' . $_POST['bloqueo_fin'],
            'motivo' => trim($_POST['bloqueo_motivo']),
            'creado_por' => $_SESSION['id']
        ];

        // 3. Ejecutar modelo y redirigir
        $resultado = BloqueosM::CrearBloqueoM($datos);

        if ($resultado === true) {
            AlertasHelper::redirigir("inicio", "¡Horario bloqueado correctamente!", "success", "mensaje_dashboard_doctor");
        } else {
            // El modelo devuelve un string con el error en caso de fallo (ej. Solapamiento)
            AlertasHelper::redirigir("inicio", $resultado, "danger", "mensaje_dashboard_doctor");
        }
    }

    // =========================================================================
    //  MÉTODOS AJAX (Respuestas JSON puras)
    // =========================================================================
   public function EliminarBloqueoC() {
        
        if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Doctor', 'Administrador'])) {
            return ['success' => false, 'error' => 'Permiso denegado.'];
        }

        $id_bloqueo = $_POST['id_cita'] ?? $_POST['id_bloqueo'] ?? 0; 
        
        if (empty($id_bloqueo)) {
            return ['success' => false, 'error' => 'No se recibió el ID del bloqueo.'];
        }

        // Limpiamos el ID por si viene con el formato del calendario
        $id_bloqueo = str_replace('bloqueo-', '', $id_bloqueo);
        
        // Llamamos al modelo
        $resultado = BloqueosM::EliminarBloqueoM($id_bloqueo, $_SESSION['id'], $_SESSION['rol']);

        // Devolvemos el Array (citasA.php se encargará de convertirlo a JSON)
        if ($resultado === true) {
            return ['success' => true, 'message' => 'Bloqueo eliminado.'];
        } else {
            return ['success' => false, 'error' => $resultado]; 
        }
    }
}