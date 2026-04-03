<?php

class CitasC {

    // =========================================================================
    // MÉTODOS PARA OBTENER DATOS (VISTAS)
    // =========================================================================

    public function VerCitasC() {
        $id_consultorio = ($_SESSION['rol'] === 'Secretario') ? ($_SESSION['id_consultorio'] ?? null) : null;
        return (new CitasM())->VerTodasLasCitasM($id_consultorio);
    }

    public function VerCitasPacienteC($id_paciente) {
        return (new CitasM())->VerCitasPacienteM($id_paciente);
    }

    public function ObtenerCitaC($id_cita) {
        if (!is_numeric($id_cita) || $id_cita <= 0) { return false; }
        return (new CitasM())->ObtenerCitaM($id_cita);
    }

    public function VerCitasDoctorC($id_doctor) {
        return (new CitasM())->VerCitasDoctorM($id_doctor); 
    }
    
    public function VerHistorialClinicoC($filtros) {

        $rol = $_SESSION['rol'] ?? null;
        $id_usuario = $_SESSION['id'] ?? null;
        $id_consultorio = $_SESSION['id_consultorio'] ?? null;

        return (new CitasM())->BuscarEnHistorialM(
         $filtros,
         $rol,
         $id_usuario,
         $id_consultorio
       );
      }
    public function ListarDoctoresParaAgendaC() {
        if (!isset($_SESSION['rol'])) return [];
        if ($_SESSION['rol'] === 'Administrador') { 
            return (new DoctoresM())->ListarDoctoresM(); 
        } elseif ($_SESSION['rol'] === 'Secretario' && isset($_SESSION['id_consultorio'])) {
            return (new DoctoresM())->ListarDoctoresPorConsultorioM($_SESSION['id_consultorio']);
        }
        return [];
    }

    public function ObtenerHorariosDisponiblesC($id_doctor, $fecha) {
        return (new CitasM())->ObtenerHorariosDisponiblesM($id_doctor, $fecha);
    }
    
    public function ObtenerNombreCoberturaC($idCita) {
        $citasM = new CitasM();
        $datosCita = $citasM->ObtenerIdsPagoCitaM("citas", $idCita);
        if ($datosCita) {
            $nombre = $citasM->ObtenerNombreCoberturaCitaM($datosCita['id_cobertura_aplicada'], $datosCita['id_tipo_pago']);
            return ["success" => true, "nombre" => $nombre];
        } else {
            return ["success" => false, "nombre" => "Cita no encontrada"];
        }
    }

    public function MarcarAusentesAutomaticoC() {
        return (new CitasM())->MarcarAusentesAutomaticoM();
    }

    // =========================================================================
    // MOTOR PRIVADO: CREACIÓN DE CITAS
    // =========================================================================
    
    private function ejecutarCreacionCita($id_doctor, $id_consultorio, $id_paciente, $id_tratamiento, $fecha, $hora_inicio, $hora_fin, $id_tipo_pago, $id_cobertura_aplicada) {
        
        // [BLINDAJE DOCKER/STRICT MODE]: Convertir string vacío "" a NULL
        $id_tipo_pago_final = empty($id_tipo_pago) ? null : $id_tipo_pago;
        $id_cobertura_final = empty($id_cobertura_aplicada) ? null : $id_cobertura_aplicada;

        $datosCita = [
            "id_doctor"             => $id_doctor,
            "id_consultorio"        => $id_consultorio,
            "id_paciente"           => $id_paciente,
            "nyaP"                  => (new PacientesM())->ObtenerNombrePacienteM($id_paciente),
            "motivo"                => (new TratamientosM())->ObtenerNombreTratamientoM($id_tratamiento),
            "inicio"                => $fecha . ' ' . $hora_inicio . ':00',
            "fin"                   => $fecha . ' ' . $hora_fin . ':00',
            "estado"                => "Pendiente",
            "observaciones"         => "",
            "id_tipo_pago"          => $id_tipo_pago_final,
            "id_cobertura_aplicada" => $id_cobertura_final
        ];
        
        $citasM = new CitasM();
        $resultado = $citasM->CrearCitaM("citas", $datosCita);

        if ($resultado === true) {
            // [BUENA PRÁCTICA]: Forma segura de obtener el ID sin depender del método getPDO()
            $id_nueva_cita = ConexionBD::getInstancia()->lastInsertId();
            $this->registrarLogCreacionCita($id_nueva_cita, $datosCita);
            return true;
        }
        return $resultado;
    }

