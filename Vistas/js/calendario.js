$(function () {
    var $calGlobal = $('#calendario-maestro');

    try {
        $('#modal-nueva-cita .select2').select2({ dropdownParent: $('#modal-nueva-cita'), width: '100%', placeholder: "Buscar..." });
        $('#modal-editar-cita .select2').select2({ dropdownParent: $('#modal-editar-cita'), width: '100%', placeholder: "Buscar..." });
        $('.select2').select2({ width: '100%', language: "es" });
    } catch (e) {
        console.warn("Select2 no cargado: " + e.message);
    }

    function refrescarAgendaGlobal() {
        $calGlobal.fullCalendar('refetchEvents');
    }

    // ============================================================================
    // 1. CARGA DINÁMICA DE CONFIGURACIÓN Y CALENDARIO
    // ============================================================================
    function cargarCalendarioDinamico() {
        $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerConfiguracionClinica' }, function (config) {

            var apertura = config.apertura || "08:00:00";
            var cierre   = config.cierre   || "20:00:00";
            var ahora    = moment().format("HH:mm:ss");
            var mostrarIndicador = (ahora >= apertura && ahora <= cierre);

            // Destruir instancia previa si existe
            if ($calGlobal.data('fullCalendar')) {
                $calGlobal.fullCalendar('destroy');
            }

            $calGlobal.fullCalendar({
                header: {
                    left:   'prev,next today',
                    center: 'title',
                    right:  'month,agendaWeek,agendaDay'
                },
                locale:       'es',
                defaultView:  'month',
                navLinks:     false,
                selectable:   false,
                selectHelper: false,
                nowIndicator: mostrarIndicador,
                minTime:      apertura,
                maxTime:      cierre,
                businessHours: {
                    dow:   [1, 2, 3, 4, 5, 6],
                    start: apertura,
                    end:   cierre
                },

                events: function (start, end, timezone, callback) {
                    $.ajax({
                        url:      BASE_URL + 'Ajax/citasA.php',
                        dataType: 'json',
                        data: {
                            action:         'obtenerCitasAdmin',
                            id_consultorio: $('#filtro-consultorio').val(),
                            id_doctor:      $('#filtro-doctor').val(),
                            paciente:       $('#filtro-paciente').val(),
                            estado:         $('#filtro-estado').val(),
                            start:          start.format('YYYY-MM-DD'),
                            end:            end.format('YYYY-MM-DD')
                        },
                        success: function (doc) {
                            callback(Array.isArray(doc) ? doc : (doc.citas || []));
                        },
                        error: function () {
                            console.error('Error al cargar eventos del calendario.');
                            callback([]);
                        }
                    });
                },

                dayClick: function (date, jsEvent, view) {
                    abrirResumenDiario(date.format('YYYY-MM-DD'));
                },

                eventClick: function (calEvent) {
                    if (calEvent.tipo === 'bloqueo') return;
                    mostrarDetalleCita(calEvent);
                },

                eventRender: function (event, element) {
                    if (event.tipo === 'cita') {
                        var p = event.extendedProps || event;
                        element.find('.fc-content').html(
                            '<div style="color:#fff; padding:2px;">' +
                                '<div class="fc-time">' +
                                    '<i class="fa fa-clock-o"></i> ' +
                                    moment(event.start).format('HH:mm') +
                                '</div>' +
                                '<div class="fc-title"><b>' + (event.title || '') + '</b></div>' +
                                '<div style="font-size:10px;">' +
                                    '<i class="fa fa-user-md"></i> ' + (p.doctor || 'S/D') +
                                '</div>' +
                            '</div>'
                        );
                    }
                }
                // ⚠️ viewRender eliminado — causaba bucle infinito:
                // viewRender → option('selectable') → reinitView → viewRender → ...
            });

        }, 'json').fail(function () {
            console.error('Falló obtenerConfiguracionClinica. Cargando con valores por defecto.');

            if ($calGlobal.data('fullCalendar')) {
                $calGlobal.fullCalendar('destroy');
            }

            $calGlobal.fullCalendar({
                header:      { left: 'prev,next today', center: 'title', right: 'month,agendaWeek,agendaDay' },
                locale:      'es',
                defaultView: 'month',
                navLinks:    false,
                selectable:  false,
                dayClick: function (date) {
                    abrirResumenDiario(date.format('YYYY-MM-DD'));
                },
                events: function (start, end, timezone, callback) {
                    $.ajax({
                        url:      BASE_URL + 'Ajax/citasA.php',
                        dataType: 'json',
                        data: {
                            action: 'obtenerCitasAdmin',
                            start:  start.format('YYYY-MM-DD'),
                            end:    end.format('YYYY-MM-DD')
                        },
                        success: function (doc) {
                            callback(Array.isArray(doc) ? doc : (doc.citas || []));
                        },
                        error: function () { callback([]); }
                    });
                }
            });
        });
    }

    // ============================================================================
    // 2. MODAL RESUMEN DIARIO
    // ============================================================================
    function abrirResumenDiario(fecha) {
        $('#resumen-fecha-titulo').text(moment(fecha).format('DD [de] MMMM [de] YYYY'));
        $('#btn-nueva-cita-resumen').data('fecha', fecha);
        $('#tabla-resumen-dia tbody').html(
            '<tr><td colspan="5" class="text-center">' +
                '<i class="fa fa-spinner fa-spin"></i> Cargando...' +
            '</td></tr>'
        );

        $('#modal-resumen-dia').modal('show');

        $.ajax({
            url:      BASE_URL + 'Ajax/citasA.php',
            type:     'GET',
            dataType: 'json',
            data: {
                action:         'obtenerCitasAdmin',
                start:          fecha,
                end:            fecha,
                id_doctor:      $('#filtro-doctor').val(),
                id_consultorio: $('#filtro-consultorio').val()
            },
            success: function (r) {
                var items = Array.isArray(r) ? r : (r.citas || []);
                var citas = items.filter(function (e) { return e.tipo === 'cita'; });
                var html  = '';

                if (citas.length > 0) {
                    $.each(citas, function (i, c) {
                        var p = c.extendedProps || c;
                        html +=
                            '<tr>' +
                                '<td><b>' + moment(c.start).format('HH:mm') + '</b></td>' +
                                '<td>' +
                                    (p.paciente || c.title || 'S/D') +
                                    '<br><small class="text-muted">DNI: ' + (p.dni || 'S/D') + '</small>' +
                                '</td>' +
                                '<td>' + (p.cobertura   || 'Particular') + '</td>' +
                                '<td>' + (p.tratamiento || 'Consulta')   + '</td>' +
                                '<td>' +
                                    '<span class="label" style="background-color:' +
                                        (c.color || '#777') + '">' +
                                        (p.estado || '') +
                                    '</span>' +
                                '</td>' +
                            '</tr>';
                    });
                } else {
                    html =
                        '<tr><td colspan="5" class="text-center text-muted">' +
                            '<i class="fa fa-calendar-o"></i> Sin citas para este día.' +
                        '</td></tr>';
                }

                $('#tabla-resumen-dia tbody').html(html);
            },
            error: function () {
                $('#tabla-resumen-dia tbody').html(
                    '<tr><td colspan="5" class="text-center text-danger">' +
                        '<i class="fa fa-warning"></i> Error al cargar las citas.' +
                    '</td></tr>'
                );
            }
        });
    }

    // ============================================================================
    // 3. MODAL DETALLE DE CITA
    // ============================================================================
    function mostrarDetalleCita(calEvent) {
        var p = calEvent.extendedProps || calEvent;

        $('#det-paciente').text(p.paciente       || calEvent.title || 'S/D');
        $('#det-doctor').text(p.doctor           || 'S/D');
        $('#det-consultorio').text(p.consultorio || 'S/D');
        $('#det-fecha').text(moment(calEvent.start).format('DD/MM/YYYY HH:mm'));
        $('#det-motivo').text(p.motivo           || 'N/A');
        $('#det-cobertura').text(p.cobertura     || 'Particular');
        $('#det-estado').html(
            '<span class="label" style="background-color:' +
                (calEvent.color || '#777') + '">' +
                (p.estado || '') +
            '</span>'
        );

        if (p.retraso === 'SI') {
            $('#det-retraso').show();
        } else {
            $('#det-retraso').hide();
        }

        $('.btn-accion-estado, #btn-estado-finalizar, .btn-editar-cita, .btn-cancelar-cita').hide();

        if (p.estado === 'Pendiente') {
            $('#btn-estado-espera').show();
        }
        if (p.estado === 'Pendiente' || p.estado === 'En Espera') {
            $('#btn-estado-curso').show();
        }
        if (p.estado === 'En Curso') {
            $('#btn-estado-finalizar').show();
        }
        if (!['Cancelada', 'Completada', 'Ausente', 'Finalizada'].includes(p.estado)) {
            $('.btn-editar-cita').show();
            $('.btn-cancelar-cita').show();
        }

        $('.btn-accion-estado, .btn-editar-cita, .btn-cancelar-cita, #btn-estado-finalizar')
            .data('id-cita', calEvent.id);

        $('#modal-detalle-cita').modal('show');
    }

    // ============================================================================
    // 4. ACCIONES DEL MODAL DETALLE
    // ============================================================================
    $(document).on('click', '.btn-accion-estado', function () {
        var idCita      = $(this).data('id-cita');
        var nuevoEstado = $(this).data('estado');

        $.post(BASE_URL + 'Ajax/citasA.php', {
            action:  'cambiarEstadoSemaforo',
            id_cita: idCita,
            estado:  nuevoEstado
        }, function (r) {
            if (r.success) {
                $('#modal-detalle-cita').modal('hide');
                refrescarAgendaGlobal();
            } else {
                alert('Error: ' + (r.error || 'No se pudo cambiar el estado.'));
            }
        }, 'json');
    });

    $(document).on('click', '.btn-cancelar-cita', function () {
        var idCita = $(this).data('id-cita');
        if (!confirm('¿Está seguro que desea cancelar esta cita?')) return;

        $.post(BASE_URL + 'Ajax/citasA.php', {
            action:  'cancelarCita',
            id_cita: idCita,
            motivo:  'Cancelada desde el calendario'
        }, function (r) {
            if (r.success) {
                $('#modal-detalle-cita').modal('hide');
                refrescarAgendaGlobal();
            } else {
                alert('Error: ' + (r.error || 'No se pudo cancelar la cita.'));
            }
        }, 'json');
    });

    $(document).on('click', '.btn-editar-cita', function () {
        var idCita = $(this).data('id-cita');
        $('#modal-detalle-cita').one('hidden.bs.modal', function () {
            $('#id_cita_editar').val(idCita);
            $('#modal-editar-cita').modal('show');
        });
        $('#modal-detalle-cita').modal('hide');
    });

    // ============================================================================
    // 5. LÓGICA DE AFILIACIONES Y SELECTORES
    // ============================================================================
    function actualizarAfiliaciones(form, idPaciente, idTipoPagoPre) {
        var selectAfiliacion = form.find('.select-tipo-pago');
        selectAfiliacion.html('<option value="">Cargando...</option>').prop('disabled', true);

        if (!idPaciente) {
            selectAfiliacion
                .html('<option value="">Seleccione paciente primero</option>')
                .prop('disabled', true);
            return;
        }

        $.post(BASE_URL + 'Ajax/citasA.php', {
            action:      'obtenerAfiliacionesPaciente',
            id_paciente: idPaciente
        }, function (r) {
            selectAfiliacion.empty().append('<option value="">Seleccione cobertura...</option>');
            selectAfiliacion.append('<option value="1" data-cobertura="">PARTICULAR (Pago Directo)</option>');

            if (r.success && r.afiliaciones && r.afiliaciones.length > 0) {
                $.each(r.afiliaciones, function (i, a) {
                    var texto = a.nombre_os +
                        ' [Plan: ' + (a.plan || 'S/D') + ']' +
                        ' (Nro: '  + a.numero_afiliado  + ')';
                    selectAfiliacion.append(
                        '<option value="' + a.id_obra_social +
                        '" data-cobertura="' + a.id + '">' + texto + '</option>'
                    );
                });
            }

            selectAfiliacion.prop('disabled', false);

            if (idTipoPagoPre) {
                selectAfiliacion.find('option').each(function () {
                    if (String($(this).val()) === String(idTipoPagoPre)) {
                        $(this).prop('selected', true);
                    }
                });
            }
        }, 'json');
    }

    function actualizarSelectoresPorConsultorio(form, idConsultorio, idDocPre, idTratPre) {
        var selectDoctores     = form.find('.select-doctor');
        var selectTratamientos = form.find('.select-tratamiento');

        if (!idConsultorio) return;

        $.post(BASE_URL + 'Ajax/citasA.php', {
            action:         'obtenerDoctoresPorConsultorio',
            id_consultorio: idConsultorio
        }, function (r) {
            selectDoctores.empty().append('<option value="">Seleccione Doctor...</option>');
            if (r.success && r.doctores) {
                $.each(r.doctores, function (i, d) {
                    selectDoctores.append(
                        '<option value="' + d.id + '">' +
                            d.nombre + ' ' + d.apellido +
                        '</option>'
                    );
                });
            }
            selectDoctores.prop('disabled', false);
            if (idDocPre) selectDoctores.val(idDocPre).trigger('change');
        }, 'json');

        $.post(BASE_URL + 'Ajax/citasA.php', {
            action:         'obtenerTratamientosPorConsultorio',
            id_consultorio: idConsultorio
        }, function (r) {
            selectTratamientos.empty().append('<option value="">Seleccione Tratamiento...</option>');
            if (r.success && r.tratamientos) {
                $.each(r.tratamientos, function (i, t) {
                    selectTratamientos.append(
                        '<option value="' + t.id + '">' + t.nombre + '</option>'
                    );
                });
            }
            selectTratamientos.prop('disabled', false);
            if (idTratPre) selectTratamientos.val(idTratPre);
        }, 'json');
    }

    function actualizarHorarios(form, horaSeleccionar) {
        var idDoctor      = form.find('.select-doctor').val();
        var fecha         = form.find('.input-fecha').val();
        var selectHorario = form.find('.select-hora-inicio');
        var inputHoraFin  = form.find('.input-hora-fin');

        if (!idDoctor || !fecha) {
            selectHorario
                .empty()
                .append('<option value="">Seleccione doctor y fecha primero</option>')
                .prop('disabled', true);
            return;
        }

        selectHorario
            .empty()
            .append('<option value="">Cargando horarios...</option>')
            .prop('disabled', true);

        $.post(BASE_URL + 'Ajax/citasA.php', {
            action:    'obtenerHorariosDisponibles',
            id_doctor: idDoctor,
            fecha:     fecha
        }, function (r) {
            selectHorario.empty().append('<option value="">Seleccione hora...</option>');

            if (r.success && r.horarios && r.horarios.length > 0) {
                $.each(r.horarios, function (i, h) {
                    selectHorario.append('<option value="' + h + '">' + h + '</option>');
                });
                selectHorario.prop('disabled', false);
                if (horaSeleccionar) selectHorario.val(horaSeleccionar).trigger('change');
            } else {
                selectHorario.append(
                    '<option value="" disabled>Sin horarios disponibles</option>'
                );
            }
        }, 'json');

        selectHorario.off('change.horario').on('change.horario', function () {
            var horaInicio = $(this).val();
            if (horaInicio) {
                var fin = moment(fecha + ' ' + horaInicio, 'YYYY-MM-DD HH:mm')
                    .add(30, 'minutes')
                    .format('HH:mm');
                inputHoraFin.val(fin);
            } else {
                inputHoraFin.val('');
            }
        });
    }

    // ============================================================================
    // 6. FILTRO BARRA SUPERIOR — ADMIN: cargar doctores al elegir sede
    // ============================================================================
    $('#filtro-consultorio').on('change', function () {
        var idConsultorio = $(this).val();
        var $selectDoctor = $('#filtro-doctor');

        $selectDoctor
            .empty()
            .append('<option value="">Cargando doctores...</option>')
            .prop('disabled', true);

        if (!idConsultorio) {
            $selectDoctor
                .empty()
                .append('<option value="">-- Sede primero --</option>')
                .prop('disabled', true);
            refrescarAgendaGlobal();
            return;
        }

        $.post(BASE_URL + 'Ajax/citasA.php', {
            action:         'obtenerDoctoresPorConsultorio',
            id_consultorio: idConsultorio
        }, function (r) {
            $selectDoctor.empty().append('<option value="">-- Todos --</option>');

            if (r.success && r.doctores && r.doctores.length > 0) {
                $.each(r.doctores, function (i, d) {
                    $selectDoctor.append(
                        '<option value="' + d.id + '">' +
                            d.nombre + ' ' + d.apellido +
                        '</option>'
                    );
                });
            }

            $selectDoctor.prop('disabled', false);

            if ($.fn.select2 && $selectDoctor.hasClass('select2-hidden-accessible')) {
                $selectDoctor.select2('destroy');
            }
            $selectDoctor.select2({ width: '100%', language: 'es' });

            refrescarAgendaGlobal();

        }, 'json').fail(function () {
            $selectDoctor
                .empty()
                .append('<option value="">Error al cargar</option>')
                .prop('disabled', false);
        });
    });

    // ============================================================================
    // 7. INICIALIZACIÓN DE EVENTOS
    // ============================================================================
    cargarCalendarioDinamico();

    $('#btn-nueva-cita-resumen').on('click', function () {
        var fecha = $(this).data('fecha');
        $('#modal-resumen-dia').one('hidden.bs.modal', function () {
            $calGlobal.fullCalendar('gotoDate', fecha);
            $calGlobal.fullCalendar('changeView', 'agendaDay');
            $('#modal-nueva-cita .input-fecha').val(fecha).trigger('change');
            $('#modal-nueva-cita').modal('show');
        });
        $('#modal-resumen-dia').modal('hide');
    });

    $('#filtro-doctor, #filtro-estado').on('change', refrescarAgendaGlobal);

    $('#btn-buscar-filtro').on('click', refrescarAgendaGlobal);
    $('#filtro-paciente').on('keypress', function (e) {
        if (e.which === 13) refrescarAgendaGlobal();
    });

    $('#limpiar-filtros').on('click', function () {
        $('#filtro-paciente').val('');
        $('#filtro-estado').val('');
        $('#filtro-fecha').val('');

        if ($('#filtro-consultorio').is('select')) {
            $('#filtro-consultorio').val('').trigger('change');
        }
        if ($('#filtro-doctor').is('select')) {
            $('#filtro-doctor')
                .empty()
                .append('<option value="">-- Sede primero --</option>')
                .prop('disabled', true);
        }

        refrescarAgendaGlobal();
    });

    $('#filtro-fecha').on('change', function () {
        var fecha = $(this).val();
        if (fecha) $calGlobal.fullCalendar('gotoDate', fecha);
    });

    $('.select-paciente').on('change select2:select', function () {
        actualizarAfiliaciones($(this).closest('form'), $(this).val());
    });

    $('#modal-nueva-cita, #modal-editar-cita').on('change', '.select-consultorio', function () {
        actualizarSelectoresPorConsultorio($(this).closest('form'), $(this).val());
    });

    $('#modal-nueva-cita, #modal-editar-cita').on('change', '.select-doctor, .input-fecha', function () {
        actualizarHorarios($(this).closest('form'));
    });

});