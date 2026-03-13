$(function () {
    // Verificamos que el ID global exista (inyectado desde la vista PHP)
    const ID_CONSULTORIO_SEC = typeof ID_CONSULTORIO_SEC_GLOBAL !== 'undefined' ? ID_CONSULTORIO_SEC_GLOBAL : null;

    // 1. SELECT2
    $('.modal').on('shown.bs.modal', function() {
        $(this).find('.select2').select2({ dropdownParent: $(this), width: '100%' });
    });

    // 2. FUNCIONES DE CARGA DINÁMICA CON AJAX JSON
    function cargarDoctoresTratamientos(form, idCon, idDocPre, idTratPre) {
        if(!idCon) return;
        let sDoc = form.find('.select-doctor');
        let sTrat = form.find('.select-tratamiento');

        $.post(BASE_URL + 'Ajax/citasA.php', {action: 'obtenerDoctoresPorConsultorio', id_consultorio: idCon}, function(r){
            sDoc.empty().append('<option value="">Seleccione Doctor...</option>');
            if(r.success && r.doctores) r.doctores.forEach(d => sDoc.append(`<option value="${d.id}">${d.nombre} ${d.apellido}</option>`));
            sDoc.prop('disabled', false);
            if(idDocPre) sDoc.val(idDocPre).trigger('change');
        }, 'json');

        $.post(BASE_URL + 'Ajax/citasA.php', {action: 'obtenerTratamientosPorConsultorio', id_consultorio: idCon}, function(r){
            sTrat.empty().append('<option value="">Seleccione Tratamiento...</option>');
            if(r.success && r.tratamientos) r.tratamientos.forEach(t => sTrat.append(`<option value="${t.id}">${t.nombre}</option>`));
            sTrat.prop('disabled', false);
            if(idTratPre) sTrat.val(idTratPre);
        }, 'json');
    }

    function cargarAfiliaciones(form, idPac, idPagoPre, idCobPre) {
        let sPago = form.find('.select-tipo-pago');
        if(!idPac) return;
        
        sPago.html('<option value="">Cargando...</option>').prop('disabled', true);
        
        $.post(BASE_URL + 'Ajax/citasA.php', {action: 'obtenerAfiliacionesPaciente', id_paciente: idPac}, function(r){
            sPago.empty().append('<option value="">Seleccione...</option>');
            sPago.append('<option value="1" data-cobertura="">PARTICULAR</option>');
            if(r.success && r.afiliaciones) r.afiliaciones.forEach(a => {
                sPago.append(`<option value="${a.id_obra_social}" data-cobertura="${a.id}">${a.nombre_os}</option>`);
            });
            sPago.prop('disabled', false);
            
            if (idPagoPre) {
                var option = sPago.find(`option[value='${idPagoPre}']`).filter(function () {
                    var currentCobId = $(this).data('cobertura') ? String($(this).data('cobertura')) : '';
                    var targetCobId = idCobPre ? String(idCobPre) : '';
                    return (idPagoPre === '1') ? currentCobId === '' : currentCobId === targetCobId; 
                });
                if (option.length > 0) {
                    option.prop('selected', true);
                    form.find('.input-cobertura-aplicada').val(option.data('cobertura') || '');
                }
            }
        }, 'json').fail(function(){
            sPago.html('<option value="">Error de conexión</option>');
        });
    }

    function cargarHorarios(form, horaPre) {
        let doc = form.find('.select-doctor').val();
        let fec = form.find('.input-fecha').val();
        let sHora = form.find('.select-hora-inicio');
        
        sHora.html('<option value="">Cargando...</option>').prop('disabled', true);
        
        if(!doc || !fec) return;
        
        $.post(BASE_URL + 'A/citasA.php', {action:'obtenerHorariosDisponibles', id_doctor:doc, fecha:fec}, function(r){
            sHora.empty().append('<option value="">Seleccione...</option>');
            if(r.success && r.horarios && r.horarios.length > 0) {
                r.horarios.forEach(h => sHora.append(`<option value="${h}">${h}</option>`));
                if(horaPre) {
                    if (sHora.find('option[value="' + horaPre + '"]').length === 0) {
                        sHora.append(`<option value="${horaPre}">${horaPre} (Original)</option>`);
                    }
                    sHora.val(horaPre);
                }
                sHora.prop('disabled', false);
            } else {
                sHora.append('<option value="">Sin horarios disponibles</option>');
            }
        }, 'json').fail(function(){
            sHora.html('<option value="">Error de conexión</option>');
        });
    }

    // 3. LISTENERS INICIALES
    if(ID_CONSULTORIO_SEC) {
        cargarDoctoresTratamientos($('#modal-nueva-cita form'), ID_CONSULTORIO_SEC);
    }

    $('body').on('change', '.select-paciente-nueva-cita, #id_paciente_editar', function(){ 
        cargarAfiliaciones($(this).closest('form'), $(this).val()); 
    });
    
    $('body').on('change', '.select-tipo-pago', function(){ 
        let cob = $(this).find('option:selected').data('cobertura');
        $(this).closest('form').find('.input-cobertura-aplicada').val(cob || ''); 
    });

    $('body').on('change', '.select-doctor, .input-fecha', function(){ 
        cargarHorarios($(this).closest('form')); 
    });

    $('body').on('change', '.select-hora-inicio', function(){
        let h = $(this).val();
        if(h){
            let [horas, minutos] = h.split(':');
            let d = new Date();
            d.setHours(parseInt(horas), parseInt(minutos) + 30, 0, 0); // 30 minutos
            $(this).closest('form').find('.input-hora-fin, #hora_fin_editar').val(('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2));
        }
    });

    // 4. FULLCALENDAR BLINDADO
    $('#calendario-citas-secretario').fullCalendar({
        header: {left:'prev,next today', center:'title', right:'month,agendaWeek,agendaDay'},
        buttonText: { today: 'hoy', month: 'mes', week: 'semana', day: 'día' },
        locale: 'es',
        allDaySlot: false,
        slotEventOverlap: false,
        events: function(start, end, timezone, callback) {
            $.A({
                url: BASE_URL + 'A/citasA.php',
                dataType: 'json',
                type: 'GET',
                data: {
                    action: 'obtenerCitasAdmin',
                    start: start.format('YYYY-MM-DD'),
                    end: end.format('YYYY-MM-DD')
                },
                success: function(doc) {
                    var eventos = Array.isArray(doc) ? doc : (doc.citas ? doc.citas : []);
                    callback(eventos);
                },
                error: function() {
                    console.error("Error cargando eventos del calendario de secretario.");
                }
            });
        },
        eventRender: function(event, element) {
            let tipo = event.tipo || (event.extendedProps ? event.extendedProps.tipo : '');
            if (tipo === 'bloqueo') {
                let doc = event.doctor_nombre || (event.extendedProps ? event.extendedProps.doctor_nombre : '');
                let mot = event.motivo || (event.extendedProps ? event.extendedProps.motivo : '');
                element.find('.fc-title').html(`<div><strong>Bloqueo Dr. ${doc}</strong><br>${mot}</div>`);
                element.find('.fc-time').hide();
                element.css({'background-color': '#ff4d4d', 'border-color': '#ff1a1a', 'color': '#ffffff'});
            } else {
                let p = event.extendedProps || event;
                let hInicio = moment(event.start).format('HH:mm');
                let html = `
                    <div class="fc-content">
                        <span class="fc-time"><i class="fa fa-clock-o"></i> ${hInicio}</span>
                        <span class="fc-title">${p.paciente || event.title}</span>
                        <div class="event-details-box">
                            <span><i class="fa fa-stethoscope"></i> ${p.motivo || 'Sin Motivo'}</span><br>
                            <span><i class="fa fa-user-md"></i> ${p.doctor || 'Sin Doctor'}</span>
                        </div>
                    </div>
                `;
                element.find('.fc-content').html(html);
            }
        },
        eventClick: function(calEvent) {
            let tipo = calEvent.tipo || (calEvent.extendedProps ? calEvent.extendedProps.tipo : '');
            if (tipo === 'bloqueo') {
                Swal.fire('Horario Bloqueado', calEvent.motivo || '', 'info');
                return;
            }

            let m = $('#modal-detalle-cita'), p = calEvent.extendedProps || calEvent;
            m.find('#detalle-paciente').text(p.paciente || '');
            m.find('#detalle-doctor').text(p.doctor || '');
            m.find('#detalle-consultorio').text(p.consultorio || '');
            m.find('#detalle-fecha').text(moment(calEvent.start).format('DD/MM/YYYY [a las] HH:mm'));
            m.find('#detalle-motivo').text(p.motivo || '');
            m.find('#detalle-estado').html(`<span class="label" style="background-color:${calEvent.color}; color:white;">${p.estado || ''}</span>`);
            
            $('.btn-editar-cita, .btn-cancelar-cita').data('id-cita', calEvent.id);
            
            $('#detalle-cobertura').text('Cargando...');
            $.post(BASE_URL + 'Ajax/citasA.php', {action:'obtenerNombreCobertura', id_cita:calEvent.id}, function(r){
                $('#detalle-cobertura').text(r.success ? r.nombre : 'Particular / Sin especificar'); 
            }, 'json');

            if (p.estado !== 'Pendiente') {
                $('.btn-editar-cita, .btn-cancelar-cita').hide();
            } else {
                $('.btn-editar-cita, .btn-cancelar-cita').show();
            }

            m.modal('show');
        }
    });

    // 5. ACCIONES DE BOTONES
    $('.btn-editar-cita').on('click', function() {
        let id = $(this).data('id-cita');
        $.post(BASE_URL + 'A/citasA.php', {action:'obtenerDetallesCita', id_cita:id}, function(r){
            if(r.success){
                let c = r.datos, mod = $('#modal-editar-cita'), f = mod.find('form');
                mod.find('#id_cita_editar').val(c.id);
                mod.find('#paciente_editar_nombre').val(c.nyaP || c.paciente_nombre);
                mod.find('#id_paciente_editar').val(c.id_paciente);
                mod.find('#fecha_editar').val(moment(c.inicio).format('YYYY-MM-DD'));
                
                cargarDoctoresTratamientos(f, c.id_consultorio, c.id_doctor, c.id_tratamiento);
                setTimeout(() => { 
                    cargarAfiliaciones(f, c.id_paciente, c.id_tipo_pago, c.id_cobertura_aplicada); 
                    cargarHorarios(f, moment(c.inicio).format('HH:mm')); 
                }, 200);
                
                $('#modal-detalle-cita').modal('hide'); 
                mod.modal('show');
            } else {
                Swal.fire('Error', r.error || 'No se pudo cargar la cita.', 'error');
            }
        }, 'json');
    });

    $('.btn-cancelar-cita').on('click', function () {
        var idCita = $(this).data('id-cita');
        Swal.fire({
            title: '¿Cancelar Cita?',
            text: 'Esta acción marcará la cita como cancelada.',
            icon: 'warning',
            input: 'textarea',
            inputPlaceholder: 'Indique el motivo de cancelación...',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, cancelar',
            cancelButtonText: 'Mantener',
            inputValidator: (value) => { if (!value) return 'Debe ingresar un motivo'; }
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(BASE_URL + 'A/citasA.php', {
                    action: 'cancelarCita',
                    id_cita: idCita,
                    motivo: result.value
                }, function(r) {
                    if (r.success) {
                        Swal.fire('¡Cancelada!', 'La cita ha sido cancelada.', 'success');
                        $('#calendario-citas-secretario').fullCalendar('refetchEvents');
                        $('#modal-detalle-cita').modal('hide');
                    } else {
                        Swal.fire('Error', r.error || 'No se pudo cancelar.', 'error');
                    }
                }, 'json');
            }
        });
    });
});