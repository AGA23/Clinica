/* Archivo: Vistas/js/calendario-admin.js */

$(function () {
    // ============================================================================
    // 1. INICIALIZAR SELECT2 EN MODALES
    // ============================================================================
    try {
        $('#modal-nueva-cita-admin .select2').select2({
            dropdownParent: $('#modal-nueva-cita-admin'),
            width: '100%',
            placeholder: "Buscar por Nombre o DNI...",
            allowClear: true
        });
        $('#modal-editar-cita-admin .select2').select2({
            dropdownParent: $('#modal-editar-cita-admin'),
            width: '100%',
            placeholder: "Buscar por Nombre o DNI...",
            allowClear: true
        });
    } catch (e) {
        console.warn("Select2 no cargado: " + e.message);
    }

    // ============================================================================
    // 2. LÓGICA DE COBERTURA (Afiliaciones del Paciente)
    // ============================================================================
    function actualizarAfiliacionesAdmin(form, idPaciente, idTipoPagoPre, idCobPre) {
        var selectAfiliacion = form.find('.select-tipo-pago-admin');
        var inputHidden = form.find('.input-cobertura-aplicada-admin');

        selectAfiliacion.html('<option value="">Cargando...</option>').prop('disabled', true);
        inputHidden.val('');

        if (idPaciente) {
            $.post(BASE_URL + 'Ajax/citasA.php', {
                action: 'obtenerAfiliacionesPaciente',
                id_paciente: idPaciente
            }, function (r) {
                selectAfiliacion.empty().append('<option value="">Seleccione...</option>');
                selectAfiliacion.append('<option value="1" data-cobertura="">PARTICULAR (Pago Directo)</option>');

                if (r.success && r.afiliaciones && r.afiliaciones.length > 0) {
                    r.afiliaciones.forEach(a => {
                        var texto = `${a.nombre_os} [Plan: ${a.plan || 'S/D'}] (Nro: ${a.numero_afiliado})`;
                        selectAfiliacion.append(`<option value="${a.id_obra_social}" data-cobertura="${a.id}">${texto}</option>`);
                    });
                }

                selectAfiliacion.prop('disabled', false);

                // Pre-selección (Edición)
                if (idTipoPagoPre) {
                    var option = selectAfiliacion.find(`option[value='${idTipoPagoPre}']`).filter(function () {
                        var currentCobId = $(this).data('cobertura') ? String($(this).data('cobertura')) : '';
                        var targetCobId = idCobPre ? String(idCobPre) : '';
                        return (idTipoPagoPre === '1') ? currentCobId === '' : currentCobId === targetCobId; 
                    });

                    if (option.length > 0) {
                        option.prop('selected', true);
                        inputHidden.val(option.data('cobertura') || '');
                    }
                }
            }, 'json').fail(function() {
                selectAfiliacion.html('<option value="">Error al cargar</option>');
            });
        } else {
            selectAfiliacion.html('<option value="">Seleccione paciente primero</option>');
        }
    }

    $('.select-paciente-admin').on('change select2:select', function () {
        var form = $(this).closest('form');
        form.find('.select-tipo-pago-admin').val('');
        actualizarAfiliacionesAdmin(form, $(this).val(), null, null);
    });

    $(document).on('change', '.select-tipo-pago-admin', function () {
        var idCobertura = $(this).find('option:selected').data('cobertura');
        $(this).closest('form').find('.input-cobertura-aplicada-admin').val(idCobertura || '');
    });

    // ============================================================================
    // 3. FILTROS Y FULLCALENDAR
    // ============================================================================
    
    $('#filtro-consultorio').on('change', function () {
        $('#calendario-global-admin').fullCalendar('refetchEvents'); // Refresca el calendario principal
        var idConsultorio = $(this).val();
        var selectDoctor = $('#filtro-doctor');
        
        selectDoctor.html('<option value="">Cargando...</option>').prop('disabled', true).val('');
        
        if (idConsultorio) {
            $.post(BASE_URL + 'Ajax/citasA.php', {
                action: 'obtenerDoctoresPorConsultorio',
                id_consultorio: idConsultorio
            }, function (r) {
                selectDoctor.empty().append('<option value="">-- Todos los Doctores --</option>');
                if (r.success && r.doctores) {
                    r.doctores.forEach(d => selectDoctor.append(`<option value="${d.id}">${d.nombre} ${d.apellido}</option>`));
                }
                selectDoctor.prop('disabled', false);
            }, 'json');
        } else {
            selectDoctor.empty().append('<option value="">-- Primero seleccione una sede --</option>');
        }
    });

    $('#filtro-doctor').on('change', function () {
        $('#calendario-global-admin').fullCalendar('refetchEvents');
    });
    
    $('#limpiar-filtros').on('click', function () {
        $('#filtro-consultorio').val('').trigger('change');
    });

   // INICIALIZAR FULLCALENDAR
    $('#calendario-global-admin').fullCalendar({
        header: { left: 'prev,next today', center: 'title', right: 'month,agendaWeek,agendaDay' },
        buttonText: { today: 'hoy', month: 'mes', week: 'semana', day: 'día' },
        locale: 'es',
        
        // SOLUCION DEFINITIVA: Usar GET (estandar de FullCalendar)
        // FullCalendar añadira automaticamente las fechas 'start' y 'end' a la URL
        events: function(start, end, timezone, callback) {
            $.ajax({
                url: BASE_URL + 'Ajax/citasA.php',
                dataType: 'json',
                type: 'GET',
                data: {
                    action: 'obtenerCitasAdmin',
                    id_consultorio: $('#filtro-consultorio').val(),
                    id_doctor: $('#filtro-doctor').val(),
                    // Enviamos las fechas explicitamente formateadas para la BD
                    start: start.format('YYYY-MM-DD'),
                    end: end.format('YYYY-MM-DD')
                },
                success: function(doc) {
                    // Verificamos si PHP devolvio un array directamente o dentro de 'citas'
                    var eventos = Array.isArray(doc) ? doc : (doc.citas ? doc.citas : []);
                    callback(eventos);
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error("Error cargando eventos:", textStatus, errorThrown);
                    Swal.fire('Error', 'No se pudieron cargar los eventos del calendario.', 'warning');
                }
            });
        },
        
        eventRender: function (event, element) {
            var tipo = event.tipo || (event.extendedProps ? event.extendedProps.tipo : '');
            if (tipo === 'bloqueo') {
                var doc = event.doctor_nombre || (event.extendedProps ? event.extendedProps.doctor_nombre : '');
                var mot = event.motivo || (event.extendedProps ? event.extendedProps.motivo : '');
                element.find('.fc-title').html(`<div><strong>Bloqueo Dr. ${doc}</strong><br>${mot}</div>`);
                element.find('.fc-time').hide();
                element.css({'background-color': '#ff4d4d', 'border-color': '#ff1a1a', 'color': '#ffffff'});
            } else {
                var pac = event.paciente || (event.extendedProps ? event.extendedProps.paciente : '');
                var mot = event.motivo || (event.extendedProps ? event.extendedProps.motivo : '');
                var horaInicio = moment(event.start).format('h:mm A');
                element.find('.fc-title').html(`${horaInicio} - ${pac}<br><b>${mot}</b>`);
                if(element.find('.fc-time').length) element.find('.fc-title').css('margin-left', '0');
            }
        },
        dayClick: function (date) {
            var form = $('#modal-nueva-cita-admin form');
            form[0].reset();
            form.find('.input-fecha-admin').val(date.format('YYYY-MM-DD'));
            form.find('.select-tipo-pago-admin').html('<option value="">Seleccione paciente primero...</option>').prop('disabled', true);
            form.find('.select2').val(null).trigger('change');
            
            var idCon = form.find('.select-consultorio-admin').val();
            actualizarSelectoresPorConsultorio(form, idCon);
            
            $('#modal-nueva-cita-admin').modal('show');
        },
        eventClick: function (calEvent) {
            var tipo = calEvent.tipo || (calEvent.extendedProps ? calEvent.extendedProps.tipo : '');
            if (tipo === 'bloqueo') {
                Swal.fire('Horario Bloqueado', calEvent.motivo || '', 'info');
                return;
            }

            var p_paciente    = calEvent.paciente || (calEvent.extendedProps ? calEvent.extendedProps.paciente : '') || '';
            var p_doctor      = calEvent.doctor || (calEvent.extendedProps ? calEvent.extendedProps.doctor : '') || '';
            var p_consultorio = calEvent.consultorio || (calEvent.extendedProps ? calEvent.extendedProps.consultorio : '') || '';
            var p_motivo      = calEvent.motivo || (calEvent.extendedProps ? calEvent.extendedProps.motivo : '') || '';
            var p_estado      = calEvent.estado || (calEvent.extendedProps ? calEvent.extendedProps.estado : '') || '';

            $('.btn-editar-cita-admin, .btn-cancelar-cita-admin').data('id-cita', calEvent.id);

            $('#detalle-paciente-admin').text(p_paciente);
            $('#detalle-doctor-admin').text(p_doctor);
            $('#detalle-consultorio-admin').text(p_consultorio);
            $('#detalle-fecha-admin').text(moment(calEvent.start).format('DD/MM/YYYY [a las] h:mm A'));
            $('#detalle-motivo-admin').text(p_motivo);
            $('#detalle-estado-admin').html(`<span class="label" style="background-color:${calEvent.color}; color:white;">${p_estado}</span>`);

            $('#detalle-cobertura-admin').text('Cargando...');
            $.post(BASE_URL + 'Ajax/citasA.php', {
                action: 'obtenerNombreCobertura',
                id_cita: calEvent.id
            }, function (r) {
                $('#detalle-cobertura-admin').text(r.success ? r.nombre : 'Particular / Sin especificar');
            }, 'json');

            if (p_estado !== 'Pendiente') {
                $('.btn-editar-cita-admin, .btn-cancelar-cita-admin').hide();
            } else {
                $('.btn-editar-cita-admin, .btn-cancelar-cita-admin').show();
            }
            $('#modal-detalle-cita-admin').modal('show');
        }
    });

    // ============================================================================
    // 4. FUNCIONES DE SELECCIÓN EN MODALES
    // ============================================================================
    function actualizarSelectoresPorConsultorio(form, idConsultorio, idDoctorSeleccionar, idTratamientoSeleccionar) {
        var selectDoctores = form.find('.select-doctor-admin');
        var selectTratamientos = form.find('.select-tratamiento-admin');
        
        selectDoctores.html('<option value="">Cargando...</option>').prop('disabled', true);
        selectTratamientos.html('<option value="">Cargando...</option>').prop('disabled', true);
        form.find('.select-hora-inicio-admin').empty().prop('disabled', true).val('');
        form.find('.input-hora-fin-admin').val('');

        if (idConsultorio) {
            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerDoctoresPorConsultorio', id_consultorio: idConsultorio }, function (r) {
                selectDoctores.empty().append('<option value="">Seleccione Doctor...</option>');
                if (r.success && r.doctores) r.doctores.forEach(d => selectDoctores.append(`<option value="${d.id}">${d.nombre} ${d.apellido}</option>`));
                selectDoctores.prop('disabled', false);
                if (idDoctorSeleccionar) selectDoctores.val(idDoctorSeleccionar).trigger('change');
            }, 'json');

            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerTratamientosPorConsultorio', id_consultorio: idConsultorio }, function (r) {
                selectTratamientos.empty().append('<option value="">Seleccione Tratamiento...</option>');
                if (r.success && r.tratamientos) r.tratamientos.forEach(t => selectTratamientos.append(`<option value="${t.id}">${t.nombre}</option>`));
                selectTratamientos.prop('disabled', false);
                if (idTratamientoSeleccionar) selectTratamientos.val(idTratamientoSeleccionar);
            }, 'json');
        } else {
            selectDoctores.html('<option>Seleccione una sede</option>');
            selectTratamientos.html('<option>Seleccione una sede</option>');
        }
    }

    function actualizarHorarios(form, horaSeleccionar) {
        var selectDoctor = form.find('.select-doctor-admin');
        var inputFecha = form.find('.input-fecha-admin');
        var selectHorarios = form.find('.select-hora-inicio-admin');
        var inputHoraFin = form.find('.input-hora-fin-admin');
        
        var idDoctor = selectDoctor.val();
        var fecha = inputFecha.val();
        
        // 1. Limpiamos y bloqueamos los campos mientras decidimos que hacer
        selectHorarios.html('<option value="">Cargando...</option>').prop('disabled', true);
        inputHoraFin.val('');

        // 2. BLINDAJE CRITICO: Solo hacemos AJAX si TENEMOS doctor Y fecha validos.
        // Si alguno esta vacio, detenemos la funcion aqui mismo.
        if (!idDoctor || idDoctor === "" || !fecha || fecha === "") {
            selectHorarios.html('<option value="">Seleccione doctor y fecha</option>');
            return; // ABORTAR AJAX
        }

        // 3. Si llegamos aqui, es seguro hacer la peticion
        $.ajax({
            url: BASE_URL + 'Ajax/citasA.php',
            type: 'POST',
            dataType: 'json',
            data: { 
                action: 'obtenerHorariosDisponibles', 
                id_doctor: idDoctor, 
                fecha: fecha 
            }
        }).done(function (r) {
            selectHorarios.empty().append('<option value="">Seleccione...</option>');
            if (r.success && r.horarios && r.horarios.length > 0) {
                r.horarios.forEach(h => selectHorarios.append(`<option value="${h}">${h}</option>`));
                selectHorarios.prop('disabled', false);
                
                if (horaSeleccionar) {
                    if (selectHorarios.find('option[value="' + horaSeleccionar + '"]').length === 0) {
                        selectHorarios.append(`<option value="${horaSeleccionar}">${horaSeleccionar} (Original)</option>`);
                    }
                    selectHorarios.val(horaSeleccionar).trigger('change');
                }
            } else {
                selectHorarios.append('<option value="">No hay horarios disponibles</option>');
            }
        }).fail(function(jqXHR, textStatus, errorThrown) {
            console.error("Error obteniendo horarios:", textStatus, errorThrown);
            selectHorarios.html('<option value="">Error al cargar horarios</option>');
        });
    }

    $('body').on('change', '.select-hora-inicio-admin', function () {
        var horaInicio = $(this).val();
        var form = $(this).closest('form');
        if (horaInicio) {
            var [horas, minutos] = horaInicio.split(':');
            var fecha = new Date();
            fecha.setHours(parseInt(horas), parseInt(minutos) + 30, 0, 0); // Sumar 30 mins
            form.find('.input-hora-fin-admin').val(('0' + fecha.getHours()).slice(-2) + ':' + ('0' + fecha.getMinutes()).slice(-2));
        } else {
            form.find('.input-hora-fin-admin').val('');
        }
    });

    $('#modal-nueva-cita-admin, #modal-editar-cita-admin').on('change', '.select-consultorio-admin', function () {
        var idConsultorio = $(this).val();
        if ($(this).attr('id') === 'consultorio_display_editar_admin') {
            $('#id_consultorio_editar_admin').val(idConsultorio);
        }
        actualizarSelectoresPorConsultorio($(this).closest('form'), idConsultorio);
    });
    
    $('#modal-nueva-cita-admin, #modal-editar-cita-admin').on('change', '.select-doctor-admin, .input-fecha-admin', function () {
        actualizarHorarios($(this).closest('form'));
    });

    // ============================================================================
    // 5. EDICIÓN Y CANCELACIÓN
    // ============================================================================
    $('.btn-editar-cita-admin').on('click', function () {
        var idCita = $(this).data('id-cita');
        
        $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerDetallesCita', id_cita: idCita }, function (r) {
            if (r.success) {
                var cita = r.datos;
                var modal = $('#modal-editar-cita-admin');
                var form = modal.find('form');

                modal.find('#id_cita_editar_admin').val(cita.id);
                modal.find('#id_consultorio_editar_admin').val(cita.id_consultorio);
                modal.find('#consultorio_display_editar_admin').val(cita.id_consultorio);
                modal.find('#id_paciente_editar_admin').val(cita.id_paciente).trigger('change');
                modal.find('#fecha_editar_admin').val(moment(cita.inicio).format('YYYY-MM-DD'));
                
                actualizarSelectoresPorConsultorio(form, cita.id_consultorio, cita.id_doctor, cita.id_tratamiento);
                
                setTimeout(() => actualizarAfiliacionesAdmin(form, cita.id_paciente, cita.id_tipo_pago, cita.id_cobertura_aplicada), 100); 
                setTimeout(() => actualizarHorarios(form, moment(cita.inicio).format('HH:mm')), 200);

                $('#modal-detalle-cita-admin').modal('hide');
                modal.modal('show');
            } else {
                Swal.fire('Error', r.error || 'No se pudo cargar la cita.', 'error');
            }
        }, 'json').fail(function () {
            Swal.fire('Error', 'No se pudo contactar al servidor.', 'error');
        });
    });

    $('.btn-cancelar-cita-admin').on('click', function () {
        var idCita = $(this).data('id-cita');
        
        Swal.fire({
            title: '¿Cancelar Cita?',
            text: 'Esta acción marcará la cita como cancelada.',
            icon: 'warning',
            input: 'textarea',
            inputPlaceholder: 'Motivo de cancelación (obligatorio)...',
            showCancelButton: true,
            confirmButtonText: 'Sí, cancelar',
            cancelButtonText: 'Mantener',
            inputValidator: (value) => { if (!value) return 'Necesitas ingresar un motivo'; }
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(BASE_URL + 'Ajax/citasA.php', {
                    action: 'cancelarCita',
                    id_cita: idCita,
                    motivo: result.value
                }, function(r) {
                    if (r.success) {
                        Swal.fire('¡Cancelada!', 'La cita ha sido cancelada.', 'success');
                        $('#calendario-global-admin').fullCalendar('refetchEvents'); // Aquí sí es necesario recargar
                        $('#modal-detalle-cita-admin').modal('hide');
                    } else {
                        Swal.fire('Error', r.error || 'Ocurrió un error.', 'error');
                    }
                }, 'json').fail(() => Swal.fire('Error', 'Problema de conexión.', 'error'));
            }
        });
    });
});