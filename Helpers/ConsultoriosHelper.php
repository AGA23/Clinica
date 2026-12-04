<?php

class ConsultoriosHelper {

    public static function obtenerEstadoVisual($consultorio) {
        // 1. Zona horaria consistente
        $zonaHoraria = new DateTimeZone('America/Argentina/Buenos_Aires');
        $ahora = new DateTime('now', $zonaHoraria);
        $hora_actual_str = $ahora->format('H:i:s');

        // 2. Override manual para HOY (prioridad máxima)
        // Solo existe si hay una fila en estados_consultorios para esta fecha.
        // Ya NO recibe el COALESCE, por lo que NULL significa "sin override".
        if (!empty($consultorio['estado_manual'])) {
            $texto = ucfirst(strtolower(trim($consultorio['estado_manual'])));
            return [
                'texto'     => $texto,
                'clase'     => 'estado-' . strtolower($texto),
                'es_manual' => true,
            ];
        }

        // 3. Estado base de la sede: Inactivo / Mantenimiento anulan el horario
        // (antes se ignoraba y la sede aparecía "Abierta" aunque estuviera cerrada)
        $estadoGeneral = $consultorio['estado_general'] ?? $consultorio['estado'] ?? null;
        if (in_array($estadoGeneral, ['Inactivo', 'Mantenimiento'], true)) {
            return [
                'texto'     => ucfirst(strtolower($estadoGeneral)),
                'clase'     => 'estado-' . strtolower($estadoGeneral),
                'es_manual' => false,
            ];
        }

        // 4. Sin horario hoy → Cerrado
        if (empty($consultorio['horario_consultorio_hoy'])) {
            return ['texto' => 'Cerrado', 'clase' => 'estado-Cerrado', 'es_manual' => false];
        }

        $horario_parts = explode('|', $consultorio['horario_consultorio_hoy']);
        if (count($horario_parts) < 2) {
            return ['texto' => 'Cerrado (Horario Inválido)', 'clase' => 'estado-Cerrado', 'es_manual' => false];
        }

        $apertura = trim($horario_parts[0]);
        $cierre   = trim($horario_parts[1]);

        if (strlen($apertura) === 5) $apertura .= ':00';
        if (strlen($cierre) === 5)   $cierre   .= ':00';

        if ($hora_actual_str < $apertura || $hora_actual_str >= $cierre) {
            return ['texto' => 'Cerrado (Fuera de Horario)', 'clase' => 'estado-Cerrado', 'es_manual' => false];
        }

        // 5. Sin doctores hoy → Disponible sin atención
        if (empty($consultorio['doctores_trabajando_hoy'])) {
            return ['texto' => 'Disponible (Sin Doctores)', 'clase' => 'estado-Disponible-Sin-Doctores', 'es_manual' => false];
        }

        // 6. Algún doctor en turno ahora → Abierto
        foreach (explode(';', $consultorio['doctores_trabajando_hoy']) as $doctor_turno) {
            if (preg_match('/(\d{1,2}:\d{2}(?::\d{2})?)\s*-\s*(\d{1,2}:\d{2}(?::\d{2})?)/', $doctor_turno, $m)) {
                $ini = $m[1];
                $fin = $m[2];

                if (strlen($ini) === 5) $ini .= ':00';
                if (strlen($fin) === 5) $fin .= ':00';

                if ($hora_actual_str >= $ini && $hora_actual_str < $fin) {
                    return ['texto' => 'Abierto', 'clase' => 'estado-Abierto', 'es_manual' => false];
                }
            }
        }

        return ['texto' => 'Disponible (Sin Doctores)', 'clase' => 'estado-Disponible-Sin-Doctores', 'es_manual' => false];
    }

    public static function formatearHorariosDoctor($horariosStr) {
        if (empty($horariosStr)) {
            return '<li class="list-group-item">Horarios no disponibles</li>';
        }
        $dias_semana_nombres = ['1' => 'Lunes', '2' => 'Martes', '3' => 'Miércoles', '4' => 'Jueves', '5' => 'Viernes', '6' => 'Sábado', '7' => 'Domingo'];
        $html_items = [];
        $horarios_individuales = explode('|', $horariosStr);

        foreach ($horarios_individuales as $horario) {
            $partes = explode(';', $horario);
            if (count($partes) === 3) {
                $dia_idx = $partes[0];
                $hora_inicio_formateada = date("g:i A", strtotime($partes[1]));
                $hora_fin_formateada = date("g:i A", strtotime($partes[2]));
                if (isset($dias_semana_nombres[$dia_idx])) {
                    $html_items[] = '<li class="list-group-item"><strong>' . $dias_semana_nombres[$dia_idx] . ':</strong><span class="pull-right">' . $hora_inicio_formateada . ' - ' . $hora_fin_formateada . '</span></li>';
                }
            }
        }
        return empty($html_items) ? '<li class="list-group-item">Horarios no disponibles</li>' : implode('', $html_items);
    }

    public static function mostrarTratamientosComoEtiquetas($tratamientos_str) {
        if (empty($tratamientos_str)) {
            return '<span class="text-muted">No especificados</span>';
        }
        $tratamientos = explode(',', $tratamientos_str);
        $html = '';
        foreach ($tratamientos as $tratamiento) {
            $html .= '<span class="label label-info">' . htmlspecialchars(trim($tratamiento)) . '</span> ';
        }
        return $html;
    }
}