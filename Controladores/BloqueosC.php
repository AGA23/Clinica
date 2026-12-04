<?php

class BloqueosC {

    // ADAPTADO: Los IDs de usuario ahora se usan en lugar de los IDs de perfil
    public function EliminarBloqueoC() {
        if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Doctor', 'Administrador', 'Secretario'])) {
            return ['success' => false, 'error' => 'Permiso denegado: Tu rol no tiene autorización.'];
        }

        $id_recibido = $_POST['id_bloqueo'] ?? 0;
        $id_bloqueo = preg_replace('/[^0-9]/', '', $id_recibido);
        
        if (empty($id_bloqueo) || $id_bloqueo <= 0) {
            return ['success' => false, 'error' => 'ID de bloqueo no válido: ' . $id_recibido];
        }

        // $_SESSION['id'] es el ID del USUARIO, BloqueosM ahora debe entender esto.
        $resultado = BloqueosM::EliminarBloqueoM($id_bloqueo, $_SESSION['id'], $_SESSION['rol']);

        if ($resultado === true) {
            return ['success' => true, 'message' => 'El bloqueo ha sido eliminado correctamente.'];
        } else {
            return ['success' => false, 'error' => $resultado]; 
        }
    }

    // SIN CAMBIOS: Esta lógica ya es flexible y obtiene los IDs necesarios desde el formulario.
    public function CrearBloqueoMaestroC() {
        if (isset($_POST['guardar_bloqueo_doctor'])) {
            if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['Administrador', 'Secretario'])) { // Solo Admin/Secretario
                AlertasHelper::redirigir("calendario", "No tienes permisos para esta acción.", "danger", "mensaje_calendario");
                exit();
            }

            $id_doctor = filter_var($_POST['id_doctor'], FILTER_SANITIZE_NUMBER_INT);
            $id_consultorio = filter_var($_POST['id_consultorio'], FILTER_SANITIZE_NUMBER_INT);
            $motivo = trim(filter_input(INPUT_POST, 'motivo_bloqueo', FILTER_SANITIZE_STRING));

            $inicio = str_replace('T', ' ', $_POST['inicio_bloqueo']);
            $fin = str_replace('T', ' ', $_POST['fin_bloqueo']);

            $datos = [
                'id_doctor' => $id_doctor,
                'id_consultorio' => $id_consultorio,
                'inicio' => $inicio,
                'fin' => $fin,
                'motivo' => $motivo,
                'creado_por' => $_SESSION['id'] // ID de usuario
            ];

            $resultado = BloqueosM::CrearBloqueoM($datos);

            if ($resultado === true) {
                AlertasHelper::redirigir("calendario", "El horario ha sido bloqueado correctamente.", "success", "mensaje_calendario");
            } else {
                AlertasHelper::redirigir("calendario", $resultado, "danger", "mensaje_calendario");
            }
            exit();
        }
    }

    // SIN CAMBIOS: Esta lógica es de presentación y no depende de la nueva estructura.
    public static function VerBloqueosC() {
        return BloqueosM::ObtenerBloqueosM(['start' => date('Y-m-d'), 'end' => date('Y-m-d', strtotime('+5 years'))]);
    }

    // SIN CAMBIOS: Esta lógica es de presentación.
    public static function VerBloqueosFullCalendar($filtros = []) {
        $bloqueos = BloqueosM::ObtenerBloqueosM($filtros); 
        $eventos = [];
        foreach ($bloqueos as $b) {
            $doctor_nombre = 'Dr(a). ' . htmlspecialchars($b['nombre'] ?? '') . ' ' . htmlspecialchars($b['apellido'] ?? 'N/A');
            $eventos[] = [
                'id' => 'B' . $b['id'], // Prefijo para distinguir de citas en JS
                'title' => 'BLOQUEO - ' . $doctor_nombre,
                'start' => $b['inicio'], 'end' => $b['fin'], 'color' => '#f56954', 
                'extendedProps' => [
                    'motivo' => htmlspecialchars($b['motivo']),
                    'id_doctor' => $b['id_doctor'], 'tipo' => 'bloqueo',
                    'doctor_nombre' => $doctor_nombre,
                    'hora_inicio' => date('H:i', strtotime($b['inicio'])),
                    'hora_fin' => date('H:i', strtotime($b['fin']))
                ]
            ];
        }
        return $eventos;
    }

    // ADAPTADO: Un doctor ya no tiene un único consultorio. Ahora debe seleccionarlo.
    public function CrearBloqueoDoctorC() {
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Doctor') {
            AlertasHelper::redirigir("inicio", "Error: Acción no permitida.", "danger", "mensaje_dashboard_doctor");
        }
        if (empty($_POST['bloqueo_fecha']) || empty($_POST['bloqueo_inicio']) || empty($_POST['bloqueo_fin']) || empty($_POST['bloqueo_motivo']) || empty($_POST['id_consultorio_bloqueo'])) {
            AlertasHelper::redirigir("inicio", "Error: Faltan datos (fecha, inicio, fin, motivo o consultorio).", "danger", "mensaje_dashboard_doctor");
        }
        
        // Obtenemos el ID de perfil del doctor a partir del ID de usuario de la sesión
        $doctoresM = new DoctoresM();
        $perfilDoctor = $doctoresM->ObtenerPerfilDoctorPorUsuarioIdM($_SESSION['id']);
        if (!$perfilDoctor) {
            AlertasHelper::redirigir("inicio", "Error: No se pudo encontrar tu perfil de doctor.", "danger", "mensaje_dashboard_doctor");
        }

        $datos = [
            'id_doctor' => $perfilDoctor['id'],
            'id_consultorio' => filter_var($_POST['id_consultorio_bloqueo'], FILTER_SANITIZE_NUMBER_INT),
            'inicio' => $_POST['bloqueo_fecha'] . ' ' . $_POST['bloqueo_inicio'],
            'fin' => $_POST['bloqueo_fecha'] . ' ' . $_POST['bloqueo_fin'],
            'motivo' => trim($_POST['bloqueo_motivo']),
            'creado_por' => $_SESSION['id']
        ];

        $resultado = BloqueosM::CrearBloqueoM($datos);

        if ($resultado === true) {
            AlertasHelper::redirigir("inicio", "¡Horario bloqueado correctamente!", "success", "mensaje_dashboard_doctor");
        } else {
            AlertasHelper::redirigir("inicio", $resultado, "danger", "mensaje_dashboard_doctor");
        }
    }
}