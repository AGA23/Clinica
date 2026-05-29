<?php

class CitasC {
    

// =========================================================================
    // VIEW MODEL: PREPARACIÓN DE VISTA CALENDARIO
    // =========================================================================

    public function PrepararVistaCalendarioC(): array {
        if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Administrador", "Secretario", "Doctor"])) {
            header("Location: " . BASE_URL . "inicio");
            exit();
        }

        $s = $this->sesion();

        $datosVista = [
            'rol_sesion'                  => $s['rol'],
            'id_consultorio_sesion'       => $s['id_consultorio'],
            'id_usuario_sesion'           => $s['id'],
            'lista_completa_consultorios' => [],
            'pacientes_agenda'            => [],
            'tratamientos_disponibles'    => [],
            'presentaciones_agrupadas'    => [],
            'plantillas_certificados'     => [],
            'plantillas_recetas'          => []
        ];

        if ($s['rol'] === 'Administrador') {
            $datosVista['lista_completa_consultorios'] = (new ConsultoriosC())->ObtenerListaConsultoriosC();
        }

        $datosVista['pacientes_agenda'] = (new PacientesC())->ListarPacientesC() ?: [];

        if (class_exists('TratamientosC') && $s['rol'] === 'Doctor' && $s['id']) {
            $datosVista['tratamientos_disponibles'] = (new TratamientosC())->ListarTratamientosPorDoctorC($s['id']);
        }

        if (class_exists('MedicamentosC')) {
            $datosVista['presentaciones_agrupadas'] = (new MedicamentosC())->ObtenerPresentacionesAgrupadasC();
        }

        if (class_exists('PlantillasC')) {
            $plantillasC = new PlantillasC();
            $datosVista['plantillas_certificados'] = $plantillasC->MostrarPlantillasC('certificado');
            $datosVista['plantillas_recetas']      = $plantillasC->MostrarPlantillasC('receta');
            $datosVista['plantillas_ordenes']      = $plantillasC->MostrarPlantillasC('orden');
        }

        array_unshift($datosVista['plantillas_recetas'], [
            'id'     => 'def_receta',
            'titulo' => '★ Receta Base (Sistema)'
        ]);

        array_unshift($datosVista['plantillas_certificados'], [
            'id'     => 'def_certificado',
            'titulo' => '★ Certificado Base (Sistema)'
        ]);
        
