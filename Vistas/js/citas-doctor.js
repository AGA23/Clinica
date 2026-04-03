$(document).ready(function() {
    
    // =========================================================================
    // 1. CONFIGURACION E INICIALIZACION
    // =========================================================================
    
    $('.dt-responsive').DataTable({
        "destroy": true,
        "language": { "url": BASE_URL_GLOBAL + "Vistas/plugins/datatables/Spanish.json" }
    });

    // Funcion segura para parsear respuestas del servidor
    function safeParse(r) {
        if (typeof r === 'string') {
            try { return JSON.parse(r); } catch (e) { 
                console.error("Error parseando JSON:", r);
                return {}; 
            }
        }
        return r;
    }

    $('.modal').on('shown.bs.modal', function() {
        $(this).find('.select2').select2({
            dropdownParent: $(this),
            width: '100%',
            placeholder: "Buscar o Seleccionar...",
            allowClear: true,
            language: "es"
        });
    });

    // =========================================================================
    // 2. INTEGRACION FULLCALENDAR DOCTOR (NUEVO)
    // =========================================================================
    const $calDoc = $('#calendario-doctor');

    function refrescarAgendaDoctor() {
        if($calDoc.length) $calDoc.fullCalendar('refetchEvents');
    }

    if ($calDoc.length) {
        $calDoc.fullCalendar({
            header: { left: 'prev,next today', center: 'title', right: 'month,agendaWeek,agendaDay' },
            buttonText: { today: 'Hoy', month: 'Mes', week: 'Semana', day: 'Dia' },
            locale: 'es',
            displayEventEnd: true,
            eventLimit: true,
            
            events: function(start, end, timezone, callback) {
                $.ajax({
                    url: BASE_URL_GLOBAL + 'Ajax/citasA.php',
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        action: 'obtenerCitasAdmin', 
                        id_doctor: ID_DOCTOR_GLOBAL, // Forzamos solo las citas de este medico
                        paciente: $('#filtro-paciente-doc').val(),
                        estado: $('#filtro-estado-doc').val(),
                        start: start.format('YYYY-MM-DD'),
                        end: end.format('YYYY-MM-DD')
                    },
                    success: function(respuesta) {
                        let doc = safeParse(respuesta);
                        let eventos = Array.isArray(doc) ? doc : (doc.citas || []);
                        
                        eventos.forEach(e => {
                            e.title = e.paciente || 'Paciente S/D';
                            
                            if (e.tipo === 'bloqueo') {
                                e.color = '#333333';
                            } else {
                                switch(e.estado) {
                                    case 'Pendiente':  e.color = '#f39c12'; break;
                                    case 'Finalizada':
                                    case 'Completada': e.color = '#00a65a'; break;
                                    case 'Cancelada':  e.color = '#dd4b39'; break;
                                    case 'Ausente':    e.color = '#0073b7'; break;
                                    default:           e.color = '#3c8dbc';
                                }
                            }
                        });
                        callback(eventos);
                    }
                });
            },
            
            eventRender: function(event, element) {
                try {
                    let p = event.extendedProps || event;
                    let icono = (event.tipo === 'bloqueo') ? 'fa-lock' : 'fa-clock-o';
                    let html = `
                        <div class="fc-content">
                            <div class="fc-time"><i class="fa ${icono}"></i> ${moment(event.start).format('HH:mm')}</div>
                            <div class="fc-title">${event.title}</div>
                            <div class="event-details-box">
                                <b>Motivo:</b> ${p.motivo || 'Consulta'}
                            </div>
                        </div>`;
                    element.find('.fc-content').html(html);
                } catch (err) {
                    console.error("Error render:", err);
                }
            },
            
            eventClick: function(calEvent) {
                let p = calEvent.extendedProps || calEvent;
                if (p.tipo === 'bloqueo') return;

                let m = $('#modal-detalle-cita-doctor');
                m.find('#det-paciente-doc').text(calEvent.title);
                m.find('#det-fecha-doc').text(moment(calEvent.start).format('DD/MM/YYYY HH:mm'));
                m.find('#det-motivo-doc').text(p.motivo || 'S/D');
                m.find('#det-estado-doc').html(`<span class="label" style="background-color:${calEvent.color};">${p.estado}</span>`);
                
                $('#det-cobertura-doc').text('Cargando...');
                $.post(BASE_URL_GLOBAL + 'Ajax/citasA.php', { action: 'obtenerNombreCobertura', id_cita: calEvent.id }, function(r) {
                    $('#det-cobertura-doc').text(r.success ? r.nombre : 'Particular / S/D');
                }, 'json');

                // Asignar IDs a botones del modal intermedio
                $('.btn-atender-modal, .btn-cancelar-modal').data('id-cita', calEvent.id);

                if (p.estado !== 'Pendiente') {
                    $('.btn-atender-modal, .btn-cancelar-modal').hide();
                } else {
                    $('.btn-atender-modal, .btn-cancelar-modal').show();
                }
                
                m.modal('show');
            }
        });

        // Listeners de los filtros del calendario
        $('#btn-buscar-filtro-doc').on('click', refrescarAgendaDoctor);
        $('#filtro-paciente-doc').on('keypress', function(e) { if(e.which === 13) refrescarAgendaDoctor(); });
        var timerBusq;
        $('#filtro-paciente-doc').on('input', function() {
            clearTimeout(timerBusq);
            timerBusq = setTimeout(refrescarAgendaDoctor, 700);
        });
        $('#filtro-estado-doc').on('change', refrescarAgendaDoctor);
        $('#filtro-fecha-doc').on('change', function() {
            if($(this).val()) { $calDoc.fullCalendar('gotoDate', $(this).val()); refrescarAgendaDoctor(); }
        });
        $('#limpiar-filtros-doc').on('click', function() {
            $('#filtro-estado-doc').val('').trigger('change');
            $('#filtro-paciente-doc, #filtro-fecha-doc').val('');
            $calDoc.fullCalendar('today');
            refrescarAgendaDoctor();
        });
    }

    // =========================================================================
    // 3. LOGICA: NUEVA CITA Y CARGA DE MODALES
    // =========================================================================
    
    function cargarCoberturas(idPaciente, modal, prePago, preCob) {
        var select = modal.find('.select-tipo-pago');
        var hidden = modal.find('.input-cobertura-aplicada');
        
        select.html('<option>Cargando...</option>').prop('disabled', true);
        hidden.val('');
        
        $.post(BASE_URL_GLOBAL + 'Ajax/citasA.php', { 
            action: 'obtenerAfiliacionesPaciente', 
            id_paciente: idPaciente 
        }).done(function(r) {
            r = safeParse(r);
            select.empty().append('<option value="">-- Seleccione Cobertura --</option><option value="1" data-cobertura="">PARTICULAR (Pago Directo)</option>');
            
            if(r.success && r.afiliaciones) {
                r.afiliaciones.forEach(function(a) {
                    select.append('<option value="' + a.id_obra_social + '" data-cobertura="' + a.id + '">' + a.nombre_os + " [Plan: " + (a.plan || 'S/D') + "]</option>");
                });
            }
            select.prop('disabled', false);
            if(prePago) { select.val(prePago).trigger('change'); hidden.val(preCob || ''); }
        }).fail(function() {
            select.html('<option value="">Error al cargar coberturas</option>');
        });
    }

    function cargarHorarios(idDoctor, fecha, selectObj, horaPre) {
        selectObj.html('<option>Cargando...</option>').prop('disabled', true);
        
        $.post(BASE_URL_GLOBAL + 'Ajax/citasA.php', { action: 'obtenerHorariosDisponibles', id_doctor: idDoctor, fecha: fecha }).done(function(r) {
            r = safeParse(r);
            selectObj.empty().append('<option value="">Seleccione Hora...</option>');
            
            if (r.success && r.horarios && r.horarios.length > 0) {
                r.horarios.forEach(function(h) { selectObj.append('<option value="' + h + '">' + h + '</option>'); });
                if(horaPre && selectObj.find("option[value='"+horaPre+"']").length === 0) { selectObj.append('<option value="'+horaPre+'">'+horaPre+' (Actual)</option>'); }
                selectObj.prop('disabled', false);
                if(horaPre) selectObj.val(horaPre);
            } else {
                selectObj.append('<option>Sin cupos disponibles</option>');
            }
        }).fail(function() { selectObj.html('<option value="">Error de conexion</option>'); });
    }

    function calcularFin(horaInicio, inputFinObj) {
        if(!horaInicio) return;
        var d = new Date("2000-01-01 " + horaInicio);
        d.setMinutes(d.getMinutes() + 30);
        inputFinObj.val(d.toTimeString().substring(0,5));
    }

    $('body').on('select2:select', '#id_paciente_crear', function(e) {
        cargarCoberturas(e.params.data.id, $('#modalNuevaCita'), null, null);
    });

    $('#fecha_crear').on('change', function() {
        var idDoctor = $(this).closest('form').find('input[name="id_doctor"]').val();
        cargarHorarios(idDoctor, $(this).val(), $('#hora_inicio_crear'));
    });

    $('#hora_inicio_crear').on('change', function() { calcularFin($(this).val(), $('#hora_fin_crear')); });

    $(document).on('change', '.select-tipo-pago', function() {
        var idCob = $(this).find(':selected').data('cobertura');
        $(this).closest('.modal').find('.input-cobertura-aplicada').val(idCob || '');
    });

    $('#modalNuevaCita').on('hidden.bs.modal', function() {
        $(this).find('form')[0].reset();
        $(this).find('.select2').val(null).trigger('change');
        $(this).find('.select-tipo-pago').html('<option>Seleccione paciente primero...</option>').prop('disabled', true);
        $(this).find('.select-hora-inicio').html('<option value="">-- Seleccione una fecha --</option>').prop('disabled', true);
    });

    // =========================================================================
    // 4. ARQUITECTURA COHESIVA: ATENCION CLINICA
    // =========================================================================
    
    // Esta funcion unifica la logica para abrir el modal desde cualquier lugar (Tabla o Calendario)
    function abrirModalAtencionMedica(idCita) {
        $('#id_cita_finalizar').val(idCita); 
        
        $.post(BASE_URL_GLOBAL + 'Ajax/citasA.php', { action: 'obtenerDetallesCita', id_cita: idCita }).done(function(r) {
            r = safeParse(r);
            if(r.success && r.datos) {
                cargarCoberturas(r.datos.id_paciente, $('#modalFinalizarCita'), r.datos.id_tipo_pago, r.datos.id_cobertura_aplicada);
                $('#modalFinalizarCita').modal('show');
            } else {
                Swal.fire('Error', 'No se pudieron recuperar los datos del paciente.', 'error');
            }
        }).fail(function() { console.error("Error al obtener detalles de la cita."); });
    }

    // Boton atender en DataTable
    $('.btnFinalizarCita').on('click', function() {
        abrirModalAtencionMedica($(this).data('id-cita'));
    });

    // Boton atender en Calendario
    $('.btn-atender-modal').on('click', function() {
        $('#modal-detalle-cita-doctor').modal('hide');
        abrirModalAtencionMedica($(this).data('id-cita'));
    });

    // =========================================================================
    // 5. RECETAS ELECTRONICAS 
    // =========================================================================
    var recetaActual = [];
    
    function renderizarReceta() {
        var tbody = $('#tbody-receta-actual').empty();
        if (recetaActual.length === 0) { 
            tbody.append('<tr><td colspan="5" class="text-center text-muted">La receta esta vacia.</td></tr>'); 
        } else {
            recetaActual.forEach(function(item, index) {
                var fila = '<tr>' +
                    '<td><strong>'+item.nombre_completo+'</strong></td>' +
                    '<td><input class="form-control input-sm receta-dosis" data-index="'+index+'" value="'+(item.dosis||'')+'" placeholder="Ej: 1 comp"></td>' +
                    '<td><input class="form-control input-sm receta-frecuencia" data-index="'+index+'" value="'+(item.frecuencia||'')+'" placeholder="Ej: c/ 8 hrs"></td>' +
                    '<td><input class="form-control input-sm receta-instrucciones" data-index="'+index+'" value="'+(item.instrucciones||'')+'"></td>' +
                    '<td><button type="button" class="btn btn-danger btn-xs btn-quitar-medicamento" data-index="'+index+'"><i class="fa fa-trash"></i></button></td>' +
                '</tr>';
                tbody.append(fila);
            });
        }
        $('#receta_json_hidden').val(JSON.stringify(recetaActual));
    }

    $('#btn-anadir-de-inventario').on('click', function() {
        var sel = $('#select-medicamento-inventario');
        if(!sel.val()) { Swal.fire('Atencion', 'Debe seleccionar un farmaco del listado.', 'warning'); return; }
        recetaActual.push({ id_presentacion: sel.val(), nombre_completo: sel.find(':selected').data('nombre'), dosis:'', frecuencia:'', instrucciones:'' });
        renderizarReceta(); 
        sel.val('').trigger('change');
    });

    $('#btn-anadir-manual').on('click', function() {
        var farmaco = $('#manual-farmaco').val();
        var pres = $('#manual-presentacion').val();
        if (!farmaco || !pres) { Swal.fire('Atencion', 'El farmaco y presentacion son obligatorios.', 'error'); return; }
        
        recetaActual.push({ id_presentacion: 'manual', nombre_completo: farmaco + ' - ' + pres, dosis: $('#manual-dosis').val(), frecuencia: $('#manual-frecuencia').val(), instrucciones: '' });
        renderizarReceta();
        
        $('#manual-farmaco, #manual-presentacion, #manual-dosis, #manual-frecuencia').val('');
        $('#collapseManual').collapse('hide'); 
    });

    $('#tbody-receta-actual').on('input', 'input', function() {
        var index = $(this).data('index');
        if ($(this).hasClass('receta-dosis')) recetaActual[index].dosis = $(this).val();
        if ($(this).hasClass('receta-frecuencia')) recetaActual[index].frecuencia = $(this).val();
        if ($(this).hasClass('receta-instrucciones')) recetaActual[index].instrucciones = $(this).val();
        $('#receta_json_hidden').val(JSON.stringify(recetaActual));
    });

    $('#tbody-receta-actual').on('click', '.btn-quitar-medicamento', function() { 
        recetaActual.splice($(this).data('index'), 1); 
        renderizarReceta(); 
    });

    // =========================================================================
    // 6. GESTION DE DOCUMENTOS PDF Y REPOSO
    // =========================================================================
    
    $('#generar_certificado_check').on('change', function() { 
        if($(this).is(':checked')) { $('#contenedor_certificado').slideDown(); } else { $('#contenedor_certificado').slideUp(); }
    });

    $('#generar_receta_check').on('change', function() { 
        if($(this).is(':checked')) { $('#contenedor_receta_pdf').slideDown(); } else { $('#contenedor_receta_pdf').slideUp(); }
    });

    function cargarPlantilla(selectId, textareaId) {
        $(selectId).on('change', function(){
            var id = $(this).val();
            if(id) {
                $.post(BASE_URL_GLOBAL + 'Ajax/plantillas-documentosA.php', { action: 'obtener', id_plantilla: id }).done(function(r) { 
                    r = safeParse(r); 
                    $(textareaId).val(r.contenido || ''); 
                }).fail(function() {
                    $(textareaId).val('Error de conexion al intentar cargar la plantilla.');
                });
            } else {
                $(textareaId).val(''); 
            }
        });
    }
    
    cargarPlantilla('#select_plantilla_certificado', '#certificado_texto_final');
    cargarPlantilla('#select_plantilla_receta', '#receta_texto_final');

    $('#btn-aplicar-reposo').on('click', function() {
        var dias = parseInt($('#dias_reposo_input').val());
        if (isNaN(dias) || dias < 1) return;
        
        var textarea = $('#certificado_texto_final');
        var contenido = textarea.val(); 
        var fi = new Date(); 
        var ff = new Date(); 
        ff.setDate(fi.getDate() + (dias - 1));
        var fmt = d => ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + d.getFullYear();
        
        textarea.val(contenido.replace(/{DIAS_REPOSO}/g, dias).replace(/{FECHA_INICIO_REPOSO}/g, fmt(fi)).replace(/{FECHA_FIN_REPOSO}/g, fmt(ff)));
        $('#modalDiasReposo').modal('hide');
    });

    $('#modalDiasReposo').on('hidden.bs.modal', function () {
        if ($('#modalFinalizarCita').is(':visible')) { $('body').addClass('modal-open'); }
    });

    $('#modalFinalizarCita').on('show.bs.modal', function() { 
        $(this).find('form')[0].reset(); 
        recetaActual = []; 
        renderizarReceta(); 
        $('#select-medicamento-inventario').val(null).trigger('change');
        $('#contenedor_certificado, #contenedor_receta_pdf').hide();
        $('#collapseManual').collapse('hide');
    });
    
    // =========================================================================
    // 7. CANCELAR CITA
    // =========================================================================
    function abrirModalCancelacion(idCita) {
        $('#modalCancelarCitaId').val(idCita); 
        $('#modalCancelarCita').modal('show');
    }

    $('.btnCancelarCita').on('click', function(){ abrirModalCancelacion($(this).data('id-cita')); });
    $('.btn-cancelar-modal').on('click', function(){ 
        $('#modal-detalle-cita-doctor').modal('hide');
        abrirModalCancelacion($(this).data('id-cita')); 
    });

});