    private function registrarLogCreacionCita($id_nueva_cita, $datosCita) {
        $nombreDoctor = (new DoctoresM())->ObtenerNombrePorIdM($datosCita['id_doctor']);
        $nombrePaciente = $datosCita['nyaP'];
        $descripcionLog = "Cita creada para '{$nombrePaciente}' con Dr(a). '{$nombreDoctor}'. Motivo: " . $datosCita['motivo'];

        if (class_exists('LogCitasC')) {
            (new LogCitasC())->RegistrarCambioCitaC($id_nueva_cita, 'Creación de Cita', 'N/A', $descripcionLog);
        }
    }

    // =========================================================================
    // MÉTODOS PÚBLICOS DE CREACIÓN DE CITAS
    // =========================================================================

public function ListarCitasCalendarioC($filtros, $rol_sesion = null, $id_usuario_sesion = null) {

    // =========================================================================
    // 1. NORMALIZAR FECHAS — el modelo ListarCitasCalendarioM necesita hora,
    //    ObtenerBloqueosCalendarioM y ObtenerMantenimientoConsultoriosM también.
    // =========================================================================
    $filtros_con_hora = $filtros;
    $filtros_con_hora['start'] = $filtros['start'] . ' 00:00:00';
    $filtros_con_hora['end']   = $filtros['end']   . ' 23:59:59';

    // =========================================================================
    // 2. OBTENER CITAS DESDE EL MODELO
    // =========================================================================
    $citas = (new CitasM())->ListarCitasCalendarioM($filtros);
    if (!is_array($citas)) $citas = [];

    $eventos  = [];
    $ahora    = new DateTime();

    // =========================================================================
    // 3. TRANSFORMAR CADA CITA EN EVENTO FULLCALENDAR (SEMÁFORO DE COLORES)
    // =========================================================================
    foreach ($citas as $cita) {

        // Seguridad: el Doctor solo ve sus propias citas
        if ($rol_sesion === 'Doctor' && (int)$cita['id_doctor'] !== (int)$id_usuario_sesion) {
            continue;
        }

        // Usar los nombres correctos de columna que devuelve la query (inicio/fin)
        $inicio       = new DateTime($cita['inicio']);
        $fin_estimado = new DateTime($cita['fin']);
        $estado       = $cita['estado'] ?? 'Pendiente';
        $retraso      = 'NO';

        // --- Lógica del semáforo ---
      if (in_array($estado, ['Completada', 'Finalizada'])) {
    $color = '#27ae60';         // Verde — atendida

} elseif ($estado === 'En Curso') {
    if ($ahora > $fin_estimado) {
        $color   = '#e67e22';   // Naranja Fuerte — ATRASADO (se extendió)
        $retraso = 'SI';
    } else {
        $color = '#2980b9';     // Azul — atendiendo a tiempo
    }

} elseif ($estado === 'En Espera') {
    if ($ahora > $inicio) {
        $color   = '#c0392b';   // Rojo — lleva rato esperando sin ser atendido
        $retraso = 'SI';
    } else {
        $color = '#d68910';     // Naranja — llegó y espera en sala
    }

} elseif ($estado === 'Pendiente') {
    // Pendiente siempre es futura o muy reciente — el cron ya convierte las vencidas a Ausente
    $color = '#647687';         // Gris Pizarra — cita programada

} elseif ($estado === 'Ausente') {
    $color = '#8c6b9e';         // Púrpura — paciente no se presentó (viene del cron)

} elseif ($estado === 'Cancelada') {
    $color = '#34495e';         // Gris Oscuro

} else {
    $color = '#647687';         // Fallback
}

        // --- Armar el evento con los nombres de columna correctos ---
        $eventos[] = [
            'id'    => $cita['id'],
            'title' => trim($cita['apellido_p'] . ' ' . $cita['nombre_p']),
            'start' => $cita['inicio'],
            'end'   => $cita['fin'],
            'color' => $color,
            'tipo'  => 'cita',
            'extendedProps' => [
                'paciente'    => trim($cita['apellido_p'] . ' ' . $cita['nombre_p']),
                'dni'         => $cita['dni']         ?? 'S/D',
                'doctor'      => 'Dr/a. ' . trim($cita['apellido_d'] . ' ' . $cita['nombre_d']),
                'consultorio' => $cita['consultorio'] ?? 'S/D',
                'tratamiento' => $cita['tratamiento'] ?? 'Consulta Gral.',
                'cobertura'   => $cita['cobertura']   ?? 'Particular',
                'motivo'      => $cita['motivo']      ?? '',
                'estado'      => $estado,
                'retraso'     => $retraso,
            ]
        ];
    }

    // =========================================================================
    // 4. OBTENER Y AGREGAR BLOQUEOS DE DOCTORES
    //    Usa $filtros_con_hora para que el BETWEEN funcione correctamente
    // =========================================================================
    $bloqueos = (new CitasM())->ObtenerBloqueosCalendarioM($filtros_con_hora);
    if (!is_array($bloqueos)) $bloqueos = [];

    foreach ($bloqueos as $bloq) {

        // El Doctor solo ve sus propios bloqueos
        if ($rol_sesion === 'Doctor' && (int)$bloq['id_doctor'] !== (int)$id_usuario_sesion) {
            continue;
        }

        $eventos[] = [
            'id'    => 'B' . $bloq['id'],
            'title' => 'BLOQUEADO: ' . ($bloq['motivo'] ?? ''),
            'start' => $bloq['inicio'],
            'end'   => $bloq['fin'],
            'color' => '#2c3e50',
            'tipo'  => 'bloqueo',
            'extendedProps' => [
                'motivo' => $bloq['motivo'] ?? ''
            ]
        ];
    }

    // =========================================================================
    // 5. OBTENER Y AGREGAR MANTENIMIENTOS DE CONSULTORIOS
    // =========================================================================
    $mantenimientos = (new CitasM())->ObtenerMantenimientoConsultoriosM($filtros_con_hora);
    if (!is_array($mantenimientos)) $mantenimientos = [];

    foreach ($mantenimientos as $mant) {
        $eventos[] = [
            'id'    => 'M' . $mant['id'],
            'title' => 'SEDE EN MANTENIMIENTO',
            'start' => $mant['fecha'],
            'color' => '#922b21',
            'tipo'  => 'bloqueo',
            'allDay'=> true,
            'extendedProps' => [
                'motivo' => $mant['motivo'] ?? ''
            ]
        ];
    }

    return $eventos;
}