        array_unshift($datosVista['plantillas_ordenes'], [
            'id'     => 'def_orden',
            'titulo' => '★ Orden Base (Sistema)'
        ]);
        return $datosVista;
    }
    // =========================================================================
    // HELPERS PRIVADOS
    // =========================================================================

    /**
     * Devuelve datos de sesión del usuario actual como array tipado.
     */
    private function sesion(): array {
        return [
            'id'             => (int)($_SESSION['id']             ?? 0),
            'rol'            => (string)($_SESSION['rol']         ?? ''),
            'id_consultorio' => (int)($_SESSION['id_consultorio'] ?? 0),
        ];
    }

    /**
     * Valida un ID entero positivo.
     * Retorna el entero, o lanza InvalidArgumentException si es inválido.
     */
    private function validarId(mixed $valor, string $nombre = 'ID'): int {
        $id = filter_var($valor, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            throw new InvalidArgumentException("{$nombre} inválido.");
        }
        return $id;
    }

    /**
     * Convierte "" / "0" / false / "null" a null para columnas nullable de BD.
     */
    private function normalizarNull(mixed $valor): mixed {
        return ($valor === '' || $valor === '0' || $valor === false || $valor === 'null') ? null : $valor;
    }

    /**
     * Verifica que el usuario de sesión tiene permiso de operar sobre $cita.
     * Retorna true, o lanza una Exception con el mensaje de error.
     */
   private function verificarPropiedadCita(array $cita): void {
        $s = $this->sesion();
        
        // Fíjate que ahora es solo "return;"
        if ($s['rol'] === 'Administrador') return;
        if ($s['rol'] === 'Doctor'     && $cita['id_doctor']     == $s['id'])             return;
        if ($s['rol'] === 'Secretario' && $cita['id_consultorio'] == $s['id_consultorio']) return;
        
        throw new Exception("Permiso denegado sobre esta cita.");
    }

    // =========================================================================
    // MOTOR PRIVADO: CREACIÓN
    // =========================================================================

    /**
     * Crea la cita con fin = NULL.
     * hora_fin se ignora — el fin real lo escribe FinalizarCitaC().
     * Lanza Exception si falla la base de datos.
     */
    private function ejecutarCreacionCita(
        int $id_doctor, int $id_consultorio, int $id_paciente, int $id_tratamiento,
        string $fecha, string $hora_inicio,
        mixed $id_tipo_pago, mixed $id_cobertura_aplicada
    ): void {
        $datosCita = [
            'id_doctor'             => $id_doctor,
            'id_consultorio'        => $id_consultorio,
            'id_paciente'           => $id_paciente,
            'motivo'                => (new TratamientosM())->ObtenerNombreTratamientoM($id_tratamiento),
            'inicio'                => $fecha . ' ' . $hora_inicio . ':00',
            'estado'                => 'Pendiente',
            'observaciones'         => '',
            'id_tipo_pago'          => $this->normalizarNull($id_tipo_pago),
            'id_cobertura_aplicada' => $this->normalizarNull($id_cobertura_aplicada),
        ];

        // Se elimina el parámetro de tabla, delegando la responsabilidad al modelo
        (new CitasM())->CrearCitaM($datosCita);

        $id_nueva = (int)ConexionBD::getInstancia()->lastInsertId();
        $this->registrarLogCreacionCita($id_nueva, $datosCita);

        // Asociar tratamiento a la cita recién creada
        if ($id_tratamiento > 0) {
            (new CitasM())->AsociarTratamientosACita($id_nueva, [$id_tratamiento]);
        }
    }

    private function registrarLogCreacionCita(int $id_nueva_cita, array $datosCita): void {
        if (!class_exists('LogCitasC')) return;
        $nombreDoctor   = (new DoctoresM())->ObtenerNombrePorIdM($datosCita['id_doctor']);
        $nombrePaciente = (new CitasM())->obtenerNombrePaciente($datosCita['id_paciente']);
        $desc = "Cita creada para '{$nombrePaciente}' con Dr(a). '{$nombreDoctor}'. Motivo: " . $datosCita['motivo'];
        (new LogCitasC())->RegistrarCambioCitaC($id_nueva_cita, 'Creación de Cita', 'N/A', $desc);
    }

    // =========================================================================
    // MÉTODOS PÚBLICOS DE CREACIÓN
    // =========================================================================

    public function CrearCitaC(array $datosPost): bool|string {
        if (!isset($datosPost['crear_cita_doctor'])) return false;

        $s = $this->sesion();
        if ($s['rol'] !== 'Doctor' || $s['id'] <= 0) {
            return "Error de permisos: solo doctores pueden usar esta acción.";
        }

        foreach (['id_consultorio','id_paciente','id_tratamiento','fecha','hora_inicio'] as $campo) {
            if (empty($datosPost[$campo])) return "Falta el campo: {$campo}";
        }

        try {
            $this->ejecutarCreacionCita(
                $s['id'],
                (int)$datosPost['id_consultorio'],
                (int)$datosPost['id_paciente'],
                (int)$datosPost['id_tratamiento'],
                $datosPost['fecha'],
                $datosPost['hora_inicio'],
                $datosPost['id_tipo_pago']          ?? null,
                $datosPost['id_cobertura_aplicada'] ?? null
            );
            return true;
        } catch (Exception $e) {
            error_log("Error en CrearCitaC: " . $e->getMessage());
            return "Error al agendar: " . $e->getMessage();
        }
    }

    public function CrearCitaAdminC(array $datosPost): void {
        if (!isset($datosPost['id_consultorio'])) return;

        $s = $this->sesion();
        if ($s['rol'] !== 'Administrador') return;

        if (empty($datosPost['id_consultorio'])) {
            AlertasHelper::redirigir('calendario-admin', 'Debe seleccionar un consultorio.', 'danger', 'mensaje_calendario');
            return;
        }

        try {
            $this->ejecutarCreacionCita(
                (int)$datosPost['id_doctor'],
                (int)$datosPost['id_consultorio'],
                (int)$datosPost['id_paciente'],
                (int)$datosPost['id_tratamiento'],
                $datosPost['fecha'],
                $datosPost['hora_inicio'],
                $datosPost['id_tipo_pago']          ?? null,
                $datosPost['id_cobertura_aplicada'] ?? null
            );
            AlertasHelper::redirigir('calendario-admin', 'Cita creada con éxito.', 'success', 'mensaje_calendario');
        } catch (Exception $e) {
            error_log("Error en CrearCitaAdminC: " . $e->getMessage());
            AlertasHelper::redirigir('calendario-admin', 'Error: ' . $e->getMessage(), 'danger', 'mensaje_calendario');
        }
    }

    public function CrearCitaSecretarioC(array $datosPost): void {
        if (!isset($datosPost['crear_cita_secretario'])) return;

        $s = $this->sesion();
        $redirect = $datosPost['redirect_url'] ?? 'calendario-citas';

        $id_consultorio = ($s['rol'] === 'Secretario') ? $s['id_consultorio'] : (int)($datosPost['id_consultorio'] ?? 0);

        if ($id_consultorio <= 0) {
            AlertasHelper::redirigir($redirect, 'Consultorio no detectado.', 'danger', 'mensaje_calendario');
            return;
        }

        try {
            $this->ejecutarCreacionCita(
                (int)$datosPost['id_doctor'],
                $id_consultorio,
                (int)$datosPost['id_paciente'],
                (int)$datosPost['id_tratamiento'],
                $datosPost['fecha'],
                $datosPost['hora_inicio'],
                $datosPost['id_tipo_pago']          ?? null,
                $datosPost['id_cobertura_aplicada'] ?? null
            );
            AlertasHelper::redirigir($redirect, 'Cita creada con éxito.', 'success', 'mensaje_calendario');
        } catch (Exception $e) {
            error_log("Error en CrearCitaSecretarioC: " . $e->getMessage());
            AlertasHelper::redirigir($redirect, 'Error: ' . $e->getMessage(), 'danger', 'mensaje_calendario');
        }
    }

    

    // =========================================================================
    // LECTURA
    // =========================================================================

    public function VerCitasC(): array {
        $s = $this->sesion();
        $id_con = ($s['rol'] === 'Secretario') ? $s['id_consultorio'] : null;
        return CitasM::VerTodasLasCitasM($id_con);
    }

    public function VerCitasPacienteC(int $id_paciente): array {
        return (new CitasM())->VerCitasPacienteM($id_paciente);
    }

    public function ObtenerCitaC(mixed $id_cita): array|false {
        try {
            return (new CitasM())->ObtenerCitaM($this->validarId($id_cita));
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function VerCitasDoctorC(int $id_doctor): array {
        return (new CitasM())->VerCitasDoctorM($id_doctor);
    }

    public function VerHistorialClinicoC(array $filtros): array {
        $s = $this->sesion();
        $citas = (new CitasM())->BuscarEnHistorialM($filtros, $s['rol'], $s['id'], $s['id_consultorio']);
        
        $paciente_info = null;
        
        // Si encontró citas y buscamos a alguien específico, extraemos los datos de ese paciente
        if (!empty($citas) && !empty($filtros['palabra_clave'])) {
            $id_paciente_encontrado = $citas[0]['id_paciente'];
            $pacientesM = new PacientesM();
            
            // 1. Traemos los datos básicos del paciente
            $paciente_info = $pacientesM->ObtenerPacienteM($id_paciente_encontrado);
            
            // 2. Traemos las condiciones clínicas y las "inyectamos" en el arreglo del paciente
            if ($paciente_info) {
                // Nota: Verifica si en tu base de datos el tipo está en singular ('Alergia') o plural ('Alergias')
                $paciente_info['alergias']     = $pacientesM->ObtenerCondicionesClinicasM($id_paciente_encontrado, 'Alergia');
                $paciente_info['enfermedades'] = $pacientesM->ObtenerCondicionesClinicasM($id_paciente_encontrado, 'Enfermedad');
            }
        }

        // Empaquetamos la respuesta para la vista
        return [
            'paciente' => $paciente_info,
            'citas'    => $citas
        ];
    }

    public function ListarDoctoresParaAgendaC(): array {
        $s = $this->sesion();
        if ($s['rol'] === 'Administrador') {
            return (new DoctoresM())->ListarDoctoresM();
        }
        if ($s['rol'] === 'Secretario' && $s['id_consultorio'] > 0) {
            return (new DoctoresM())->ListarDoctoresPorConsultorioM($s['id_consultorio']);
        }
        return [];
    }

    public function ObtenerHorariosDisponiblesC(int $id_doctor, string $fecha): array {
        return (new CitasM())->ObtenerHorariosDisponiblesM($id_doctor, $fecha);
    }

    public function ObtenerNombreCoberturaC(int $idCita): array {
        $citasM = new CitasM();
        $datos  = $citasM->ObtenerIdsPagoCitaM('citas', $idCita);
        if (!$datos) {
            return ['success' => false, 'error' => 'Cita no encontrada.'];
        }
        return [
            'success' => true,
            'data'    => ['nombre' => $citasM->ObtenerNombreCoberturaCitaM(
                $datos['id_cobertura_aplicada'],
                $datos['id_tipo_pago']
            )],
        ];
    }

    public function MarcarAusentesAutomaticoC(): int {
        return (new CitasM())->MarcarAusentesAutomaticoM();
    }

    // =========================================================================
    // CALENDARIO (FULLCALENDAR)
    // =========================================================================

    /**
     * Construye el array de eventos para FullCalendar.
     *
     * SEMÁFORO v2: basado únicamente en estado + timestamp actual.
     * NO depende de fin estimado para calcular retrasos.
     *
     * Evento sin 'end' cuando fin = NULL → FullCalendar lo muestra como punto.
     */
    public function ListarCitasCalendarioC(array $filtros, ?string $rol_sesion = null, ?int $id_usuario_sesion = null): array {
        $filtros_hora = $filtros;
        $filtros_hora['start'] = $filtros['start'] . ' 00:00:00';
        $filtros_hora['end']   = $filtros['end']   . ' 23:59:59';

        $citas = (new CitasM())->ListarCitasCalendarioM($filtros);
        if (!is_array($citas)) $citas = [];

        $eventos = [];
        $ahora   = new DateTime();

        foreach ($citas as $cita) {
            // Doctor solo ve sus propias citas
            if ($rol_sesion === 'Doctor' && (int)$cita['id_doctor'] !== $id_usuario_sesion) continue;

            $inicio  = new DateTime($cita['inicio']);
            $estado  = $cita['estado'] ?? 'Pendiente';
            $retraso = 'NO';

            // ── Semáforo v2: color según estado, sin depender de fin estimado ──
            $color = match(true) {
                in_array($estado, ['Completada', 'Finalizada']) => '#27ae60',   // Verde
                $estado === 'En Curso' && $ahora > $inicio      => '#e67e22',   // Naranja — atrasado
                $estado === 'En Curso'                          => '#2980b9',   // Azul — atendiendo
                $estado === 'En Espera' && $ahora > $inicio     => '#c0392b',   // Rojo — lleva rato esperando
                $estado === 'En Espera'                         => '#d68910',   // Naranja — llegó y espera
                $estado === 'Ausente'                           => '#8c6b9e',   // Púrpura
                $estado === 'Cancelada'                         => '#34495e',   // Gris oscuro
                default                                         => '#647687',   // Gris pizarra (Pendiente)
            };

            if (($estado === 'En Espera' || $estado === 'En Curso') && $ahora > $inicio) {
                $retraso = 'SI';
            }

            // ── Construir evento ─────────────────────────────────────────────
            $evento = [
                'id'    => (int)$cita['id'],
                'title' => trim($cita['apellido_p'] . ' ' . $cita['nombre_p']),
                'start' => $cita['inicio'],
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
                ],
            ];

            // Solo agregar 'end' si fin no es NULL (evita calcular duración en frontend)
            if (!empty($cita['fin'])) {
                $evento['end'] = $cita['fin'];
            }

            $eventos[] = $evento;
        }

      // ── Bloqueos ─────────────────────────────────────────────────────────
        $bloqueos = (new CitasM())->ObtenerBloqueosCalendarioM($filtros_hora);
        foreach ((is_array($bloqueos) ? $bloqueos : []) as $bloq) {
            if ($rol_sesion === 'Doctor' && (int)$bloq['id_doctor'] !== $id_usuario_sesion) continue;
            
            $nombreDocCompleto = trim(($bloq['doctor_apellido'] ?? '') . ' ' . ($bloq['doctor_nombre'] ?? ''));
            
            // LÓGICA DE MATRÍCULAS: Priorizamos la Nacional, si no, la Provincial.
            $matNacional   = trim($bloq['matricula_nacional'] ?? '');
            $matProvincial = trim($bloq['matricula_provincial'] ?? '');
            
            if ($matNacional !== '') {
                $textoMatricula = 'Nacional: ' . $matNacional;
            } elseif ($matProvincial !== '') {
                $textoMatricula = 'Provincial: ' . $matProvincial;
            } else {
                $textoMatricula = 'No requerida / No registrada';
            }
            
            $eventos[] = [
                'id'    => 'B' . $bloq['id'],
                'title' => 'BLOQUEADO: ' . ($bloq['motivo'] ?? 'Sin motivo'),
                'start' => $bloq['inicio'],
                'end'   => $bloq['fin'],
                'color' => '#2c3e50',
                'tipo'  => 'bloqueo',
                'extendedProps' => [
                    'motivo'      => $bloq['motivo'] ?? 'Sin especificar',
                    'doctor'      => $nombreDocCompleto,
                    'matricula'   => $textoMatricula, // Pasamos el texto ya formateado
                    'consultorio' => $bloq['consultorio_nombre'] ?? 'Sede Principal'
                ],
            ];
        }

        // ── Mantenimientos ───────────────────────────────────────────────────
        $mantenimientos = (new CitasM())->ObtenerMantenimientoConsultoriosM($filtros_hora);
        foreach ((is_array($mantenimientos) ? $mantenimientos : []) as $mant) {
            $eventos[] = [
                'id'     => 'M' . $mant['id'],
                'title'  => 'SEDE EN MANTENIMIENTO',
                'start'  => $mant['fecha'],
                'color'  => '#922b21',
                'tipo'   => 'bloqueo',
                'allDay' => true,
                'extendedProps' => ['motivo' => $mant['motivo'] ?? ''],
            ];
        }

        return $eventos;
    }

    // =========================================================================
    // SEMÁFORO
    // =========================================================================

    /**
     * Cambia estado del semáforo validando propiedad de la cita.
     */
    public function CambiarEstadoSemaforoC(int $id_cita, string $nuevo_estado): array {
        try {
            $s    = $this->sesion();
            $cita = (new CitasM())->ObtenerCitaM($id_cita);
            if (!$cita) return ['success' => false, 'error' => 'Cita no encontrada.'];

            $this->verificarPropiedadCita($cita);

            return (new CitasM())->ActualizarTiemposCitaM($id_cita, $nuevo_estado, $s['id'], $s['rol']);
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // =========================================================================
    // CANCELAR CITA
    // =========================================================================

    public function CancelarCitaC(mixed $id_cita, string $motivo_cancelacion): array {
        try {
            $id   = $this->validarId($id_cita, 'ID de cita');
            $s    = $this->sesion();
            if ($s['id'] <= 0) return ['success' => false, 'error' => 'Sesión no válida.'];

            $citasM = new CitasM();
            $cita   = $citasM->ObtenerCitaM($id);
            if (!$cita) return ['success' => false, 'error' => 'Cita no encontrada.'];

            $this->verificarPropiedadCita($cita);

            $motivo_final = trim($motivo_cancelacion) ?: 'Sin motivo indicado.';
            $citasM->CancelarCitaM($id, $motivo_final, $s['id']);

            if (class_exists('LogCitasC')) {
                $log = new LogCitasC();
                $log->RegistrarCambioCitaC($id, 'Estado', $cita['estado'], 'Cancelada');
                $log->RegistrarCambioCitaC($id, 'Nota de Cancelación', '', $motivo_final);
            }

            return ['success' => true, 'data' => ['mensaje' => 'Cita cancelada correctamente.']];
        } catch (InvalidArgumentException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (Exception $e) {
            error_log("Excepción en CancelarCitaC: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // =========================================================================
    // ACTUALIZAR / REPROGRAMAR CITA
    // =========================================================================

 public function ActualizarCitaC(array $datosPost): void {
        if (!isset($datosPost['editar_cita_secretario'])) return;

        $citasM     = new CitasM();
        $id_cita    = (int)($datosPost['id_cita_editar'] ?? 0);
        $redirect   = 'calendario-citas';

        $cita_anterior = $citasM->ObtenerCitaM($id_cita);
        if (!$cita_anterior) {
            AlertasHelper::redirigir($redirect, 'Cita no encontrada.', 'danger', 'mensaje_calendario');
            return;
        }

        try { 
            $this->verificarPropiedadCita($cita_anterior); 

            $datosNuevos = [
                'id'                    => $id_cita,
                'id_doctor'             => (int)$datosPost['id_doctor_editar'],
                'id_paciente'           => (int)$datosPost['id_paciente_editar'],
                'id_consultorio'        => $cita_anterior['id_consultorio'], // inmutable
                'motivo'                => (new TratamientosM())->ObtenerNombreTratamientoM($datosPost['id_tratamiento_editar']),
                'inicio'                => $datosPost['fecha_editar'] . ' ' . $datosPost['hora_inicio_editar'] . ':00',
                'id_tipo_pago'          => $this->normalizarNull($datosPost['id_tipo_pago_editar']          ?? null),
                'id_cobertura_aplicada' => $this->normalizarNull($datosPost['id_cobertura_aplicada_editar'] ?? null),
            ];

            // Delegamos la actualización; si falla lanzará excepción
            $citasM->ActualizarCitaM($datosNuevos);
            
            $this->generarLogsDeActualizacion($id_cita, $cita_anterior, $datosNuevos);
            AlertasHelper::redirigir($redirect, 'Cita reprogramada con éxito.', 'success', 'mensaje_calendario');

        } catch (Exception $e) {
            error_log("Error en ActualizarCitaC: " . $e->getMessage());
            AlertasHelper::redirigir($redirect, 'Error: ' . $e->getMessage(), 'danger', 'mensaje_calendario');
        }
    }

    

    // =========================================================================
    // FINALIZAR CITA (Formulario Médico)
    // =========================================================================

    public function FinalizarCitaC(array $datosPost): array {
        $s = $this->sesion();
        if ($s['rol'] !== 'Doctor') {
            return ['success' => false, 'error' => 'Permiso denegado: Solo el personal médico puede finalizar citas y emitir documentos.'];
        }

        if (empty($datosPost['id_cita_finalizar'])) {
            return ['success' => false, 'error' => 'No se recibió el ID de la cita.'];
        }

        $id_cita = (int)$datosPost['id_cita_finalizar'];
        $citasM  = new CitasM();

        try {
            $cita_anterior = $citasM->ObtenerCitaM($id_cita);
            if (!$cita_anterior) throw new Exception('La cita no fue encontrada.');

            $this->verificarPropiedadCita($cita_anterior);

            $paciente    = (new PacientesM())->ObtenerPacienteM($cita_anterior['id_paciente']) ?: [];
            $doctor      = (new DoctoresM())->ObtenerDoctorM($cita_anterior['id_doctor']) ?: [];
            $infoClinica = (new ClinicaM())->ObtenerDatosGlobalesM() ?: [];
            $infoSede    = (new ConsultoriosM())->ObtenerDatosConsultorioM($cita_anterior['id_consultorio']) ?: [];

            $motivo_final     = htmlspecialchars($datosPost['motivo'] ?? $cita_anterior['motivo']);
            $observaciones    = htmlspecialchars($datosPost['observaciones'] ?? '');
            $peso             = !empty($datosPost['peso']) ? $datosPost['peso'] : null;
            $presion_arterial = !empty($datosPost['presion_arterial']) ? htmlspecialchars($datosPost['presion_arterial']) : null;
            $indicaciones     = $datosPost['indicaciones_receta'] ?? null;
            
            $receta_items     = json_decode($datosPost['receta_json'] ?? '[]', true);
            $tratamientos_ids = $datosPost['tratamientos'] ?? [];

            // ARQUITECTURA: Ya no creamos HTML aquí. Se lo pedimos al Helper de Documentos.
            $receta_html = DocumentosHelper::GenerarHtmlReceta($receta_items);

            // Evaluamos las coberturas
            $id_tipo_pago_final        = $this->normalizarNull($datosPost['id_tipo_pago_finalizar'] ?? null)
                                         ?? $this->normalizarNull($cita_anterior['id_tipo_pago'] ?? null);
            $id_cobertura_final        = $this->normalizarNull($datosPost['id_cobertura_aplicada_finalizar'] ?? null)
                                         ?? $this->normalizarNull($cita_anterior['id_cobertura_aplicada'] ?? null);

            // -------------------------------------------------------------------
            // INYECCIÓN DE DATOS DE LA OBRA SOCIAL PARA LOS PLACEHOLDERS
            // -------------------------------------------------------------------
              $paciente['numero_afiliado'] = !empty($paciente['numero_afiliado']) 
                                            ? $paciente['numero_afiliado'] 
                                            : (!empty($paciente['nro_afiliado']) ? $paciente['nro_afiliado'] : 'S/D');

            // 2. Plan del paciente
            $paciente['plan'] = !empty($paciente['plan']) ? $paciente['plan'] : 'S/D';

            // 3. Nombre de la Obra Social
            if (!empty($paciente['nombre_obra_social'])) {
                $paciente['nombre_obra_social'] = $paciente['nombre_obra_social'];
            } elseif (!empty($paciente['obra_social'])) {
                $paciente['nombre_obra_social'] = $paciente['obra_social'];
            } elseif (!empty($id_tipo_pago_final)) {
                // Si el paciente no tiene obra social en su perfil, usamos el tipo de pago que seleccionó el doctor
                $paciente['nombre_obra_social'] = $citasM->ObtenerNombreCoberturaCitaM(null, $id_tipo_pago_final);
            } else {
                $paciente['nombre_obra_social'] = 'Particular';
            }
            // -------------------------------------------------------------------

            // Generamos los documentos (Se pasa la orden médica y ahora `$paciente` lleva su obra social)
            $docs = DocumentosHelper::ProcesarTextosPDF(
                $doctor, $paciente, $infoClinica, $infoSede,
                $datosPost['certificado_texto_final'] ?? '',
                $datosPost['receta_texto_final']      ?? '',
                $observaciones, $indicaciones, $receta_html,
                $datosPost['orden_texto_final']       ?? ''
            );

            // Fallback para Orden Médica
            $ordenTextoFinal = $docs['orden_texto'] ?? (!empty($datosPost['orden_texto_final']) ? $datosPost['orden_texto_final'] : null);
            $ordenUuidFinal  = $docs['orden_uuid']  ?? ($ordenTextoFinal ? sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000, mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)) : null);

            $datosParaFinalizar = [
                'id'                      => $id_cita,
                'motivo'                  => $motivo_final,
                'observaciones'           => $observaciones,
                'peso'                    => $peso,
                'presion_arterial'        => $presion_arterial,
                'indicaciones_receta'     => $indicaciones,
                'certificado_texto_final' => $docs['certificado_texto'] ?? null,
                'certificado_uuid'        => $docs['certificado_uuid'] ?? null,
                'receta_texto_final'      => $docs['receta_texto'] ?? null,
                'receta_uuid'             => $docs['receta_uuid'] ?? null,
                'orden_texto_final'       => $ordenTextoFinal,           
                'orden_uuid'              => $ordenUuidFinal,            
                'receta_json'             => $datosPost['receta_json'] ?? '[]',
                'id_tipo_pago'            => $id_tipo_pago_final,
                'id_cobertura_aplicada'   => $id_cobertura_final,
            ];

            $citasM->FinalizarCitaM($datosParaFinalizar, $receta_items, $tratamientos_ids);

            // Logs
            if (class_exists('LogCitasC')) {
                $log = new LogCitasC();
                $log->RegistrarCambioCitaC($id_cita, 'Estado', $cita_anterior['estado'], 'Completada');

                $cobAnt = $cita_anterior['id_cobertura_aplicada'] ?? $cita_anterior['id_tipo_pago'];
                $cobNue = $datosParaFinalizar['id_cobertura_aplicada'] ?? $datosParaFinalizar['id_tipo_pago'];
                if ($cobAnt != $cobNue) {
                    $nAnt = $citasM->ObtenerNombreCoberturaCitaM($cita_anterior['id_cobertura_aplicada'], $cita_anterior['id_tipo_pago']);
                    $nNue = $citasM->ObtenerNombreCoberturaCitaM($datosParaFinalizar['id_cobertura_aplicada'], $datosParaFinalizar['id_tipo_pago']);
                    $log->RegistrarCambioCitaC($id_cita, 'Cobertura Final', $nAnt, $nNue);
                }
                if ($peso)             $log->RegistrarCambioCitaC($id_cita, 'Signo Vital', 'Peso', $peso . ' kg');
                if ($presion_arterial) $log->RegistrarCambioCitaC($id_cita, 'Signo Vital', 'Presión', $presion_arterial);
                if ($observaciones)    $log->RegistrarCambioCitaC($id_cita, 'Diagnóstico', 'Añadido', substr($observaciones, 0, 100));
                
                foreach ($receta_items as $item) {
                    $nom = $item['nombre_completo'] ?? ($item['nombre_recetado'] ?? 'Medicamento');
                    $log->RegistrarCambioCitaC($id_cita, 'Receta', 'Medicamento', $nom . (!empty($item['dosis']) ? " ({$item['dosis']})" : ''));
                }
                
                if (!empty($docs['certificado_uuid'])) $log->RegistrarCambioCitaC($id_cita, 'Documento', 'Certificado', 'ID: ' . $docs['certificado_uuid']);
                if (!empty($docs['receta_uuid']))      $log->RegistrarCambioCitaC($id_cita, 'Documento', 'Receta',       'ID: ' . $docs['receta_uuid']);
                if (!empty($ordenUuidFinal))           $log->RegistrarCambioCitaC($id_cita, 'Documento', 'Orden Médica', 'ID: ' . $ordenUuidFinal); 
            }

            return ['success' => true, 'data' => ['mensaje' => 'Cita finalizada y documentos generados correctamente.']];
        } catch (Exception $e) {
            error_log("Error al finalizar la cita ID {$id_cita}: " . $e->getMessage());
            return ['success' => false, 'error' => 'No se pudo finalizar la cita: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // AJAX: DETALLES DE CITA
    // =========================================================================
    public function ObtenerDoctoresPorConsultorioC(int $id_consultorio): array {
        try {
            if ($id_consultorio <= 0) {
                return ['success' => true, 'data' => ['doctores' => []]];
            }
            
            // Respetamos tu lógica original para traer doctores
            $metodo = method_exists('DoctoresM', 'ListarDoctoresPorConsultorioM') ? 'ListarDoctoresPorConsultorioM' : 'ListarDoctoresM';
            $doctores = ($metodo === 'ListarDoctoresPorConsultorioM') 
                        ? DoctoresM::$metodo($id_consultorio) 
                        : (new DoctoresM())->ListarDoctoresM();
                        
            return [
                'success' => true, 
                'data'    => ['doctores' => is_array($doctores) ? $doctores : []]
            ];
        } catch (Exception $e) {
            error_log("Error en ObtenerDoctoresPorConsultorioC: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error al cargar doctores.'];
        }
    }

    public function ObtenerTratamientosPorConsultorioC(int $id_consultorio): array {
        try {
            if ($id_consultorio <= 0) {
                return ['success' => true, 'data' => ['tratamientos' => []]];
            }
            
            // Llamada al modelo de tratamientos
            $tratamientos = TratamientosM::ObtenerTratamientosPorConsultorioM($id_consultorio);
            
            return [
                'success' => true, 
                'data'    => ['tratamientos' => is_array($tratamientos) ? $tratamientos : []]
            ];
        } catch (Exception $e) {
            error_log("Error en ObtenerTratamientosPorConsultorioC: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error al cargar tratamientos.'];
        }
    }

    public function ObtenerDetallesCitaAjaxC(mixed $id_cita, string $rol_sesion, int $id_consultorio_sesion): array {
        try {
            $id   = $this->validarId($id_cita, 'ID de cita');
            $cita = (new CitasM())->ObtenerCitaM($id);
            if (!$cita) return ['success' => false, 'error' => 'Cita no encontrada.'];

            if ($rol_sesion === 'Secretario' && $cita['id_consultorio'] != $id_consultorio_sesion) {
                return ['success' => false, 'error' => 'Permiso denegado sobre esta cita.'];
            }

            return ['success' => true, 'data' => $cita];
        } catch (InvalidArgumentException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function ObtenerAfiliacionesPacienteAjaxC(int $id_paciente): array {
        if ($id_paciente <= 0) return ['success' => false, 'error' => 'ID de paciente inválido.'];
        try {
            $afiliaciones = (new PacientesM())->ObtenerAfiliacionesPacienteM($id_paciente);
            return ['success' => true, 'data' => ['afiliaciones' => is_array($afiliaciones) ? $afiliaciones : []]];
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Error al consultar afiliaciones.'];
        }
    }

    // =========================================================================
    // CRON: RECORDATORIOS
    // =========================================================================

    public function EjecutarEnvioRecordatoriosAjaxC(string $rol_sesion): array {
        if (!in_array($rol_sesion, ['Administrador', 'Secretario'])) {
            return ['success' => false, 'error' => 'Acceso no autorizado.'];
        }
        try {
            $php    = defined('PHP_BINARY') ? PHP_BINARY : 'php';
            $script = ROOT_PATH . 'cron/enviar_recordatorios.php';

            if (!file_exists($script)) {
                return ['success' => false, 'error' => 'Script de recordatorios no encontrado.'];
            }

            ob_start();
            passthru(escapeshellcmd($php) . ' ' . escapeshellarg($script) . ' 2>&1', $code);
            $salida = ob_get_clean();

            return $code === 0
                ? ['success' => true, 'data' => ['log' => nl2br(htmlspecialchars($salida))]]
                : ['success' => false, 'error' => "Script falló (código {$code}).", 'data' => ['log' => nl2br(htmlspecialchars($salida))]];
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Error al ejecutar recordatorios: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // MOTOR PRIVADO: LOGS DE ACTUALIZACIÓN
    // =========================================================================

    private function generarLogsDeActualizacion(int $id_cita, array $anterior, array $nuevo): void {
        if (!class_exists('LogCitasC')) return;
        $citasM = new CitasM();
        $log    = new LogCitasC();

        $cobAnt = $anterior['id_cobertura_aplicada'] ?? $anterior['id_tipo_pago'];
        $cobNue = $nuevo['id_cobertura_aplicada']    ?? $nuevo['id_tipo_pago'];
        if ($cobAnt != $cobNue) {
            $log->RegistrarCambioCitaC($id_cita, 'Cobertura',
                $citasM->ObtenerNombreCoberturaCitaM($anterior['id_cobertura_aplicada'], $anterior['id_tipo_pago']),
                $citasM->ObtenerNombreCoberturaCitaM($nuevo['id_cobertura_aplicada'],    $nuevo['id_tipo_pago'])
            );
        }
        if ($anterior['id_doctor'] != $nuevo['id_doctor']) {
            $dm = new DoctoresM();
            $log->RegistrarCambioCitaC($id_cita, 'Doctor',
                $dm->ObtenerNombrePorIdM($anterior['id_doctor']),
                $dm->ObtenerNombrePorIdM($nuevo['id_doctor'])
            );
        }
        if ($anterior['inicio'] !== $nuevo['inicio']) {
            $log->RegistrarCambioCitaC($id_cita, 'Fecha/Hora',
                date('d/m/Y H:i', strtotime($anterior['inicio'])),
                date('d/m/Y H:i', strtotime($nuevo['inicio']))
            );
        }
        if (($anterior['motivo'] ?? '') !== ($nuevo['motivo'] ?? '')) {
            $log->RegistrarCambioCitaC($id_cita, 'Motivo', $anterior['motivo'], $nuevo['motivo']);
        }
    }
}
