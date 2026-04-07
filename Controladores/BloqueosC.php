<?php
// En Controladores/BloqueosC.php

class BloqueosC {


    // =========================================================================
    //  FUNCIONES DE ADMIN
    // =========================================================================
public function EliminarBloqueoC() {
    
    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Doctor', 'Administrador', 'Secretario'])) {
        return ['success' => false, 'error' => 'Permiso denegado: Tu rol no tiene autorización.'];
    }

    // El JS envía 'id_bloqueo', nos aseguramos de capturarlo
    $id_recibido = $_POST['id_bloqueo'] ?? 0;
    
    // Extraemos solo los números (elimina la "B" o cualquier texto)
    $id_bloqueo = preg_replace('/[^0-9]/', '', $id_recibido);
    
    if (empty($id_bloqueo) || $id_bloqueo <= 0) {
        return ['success' => false, 'error' => 'ID de bloqueo no válido: ' . $id_recibido];
    }

    // Enviamos a BloqueosM para que aplique las reglas: 
    // - Si es Secretario o Admin -> Borra directo.
    // - Si es Doctor -> Valida pertenencia y los 5 minutos.
    $resultado = BloqueosM::EliminarBloqueoM($id_bloqueo, $_SESSION['id'], $_SESSION['rol']);

    if ($resultado === true) {
        return ['success' => true, 'message' => 'El bloqueo ha sido eliminado correctamente.'];
    } else {
        // Devuelve el error de tiempo o de pertenencia que viene del Modelo
        return ['success' => false, 'error' => $resultado]; 
    }
}

// =========================================================================
    //  CREAR BLOQUEO (Desde el Calendario Maestro)
    // =========================================================================
    public function CrearBloqueoMaestroC() {
        if (isset($_POST['guardar_bloqueo_doctor'])) {
            
            if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Doctor', 'Administrador'])) {
                $_SESSION['mensaje_calendario'] = "No tienes permisos para bloquear horarios.";
                $_SESSION['tipo_mensaje_calendario'] = "danger";
                echo '<script>window.location = "calendario";</script>';
                exit();
            }

            $id_doctor = filter_var($_POST['id_doctor'], FILTER_SANITIZE_NUMBER_INT);
            $id_consultorio = filter_var($_POST['id_consultorio'], FILTER_SANITIZE_NUMBER_INT);
            $motivo = trim(filter_var($_POST['motivo_bloqueo'], FILTER_SANITIZE_STRING));

            // Convertir el formato datetime-local (2026-03-24T10:30) a formato MySQL (2026-03-24 10:30:00)
            $inicio = str_replace('T', ' ', $_POST['inicio_bloqueo']) . ':00';
            $fin = str_replace('T', ' ', $_POST['fin_bloqueo']) . ':00';

            $datos = [
                'id_doctor' => $id_doctor,
                'id_consultorio' => $id_consultorio,
                'inicio' => $inicio,
                'fin' => $fin,
                'motivo' => $motivo,
                'creado_por' => $_SESSION['id']
            ];

            // Llamamos a tu modelo impecable
            $resultado = BloqueosM::CrearBloqueoM($datos);

            if ($resultado === true) {
                $_SESSION['mensaje_calendario'] = "El horario ha sido bloqueado correctamente.";
                $_SESSION['tipo_mensaje_calendario'] = "success";
            } else {
                $_SESSION['mensaje_calendario'] = $resultado; // Muestra el error de tu modelo (ej. solapamiento)
                $_SESSION['tipo_mensaje_calendario'] = "danger";
            }
            
            echo '<script>window.location = "calendario";</script>';
            exit();
        }
    }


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
  
}