   public function CambiarEstadoSemaforoC($id_cita, $nuevo_estado) {
        $id_usuario = $_SESSION['id'] ?? 0;
        $rol_usuario = $_SESSION['rol'] ?? 'Sistema';
        return (new CitasM())->ActualizarTiemposCitaM($id_cita, $nuevo_estado, $id_usuario, $rol_usuario);
    }

    public function CrearCitaC() {
        if (isset($_POST["crear_cita_doctor"])) {
            if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Doctor' || !isset($_SESSION['id'])) {
                return "Error de permisos: Esta acción solo está permitida para doctores.";
            }
            
            $campos_requeridos = ['id_consultorio', 'id_paciente', 'id_tratamiento', 'fecha', 'hora_inicio', 'hora_fin']; 
            foreach ($campos_requeridos as $campo) {
                if (!isset($_POST[$campo]) || empty(trim($_POST[$campo]))) return "Error: Falta el campo " . $campo;
            }

            return $this->ejecutarCreacionCita(
                $_SESSION["id"], $_POST["id_consultorio"], $_POST["id_paciente"], $_POST["id_tratamiento"], 
                $_POST["fecha"], $_POST["hora_inicio"], $_POST["hora_fin"], $_POST["id_tipo_pago"] ?? null, $_POST["id_cobertura_aplicada"] ?? null
            );
        }
        return false;
    }

    public function CrearCitaAdminC() {
        if (isset($_POST["id_consultorio"]) && $_SESSION['rol'] === 'Administrador') {
            if (empty($_POST["id_consultorio"])) {
                AlertasHelper::redirigir("calendario-admin", "Debe seleccionar un consultorio.", "danger", "mensaje_calendario");
                return;
            } 
            
            $resultado = $this->ejecutarCreacionCita(
                $_POST["id_doctor"], $_POST["id_consultorio"], $_POST["id_paciente"], $_POST["id_tratamiento"], 
                $_POST["fecha"], $_POST["hora_inicio"], $_POST["hora_fin"], $_POST["id_tipo_pago"] ?? null, $_POST["id_cobertura_aplicada"] ?? null
            );
            
            if ($resultado === true) {
                AlertasHelper::redirigir("calendario-admin", "Cita creada con éxito como Administrador.", "success", "mensaje_calendario");
            } else {
                AlertasHelper::redirigir("calendario-admin", "Error: " . $resultado, "danger", "mensaje_calendario");
            }
        }
    }

    public function CrearCitaSecretarioC() {
        if (isset($_POST["crear_cita_secretario"])) {
            $id_consultorio = ($_SESSION['rol'] === 'Secretario') ? ($_SESSION['id_consultorio'] ?? null) : ($_POST["id_consultorio"] ?? null);
            $redirect_url = $_POST['redirect_url'] ?? "calendario-citas";

            if (empty($id_consultorio)) {
                AlertasHelper::redirigir($redirect_url, "Consultorio no detectado.", "danger", "mensaje_calendario");
                return;
            }

            $resultado = $this->ejecutarCreacionCita(
                $_POST["id_doctor"], $id_consultorio, $_POST["id_paciente"], $_POST["id_tratamiento"], 
                $_POST["fecha"], $_POST["hora_inicio"], $_POST["hora_fin"], $_POST["id_tipo_pago"] ?? null, $_POST["id_cobertura_aplicada"] ?? null
            );

            if ($resultado === true) {
                AlertasHelper::redirigir($redirect_url, "Cita creada con éxito.", "success", "mensaje_calendario");
            } else {
                AlertasHelper::redirigir($redirect_url, "Error: " . $resultado, "danger", "mensaje_calendario");
            }
        }
    }

  // =========================================================================
    // CANCELAR CITA
    // =========================================================================
    public function CancelarCitaC($id_cita, $motivo_cancelacion) {
        if (!isset($_SESSION['id'])) {
            return ['error' => 'Sesion no valida.'];
        }
        
        if (!is_numeric($id_cita) || $id_cita <= 0) {
            return ['error' => 'ID de cita invalido.'];
        }
        
        $motivo_final = !empty(trim($motivo_cancelacion)) ? trim($motivo_cancelacion) : 'Cancelada sin motivo especifico.';

        try {
            $citasM = new CitasM();
            $cita_anterior = $citasM->ObtenerCitaM($id_cita);
            
            if (!$cita_anterior) {
                return ['error' => 'La cita que intenta cancelar no existe.'];
            }
            
            $rol = $_SESSION['rol'];
            $id_usr = $_SESSION['id'];
            $tiene_permiso = false;

            if ($rol === 'Administrador') { 
                $tiene_permiso = true; 
            } elseif ($rol === 'Doctor' && $cita_anterior['id_doctor'] == $id_usr) { 
                $tiene_permiso = true; 
            } elseif ($rol === 'Secretario' && isset($_SESSION['id_consultorio']) && $cita_anterior['id_consultorio'] == $_SESSION['id_consultorio']) { 
                $tiene_permiso = true; 
            }

            if (!$tiene_permiso) {
                return ['error' => 'Permiso denegado.'];
            }
            
            $exito = $citasM->CancelarCitaM($id_cita, $motivo_final, $id_usr);

            if ($exito) {
                if (class_exists('LogCitasC')) {
                    $logCitasC = new LogCitasC();
                    $logCitasC->RegistrarCambioCitaC($id_cita, 'Estado', $cita_anterior['estado'], 'Cancelada');
                    $logCitasC->RegistrarCambioCitaC($id_cita, 'Nota de Cancelacion', '', $motivo_final);
                }
                return ['success' => 'Cita cancelada correctamente.'];
            }
            
            return ['error' => 'Error inesperado al intentar cancelar la cita.'];

        } catch (Exception $e) {
            error_log("Excepcion en CancelarCitaC: " . $e->getMessage());
            return ['error' => 'Error interno del servidor.'];
        }
    }

    // =========================================================================
    // MOTOR PRIVADO: LOGS DE ACTUALIZACIÓN
    // =========================================================================

    private function generarLogsDeActualizacion($id_cita, $cita_anterior, $datosNuevos) {
        if (!class_exists('LogCitasC')) return;

        $citasM = new CitasM();
        $logCitasC = new LogCitasC(); 

        $cobAnt = $cita_anterior['id_cobertura_aplicada'] ?? $cita_anterior['id_tipo_pago'];
        $cobNue = $datosNuevos['id_cobertura_aplicada'] ?? $datosNuevos['id_tipo_pago'];
        if ($cobAnt != $cobNue) {
            $nAnt = $citasM->ObtenerNombreCoberturaCitaM($cita_anterior['id_cobertura_aplicada'], $cita_anterior['id_tipo_pago']); 
            $nNue = $citasM->ObtenerNombreCoberturaCitaM($datosNuevos['id_cobertura_aplicada'], $datosNuevos['id_tipo_pago']); 
            $logCitasC->RegistrarCambioCitaC($id_cita, 'Cobertura Asignada', $nAnt, $nNue);
        }
        
        if ($cita_anterior['id_doctor'] != $datosNuevos['id_doctor']) {
            $dAnt = (new DoctoresM())->ObtenerNombrePorIdM($cita_anterior['id_doctor']);
            $dNue = (new DoctoresM())->ObtenerNombrePorIdM($datosNuevos['id_doctor']);
            $logCitasC->RegistrarCambioCitaC($id_cita, 'Doctor Asignado', $dAnt, $dNue);
        }
        
        if ($cita_anterior['inicio'] != $datosNuevos['inicio']) {
            $logCitasC->RegistrarCambioCitaC($id_cita, 'Fecha/Hora', date('d/m/Y H:i', strtotime($cita_anterior['inicio'])), date('d/m/Y H:i', strtotime($datosNuevos['inicio'])));
        }

        if ($cita_anterior['motivo'] != $datosNuevos['motivo']) {
            $logCitasC->RegistrarCambioCitaC($id_cita, 'Motivo', $cita_anterior['motivo'], $datosNuevos['motivo']);
        }
    }

    // =========================================================================
    // ACTUALIZAR CITA
    // =========================================================================

    public function ActualizarCitaC() {
        if (isset($_POST["editar_cita_secretario"])) {
            $id_cita = $_POST["id_cita_editar"];
            $citasM = new CitasM();

            $cita_anterior = $citasM->ObtenerCitaM($id_cita);
            if (!$cita_anterior) {
                AlertasHelper::redirigir("calendario-citas", "Cita no encontrada.", "danger", "mensaje_calendario");
                return;
            }

            if ($_SESSION['rol'] === 'Secretario' && $cita_anterior['id_consultorio'] != $_SESSION['id_consultorio']) {
                AlertasHelper::redirigir("calendario-citas", "Permiso denegado.", "danger", "mensaje_calendario");
                return;
            }

            // [BLINDAJE DOCKER]: Sanitizamos variables vacías del formulario a NULL
            $id_tipo_pago_edit = empty($_POST["id_tipo_pago_editar"]) ? null : $_POST["id_tipo_pago_editar"];
            $id_cob_aplicada_edit = empty($_POST["id_cobertura_aplicada_editar"]) ? null : $_POST["id_cobertura_aplicada_editar"];

            $datosNuevos = [
                "id" => $id_cita,
                "id_doctor" => $_POST["id_doctor_editar"],
                "id_paciente" => $_POST["id_paciente_editar"],
                "id_consultorio" => $cita_anterior['id_consultorio'],
                "nyaP" => (new PacientesM())->ObtenerNombrePacienteM($_POST["id_paciente_editar"]),
                "motivo" => (new TratamientosM())->ObtenerNombreTratamientoM($_POST["id_tratamiento_editar"]),
                "inicio" => $_POST["fecha_editar"] . ' ' . $_POST["hora_inicio_editar"] . ':00',
                "fin" => $_POST["fecha_editar"] . ' ' . $_POST["hora_fin_editar"] . ':00',
                "id_tipo_pago" => $id_tipo_pago_edit,
                "id_cobertura_aplicada" => $id_cob_aplicada_edit
            ];

            $resultado = $citasM->ActualizarCitaM($datosNuevos);

            if ($resultado === true) {
                $this->generarLogsDeActualizacion($id_cita, $cita_anterior, $datosNuevos);
                AlertasHelper::redirigir("calendario-citas", "Cita reprogramada con éxito.", "success", "mensaje_calendario");
            } else {
                AlertasHelper::redirigir("calendario-citas", "Error: " . $resultado, "danger", "mensaje_calendario");
            }
        }
    }

    // =========================================================================
    // FINALIZAR CITA
    // =========================================================================

    public function FinalizarCitaC() {
        if (!isset($_POST["id_cita_finalizar"])) return ['error' => 'No se recibió el ID.'];
        
        $id_cita = $_POST["id_cita_finalizar"];
        $citasM = new CitasM();

        try {
            $cita_anterior = $citasM->ObtenerCitaM($id_cita);
            if (!$cita_anterior) throw new Exception("La cita no fue encontrada.");
            if ($_SESSION["rol"] === "Doctor" && $cita_anterior["id_doctor"] != $_SESSION["id"]) throw new Exception("No tiene permisos.");

            $paciente = (new PacientesM())->ObtenerPacienteM($cita_anterior['id_paciente']);
            $doctor = (new DoctoresM())->ObtenerDoctorM($cita_anterior['id_doctor']);
            $infoClinica = (new ClinicaM())->ObtenerDatosGlobalesM();
            $infoSede = (new ConsultoriosM())->ObtenerDatosConsultorioM($cita_anterior['id_consultorio']);

            $motivo_final = htmlspecialchars($_POST["motivo"] ?? $cita_anterior['motivo']);
            $observaciones = htmlspecialchars($_POST["observaciones"] ?? '');
            $peso = !empty($_POST["peso"]) ? $_POST["peso"] : null;
            $presion_arterial = !empty($_POST["presion_arterial"]) ? htmlspecialchars($_POST["presion_arterial"]) : null;
            $indicaciones = $_POST["indicaciones_receta"] ?? null;
            $receta_items = json_decode($_POST['receta_json'] ?? '[]', true);
            $tratamientos_aplicados_ids = $_POST["tratamientos"] ?? [];
            
            // [BLINDAJE DOCKER]: Protegiendo Finalizar Cita
            $post_tipo_pago = empty($_POST["id_tipo_pago_finalizar"]) ? null : $_POST["id_tipo_pago_finalizar"];
            $post_cobertura = empty($_POST["id_cobertura_aplicada_finalizar"]) ? null : $_POST["id_cobertura_aplicada_finalizar"];
            
            $id_tipo_pago_final = $post_tipo_pago ?? ($cita_anterior['id_tipo_pago'] ?? null);
            $id_cobertura_aplicada_final = $post_cobertura ?? ($cita_anterior['id_cobertura_aplicada'] ?? null);

            $docs = DocumentosHelper::ProcesarTextosPDF(
                $doctor, $paciente, $infoClinica, $infoSede, 
                $_POST['certificado_texto_final'] ?? '', 
                $_POST['receta_texto_final'] ?? '', 
                $observaciones, $indicaciones, $receta_items
            );

            $datosParaFinalizar = [
                'id' => $id_cita,
                'motivo' => $motivo_final,
                'observaciones' => $observaciones,
                'peso' => $peso,
                'presion_arterial' => $presion_arterial,
                'indicaciones_receta' => $indicaciones,
                'certificado_texto_final' => $docs['certificado_texto'],
                'certificado_uuid' => $docs['certificado_uuid'],
                'receta_texto_final' => $docs['receta_texto'],
                'receta_uuid' => $docs['receta_uuid'],
                'receta_json' => $_POST['receta_json'] ?? '[]',
                'id_tipo_pago' => $id_tipo_pago_final,
                'id_cobertura_aplicada' => $id_cobertura_aplicada_final
            ];

            $citasM->FinalizarCitaM($datosParaFinalizar, $receta_items, $tratamientos_aplicados_ids); 

            if (class_exists('LogCitasC')) {
                $logCitasC = new LogCitasC();
                $logCitasC->RegistrarCambioCitaC($id_cita, 'Estado', $cita_anterior['estado'], 'Completada');
                
                $cobAnt = $cita_anterior['id_cobertura_aplicada'] ?? $cita_anterior['id_tipo_pago'];
                $cobNue = $datosParaFinalizar['id_cobertura_aplicada'] ?? $datosParaFinalizar['id_tipo_pago'];
                if ($cobAnt != $cobNue) {
                    $nAnt = $citasM->ObtenerNombreCoberturaCitaM($cita_anterior['id_cobertura_aplicada'], $cita_anterior['id_tipo_pago']); 
                    $nNue = $citasM->ObtenerNombreCoberturaCitaM($datosParaFinalizar['id_cobertura_aplicada'], $datosParaFinalizar['id_tipo_pago']); 
                    $logCitasC->RegistrarCambioCitaC($id_cita, 'Cobertura Final', $nAnt, $nNue);
                }

                if ($peso) $logCitasC->RegistrarCambioCitaC($id_cita, 'Signo Vital', 'Peso registrado', $peso . ' kg');
                if ($presion_arterial) $logCitasC->RegistrarCambioCitaC($id_cita, 'Signo Vital', 'Presión Arterial', $presion_arterial);
                if ($observaciones) $logCitasC->RegistrarCambioCitaC($id_cita, 'Diagnóstico', 'Añadido', substr($observaciones, 0, 100) . '...');

                foreach ($receta_items as $item) {
                    $nom = $item['nombre_completo'] ?? ($item['nombre_recetado'] ?? 'Medicamento');
                    $desc = $nom . (!empty($item['dosis']) ? " (Dosis: " . $item['dosis'] . ")" : "");
                    $logCitasC->RegistrarCambioCitaC($id_cita, 'Receta', 'Medicamento', $desc);
                }
                if ($docs['certificado_uuid']) $logCitasC->RegistrarCambioCitaC($id_cita, 'Documento', 'Certificado', 'ID: ' . $docs['certificado_uuid']);
                if ($docs['receta_uuid']) $logCitasC->RegistrarCambioCitaC($id_cita, 'Documento', 'Receta', 'ID: ' . $docs['receta_uuid']);
            }

            return ['success' => 'Cita finalizada y documentos generados correctamente.'];

        } catch (Exception $e) {
            error_log("Error al finalizar la cita ID $id_cita: " . $e->getMessage());
            return ['error' => 'No se pudo finalizar la cita: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // EJECUCION DEL CRON
    // =========================================================================
    public function EjecutarEnvioRecordatoriosAjaxC($rol_sesion) {
        if (!in_array($rol_sesion, ['Administrador', 'Secretario'])) {
            return ['success' => false, 'error' => 'Acceso no autorizado.'];
        }

        try {
            // [BLINDAJE DOCKER]: 'PHP_BINARY' encuentra la ruta de PHP dinámica, sin importar si es Windows o Linux.
            $php_executable = defined('PHP_BINARY') ? PHP_BINARY : 'php'; 
            $script_path = ROOT_PATH . 'cron/enviar_recordatorios.php';

            if (!file_exists($script_path)) {
                return [
                    'success' => false, 
                    'error' => 'El script de envío de recordatorios no se encontró.'
                ];
            }

            $comando = escapeshellcmd($php_executable) . ' ' . escapeshellarg($script_path) . ' 2>&1';
            
            ob_start();
            passthru($comando, $return_code);
            $salida = ob_get_clean();

            if ($return_code === 0) {
                return [
                    'success' => true,
                    'message' => 'El proceso de envío de recordatorios se ha ejecutado.',
                    'log' => nl2br(htmlspecialchars($salida))
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'El script de envío falló con código de error: ' . $return_code,
                    'log' => nl2br(htmlspecialchars($salida))
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => 'Ocurrió un error al ejecutar el proceso de envío.',
                'message' => $e->getMessage()
            ];
        }
    }

    // =========================================================================
    // MÉTODOS PARA PETICIONES AJAX
    // =========================================================================
    public function ObtenerAfiliacionesPacienteAjaxC($id_paciente) {
        if ($id_paciente <= 0) {
            return ['success' => false, 'afiliaciones' => [], 'error' => 'ID de paciente inválido'];
        }
        require_once __DIR__ . '/../Modelos/PacientesM.php';
        try {
            $afiliaciones = (new PacientesM())->ObtenerAfiliacionesPacienteM($id_paciente);
            return ['success' => true, 'afiliaciones' => is_array($afiliaciones) ? $afiliaciones : []];
        } catch (Exception $ex) {
            return ['success' => false, 'afiliaciones' => [], 'error' => 'Error en consulta de afiliaciones'];
        }
    }

    public function ObtenerCitasAdminAjaxC($filtros, $rol_sesion, $id_consultorio_sesion) {
        if ($rol_sesion === 'Secretario') {
            $filtros['id_consultorio'] = $id_consultorio_sesion;
        }

        $citas = (new CitasM())->ObtenerCitasParaAdminM($filtros);
        if (!is_array($citas)) $citas = []; 

        $eventos = [];
        $colores = ['Pendiente'=>'#f39c12','Confirmada'=>'#00c0ef','Completada'=>'#00a65a','Cancelada'=>'#f56954','Ausente'=>'#8e44ad'];

        foreach ($citas as $cita) {
            $eventos[] = [
                'id'    => $cita['id'],
                'title' => ($cita['nyaP'] ?? 'Paciente'),
                'start' => $cita['inicio'],
                'end'   => $cita['fin'],
                'color' => $colores[$cita['estado']] ?? '#777',
                'extendedProps' => [
                    'paciente'      => $cita['nyaP'],
                    'doctor'        => 'Dr(a). ' . ($cita['doctor_nombre'] ?? '') . ' ' . ($cita['doctor_apellido'] ?? ''),
                    'consultorio'   => $cita['nombre_consultorio'] ?? '',
                    'motivo'        => $cita['motivo'] ?? '',
                    'estado'        => $cita['estado'] ?? '',
                    'id_consultorio'=> $cita['id_consultorio'] ?? ''
                ]
            ];
        }
        
        if (class_exists('bloqueoC') || file_exists(__DIR__ . '/bloqueoC.php')) {
            if (!class_exists('bloqueoC')) require_once __DIR__ . '/bloqueoC.php';
            if (class_exists('bloqueoC')) {
                $bloqueos = (new bloqueoC())->VerBloqueosFullCalendar($filtros);
                return array_merge($eventos, is_array($bloqueos) ? $bloqueos : []);
            }
        }
        
        // Formato limpio de Array para FullCalendar
        return $eventos; 
    }

    public function ObtenerDetallesCitaAjaxC($id_cita, $rol_sesion, $id_consultorio_sesion) {
        if ($id_cita <= 0) {
            return ['success' => false, 'error' => 'ID inválido'];
        }
        
        $cita = (new CitasM())->ObtenerCitaM($id_cita);
        if (!$cita) {
            return ['success' => false, 'error' => 'Cita no encontrada.'];
        }

        if ($rol_sesion === 'Secretario' && $cita['id_consultorio'] != $id_consultorio_sesion) {
            return ['success' => false, 'error' => 'Permiso denegado sobre esta cita.'];
        }

        return ['success' => true, 'datos' => $cita];
    }

    
}