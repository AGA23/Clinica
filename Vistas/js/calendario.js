(function() {
   var iniciarModuloCalendario = function($) {
        
        var $calGlobal = $('#calendario-maestro');
        var calendarObj = null; 
        var _cacheDocConsultorio = {};
        var recetaActual = []; 

        // =====================================================================
        // LECTURA DE CONTEXTO
        // =====================================================================
        var ROL_USUARIO = typeof window.ROL_USUARIO !== 'undefined' ? window.ROL_USUARIO : '';
        var ID_CONSULTORIO_SESION = typeof window.ID_CONSULTORIO_SESION !== 'undefined' ? window.ID_CONSULTORIO_SESION : '';
        var ID_DOCTOR_PERFIL = parseInt(window.ID_DOCTOR_PERFIL) || 0;
        
        // VARIABLE CSRF
        var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content') || '';

        // FUNCIÓN GLOBAL DE ESCAPE PARA PREVENIR XSS
        const escapeHTML = (str) => {
            if (str === null || str === undefined) return '';
            return String(str).replace(/[&<>'"]/g, 
                tag => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    "'": '&#39;',
                    '"': '&quot;'
                }[tag] || tag)
            );
        };

        /* Select2 Inicializacion Temprana */
        try {
            $('#modal-nueva-cita .select2').select2({ dropdownParent: $('#modal-nueva-cita'), width: '100%', language: 'es' });
            $('#modal-editar-cita .select2').select2({ dropdownParent: $('#modal-editar-cita'), width: '100%', language: 'es' });
            $('#modal-finalizar-cita .select2').select2({ width: '100%', language: 'es' });
            $('.select2').not('#modal-nueva-cita .select2, #modal-editar-cita .select2, #modal-finalizar-cita .select2').select2({ width: '100%', language: 'es' });
        } catch (e) {
            console.warn('Select2 no disponible: ' + e.message);
        }

        function refrescarAgendaGlobal() {
            if (calendarObj) {
                calendarObj.refetchEvents();
            }
        }

        function mostrarErrorCalendario(msg) {
            var $err = $('#calendario-error-msg');
            if (!$err.length) {
                $err = $('<div id="calendario-error-msg" class="alert alert-danger alert-dismissible" role="alert">' +
                         '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
                         '<span></span></div>').insertBefore($calGlobal);
            }
            $err.find('span').text(msg);
            $err.show();
        }

        function normalizar(r, campoData) {
            if (Array.isArray(r)) return r;
            if (r && r.success && r.data) return campoData ? (r.data[campoData] || []) : r.data;
            return (r && r.contenido) ? r : [];
        }

        function parsearHorarios(data) {
            var res = { apertura: '08:00:00', cierre: '20:00:00' };
            if (!data) return res;

            if (Array.isArray(data) && data.length > 0) {
                var minAp = '23:59:59';
                var maxCi = '00:00:00';
                
                data.forEach(function(d) {
                    var open = d.hora_apertura || d.horaE;
                    var close = d.hora_cierre || d.horas;
                    if (open && open < minAp) minAp = open;
                    if (close && close > maxCi) maxCi = close;
                });
                
                if (minAp !== '23:59:59') res.apertura = minAp;
                if (maxCi !== '00:00:00') res.cierre = maxCi;
            } else if (typeof data === 'object' && !Array.isArray(data)) {
                res.apertura = data.hora_apertura || data.apertura || data.horaE || '08:00:00';
                res.cierre = data.hora_cierre || data.cierre || data.horas || '20:00:00';
            }
            return res;
        }

        // =========================================================================
        // 1. CARGA DINAMICA DEL CALENDARIO
        // =========================================================================
        function cargarCalendarioDinamico() {
            var calendarioInicializado = false;

            var fallbackTimer = setTimeout(function() {
                if (!calendarioInicializado) {
                    calendarioInicializado = true;
                    inicializarCalendario('08:00:00', '20:00:00');
                }
            }, 2000);

            var id_sede = $('#filtro-consultorio').val() || '';
            var accionPost = id_sede ? 'obtenerHorarioConsultorio' : 'obtenerConfiguracionClinica';

            $.ajax({
                url: BASE_URL + 'Ajax/citasA.php',
                type: 'POST',
                dataType: 'json',
                data: { action: accionPost, id_consultorio: id_sede, csrf_token: CSRF_TOKEN },
                success: function(res) {
                    if (calendarioInicializado) return; 
                    clearTimeout(fallbackTimer);
                    calendarioInicializado = true;
                    
                    var hor = parsearHorarios(res.data);
                    inicializarCalendario(hor.apertura, hor.cierre);
                },
                error: function() {
                    if (calendarioInicializado) return;
                    clearTimeout(fallbackTimer);
                    calendarioInicializado = true;
                    inicializarCalendario('08:00:00', '20:00:00');
                }
            });
        }

        function inicializarCalendario(apertura, cierre) {
            var vistaActual = 'dayGridMonth'; 
            var fechaActual = new Date();

            if (calendarObj) {
                vistaActual = calendarObj.view.type;
                fechaActual = calendarObj.getDate();
                calendarObj.destroy();
            }

            var rawAp = (apertura || '08:00:00').toString().trim();
            var rawCi = (cierre || '20:00:00').toString().trim();
            
            if (rawAp === '00:00:00' || rawAp === '00:00') rawAp = '08:00:00';
            
            var hAp = moment(rawAp, ['HH:mm:ss', 'HH:mm']).format('HH:mm:ss');
            var hCi = moment(rawCi, ['HH:mm:ss', 'HH:mm']).format('HH:mm:ss');
            
            if (hAp === 'Invalid date') hAp = '08:00:00';
            if (hCi === 'Invalid date' || hCi === '00:00:00') hCi = '23:59:59';
            if (hAp >= hCi) { hAp = '08:00:00'; hCi = '20:00:00'; }

            var ahora             = moment().format('HH:mm:ss');
            var mostrarIndicador  = (ahora >= hAp && ahora <= hCi);

            var calendarEl = document.getElementById('calendario-maestro');
            
            calendarObj = new FullCalendar.Calendar(calendarEl, {
                initialView: vistaActual,
                initialDate: fechaActual,
                locale: 'es',
                headerToolbar: false, 
                nowIndicator: mostrarIndicador,
                
                height: 'auto', 
                contentHeight: 700,
                stickyHeaderDates: true,
                
                slotMinTime: hAp,
                slotMaxTime: hCi,
                allDaySlot: false,
                defaultTimedEventDuration: '00:15:00',
                forceEventDuration: true,
                slotDuration: '00:15:00',
                snapDuration: '00:15:00',
                slotLabelFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
                
                eventMinHeight: 75, 
                eventDisplay: 'block',
                
                businessHours: {
                    daysOfWeek: [1, 2, 3, 4, 5, 6], 
                    startTime: hAp,
                    endTime: hCi
                },

                datesSet: function(info) {
                    $('#titulo-calendario').text(info.view.title);
                    $('#botones-vista-calendario .btn').removeClass('active');
                    $('#botones-vista-calendario .btn[data-vista="' + info.view.type + '"]').addClass('active');
                },

                events: function (info, successCallback, failureCallback) {
                    $.ajax({
                        url:      BASE_URL + 'Ajax/citasA.php',
                        type:     'GET',
                        dataType: 'json',
                        data: {
                            action:         'obtenerCitasAdmin',
                            id_consultorio: $('#filtro-consultorio').val() || '',
                            id_doctor:      (ROL_USUARIO === 'Doctor') ? ID_DOCTOR_PERFIL : ($('#filtro-doctor').val() || ''),
                            start:          moment(info.start).format('YYYY-MM-DD'),
                            end:            moment(info.end).format('YYYY-MM-DD'),
                            csrf_token:     CSRF_TOKEN
                        },
                        success: function (r) {
                            var eventosDB = normalizar(r, 'citas');
                            var eventosSeguros = [];
                            
                            var fPaciente = ($('#filtro-paciente').val() || '').toLowerCase().trim();
                            var fEstado   = $('#filtro-estado').val();

                            $.each(eventosDB, function(i, ev) {
                                var p = ev.extendedProps || ev;
                                
                                var estadoEv = p.estado || ev.estado || 'Pendiente';
                                if (fEstado && estadoEv !== fEstado) return; 

                                var nombrePac = (p.paciente || ev.title || '').toLowerCase();
                                var dniPac    = (p.dni || '').toLowerCase();
                                if (fPaciente && !nombrePac.includes(fPaciente) && !dniPac.includes(fPaciente)) return;

                                if (!ev.end && ev.fin) ev.end = ev.fin;
                                if (ev.start && typeof ev.start === 'string') ev.start = ev.start.replace(' ', 'T');
                                if (ev.end && typeof ev.end === 'string') ev.end = ev.end.replace(' ', 'T');
                                if (ev.start && ev.start.length === 10) ev.start = ev.start + 'T' + hAp;
                                
                                ev.allDay = false; 
                                eventosSeguros.push(ev);
                            });
                            
                            successCallback(eventosSeguros);
                        },
                        error: function () {
                            mostrarErrorCalendario('No se pudieron cargar las citas.');
                            failureCallback();
                        }
                    });
                },

                dateClick: function (info) {
                    abrirResumenDiario(moment(info.date).format('YYYY-MM-DD'));
                },

                eventClick: function (info) {
                    var ev = info.event;
                    var p = ev.extendedProps || {};
                    var tipo = p.tipo || ev.tipo || '';

                    if (tipo === 'bloqueo') {
                        var inicio = moment(ev.start).format('DD/MM/YYYY HH:mm');
                        var fin = ev.end ? moment(ev.end).format('DD/MM/YYYY HH:mm') : 'Sin fin definido';
                        
                        Swal.fire({
                            title: '<i class="fa fa-lock text-red"></i> Agenda Bloqueada',
                            html: '<div style="text-align: left; font-size: 16px;">' +
                                  '<hr>' +
                                  '<b>Doctor:</b> ' + escapeHTML(p.doctor || 'S/D') + '<br><br>' +
                                  '<b>Matrícula:</b> ' + escapeHTML(p.matricula || 'No registrada') + '<br><br>' +
                                  '<b>Sede:</b> ' + escapeHTML(p.consultorio || 'S/D') + '<br><br>' +
                                  '<b>Desde:</b> ' + inicio + '<br><br>' +
                                  '<b>Hasta:</b> ' + fin + '<br><br>' +
                                  '<div class="alert alert-danger" style="margin-top: 10px;"><b>Motivo:</b> ' + escapeHTML(ev.title || 'S/D') + '</div>' +
                                  '</div>',
                            showCancelButton: true, 
                            confirmButtonColor: '#2c3e50',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Cerrar',
                            cancelButtonText: '<i class="fa fa-trash"></i> Eliminar Bloqueo'
                        }).then((result) => {
                            if (result.dismiss === Swal.DismissReason.cancel) {
                                Swal.fire({
                                    title: '¿Eliminar este bloqueo?',
                                    text: 'Se liberará el horario en la agenda.',
                                    icon: 'warning',
                                    showCancelButton: true,
                                    confirmButtonColor: '#d33',
                                    cancelButtonColor: '#3085d6',
                                    confirmButtonText: 'Sí, eliminar',
                                    cancelButtonText: 'Cancelar'
                                }).then((confirmResult) => {
                                    if (confirmResult.isConfirmed) {
                                        $.post(BASE_URL + 'Ajax/citasA.php', {
                                            action: 'eliminarBloqueo',
                                            id_bloqueo: ev.id,
                                            csrf_token: CSRF_TOKEN
                                        }, function(r) {
                                            if (r && r.success) {
                                                refrescarAgendaGlobal();
                                                Swal.fire('Eliminado', 'Bloqueo eliminado.', 'success');
                                            } else {
                                                Swal.fire('Error', r.error || 'No se pudo eliminar.', 'error');
                                            }
                                        }, 'json');
                                    }
                                });
                            }
                        });
                        return; 
                    }
                    mostrarDetalleCita(ev);
                },

                eventContent: function (arg) {
                    var ev = arg.event;
                    var p = ev.extendedProps || {};
                    var tipo = p.tipo || ev.tipo || '';
                    
                    if (tipo !== 'cita' && tipo !== 'bloqueo' && !p.paciente) return;
                    
                    var nombrePaciente = p.paciente || ev.title || 'S/D';
                    var tratamiento = p.tratamiento || 'Consulta';
                    var textoAMostrar = escapeHTML(nombrePaciente) + " - " + escapeHTML(tratamiento);
                    var doctorSeguro = escapeHTML(p.doctor || 'S/D');
                    
                    if (arg.view.type === 'dayGridMonth') {
                        return { 
                            html: `<div style="font-size:11px; font-weight:bold; letter-spacing:0.3px;">
                                       <i class="fa fa-clock-o"></i> ${moment(ev.start).format('HH:mm')} ${textoAMostrar}
                                   </div>` 
                        };
                    } else {
                        var colorBase = ev.backgroundColor || p.color || '#3788d8'; 
                        var htmlStr = `
                            <div style="background-color:${colorBase}; color:#fff; width:100%; height:100%; padding:4px 6px; box-sizing:border-box; display:flex; flex-direction:column; justify-content:center;">
                                <div style="font-size:11px; font-weight:bold; margin-bottom:2px;">
                                    <i class="fa fa-clock-o"></i> ${moment(ev.start).format('HH:mm')}
                                </div>
                                <div style="font-size:12px; font-weight:bold; line-height:1.1; margin-bottom:2px; white-space:normal; overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;">
                                    ${textoAMostrar}
                                </div>
                                <div style="font-size:10px;">
                                    <i class="fa fa-user-md"></i> ${doctorSeguro}
                                </div>
                                ${p.retraso === 'SI' ? `<div style="font-size:10px; color:#ffe082; font-weight:bold; margin-top:2px;">⚠ Demorado</div>` : ''}
                            </div>`;
                        return { html: htmlStr };
                    }
                }
            });

            calendarObj.render();
        }

        // =========================================================================
        // CONEXION DE BOTONES DE NAVEGACION
        // =========================================================================
        $(document).off('click', '#btn-cal-prev').on('click', '#btn-cal-prev', function() { if (calendarObj) calendarObj.prev(); });
        $(document).off('click', '#btn-cal-next').on('click', '#btn-cal-next', function() { if (calendarObj) calendarObj.next(); });
        $(document).off('click', '#btn-cal-hoy').on('click', '#btn-cal-hoy', function() { if (calendarObj) calendarObj.today(); });

        $('#botones-vista-calendario .btn').off('click').on('click', function() {
            var nuevaVista = $(this).data('vista');
            if (calendarObj) calendarObj.changeView(nuevaVista);
        });

        // =========================================================================
        // 2. MODAL RESUMEN DIARIO
        // =========================================================================
        function abrirResumenDiario(fecha) {
            $('#resumen-fecha-titulo').text(moment(fecha).format('DD [de] MMMM [de] YYYY'));
            $('#btn-nueva-cita-resumen').data('fecha', fecha);
            $('#tabla-resumen-dia tbody').html(
                '<tr><td colspan="5" class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando...</td></tr>'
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
                    id_doctor:      (ROL_USUARIO === 'Doctor') ? ID_DOCTOR_PERFIL : ($('#filtro-doctor').val() || ''),
                    id_consultorio: $('#filtro-consultorio').val() || '',
                    csrf_token:     CSRF_TOKEN
                },
                success: function (r) {
                    var items = normalizar(r);
                    var eventos = items.filter(function (e) { return e.tipo === 'cita' || e.tipo === 'bloqueo'; });
                    var html  = '';

                    if (eventos.length > 0) {
                        $.each(eventos, function (i, c) {
                            var p = c.extendedProps || c || {}; 
                            if (c.tipo === 'bloqueo') {
                                html += '<tr style="background-color: #fdeaea;">' +
                                            '<td><b>' + moment(c.start).format('HH:mm') + '</b></td>' +
                                            '<td colspan="3"><b><i class="fa fa-lock text-danger"></i> BLOQUEO:</b> ' + escapeHTML(c.title || 'S/D') + '<br><small class="text-muted">Dr(a). ' + escapeHTML(p.doctor || 'S/D') + '</small></td>' +
                                            '<td><span class="label label-danger">Bloqueado</span></td>' +
                                        '</tr>';
                            } else {
                                html += '<tr>' +
                                            '<td><b>' + moment(c.start).format('HH:mm') + '</b></td>' +
                                            '<td>' + escapeHTML(p.paciente || c.title || 'S/D') + '<br><small class="text-muted">DNI: ' + escapeHTML(p.dni || 'S/D') + '</small></td>' +
                                            '<td>' + escapeHTML(p.cobertura || 'Particular') + '</td>' +
                                            '<td>' + escapeHTML(p.tratamiento || 'Consulta') + '</td>' +
                                            '<td><span class="label" style="background-color:' + (c.color || '#777') + '">' + escapeHTML(p.estado || '') + '</span></td>' +
                                        '</tr>';
                            }
                        });
                    } else {
                        html = '<tr><td colspan="5" class="text-center text-muted">Sin agenda para este día.</td></tr>';
                    }
                    $('#tabla-resumen-dia tbody').html(html);
                }
            });
        }

        // =========================================================================
        // 3. DETALLE DE CITA
        // =========================================================================
        function mostrarDetalleCita(ev) {
            var p = ev.extendedProps || {}; 

            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerDetallesCita', id_cita: ev.id, csrf_token: CSRF_TOKEN }, function (r) {
                var cita = (r && r.success && r.data) ? r.data : p;
                var estadoCita = cita.estado || p.estado || 'Pendiente';

                $('#detalle-paciente').text(cita.nombre_completo_paciente || p.paciente || 'S/D');
                $('#detalle-doctor').text(cita.nombre_doctor || p.doctor || 'S/D');
                $('#detalle-consultorio').text(cita.nombre_consultorio || p.consultorio || 'S/D');
                $('#detalle-motivo').text(cita.motivo || p.motivo || 'S/D');
                $('#detalle-estado').text(estadoCita);
                $('#detalle-inicio').text(cita.inicio_formateado || moment(ev.start).format('DD/MM/YYYY HH:mm'));
                $('#detalle-fin').text(cita.fin_formateado || (ev.end ? moment(ev.end).format('DD/MM/YYYY HH:mm') : 'En curso'));

                var $semaforo = $('#semaforo-cita');
                if ($semaforo.length) {
                    $semaforo.data('id-cita', ev.id).data('estado-actual', estadoCita).data('id-paciente', cita.id_paciente).data('cita-completa', cita); 
                }

                var $btnEspera    = $('#btn-estado-espera');
                var $btnCurso     = $('#btn-estado-curso');
                var $btnFinalizar = $('#btn-abrir-modal-finalizar');
                var $btnEditar    = $('.btn-editar-cita');
                var $btnCancelar  = $('#btn-abrir-modal-cancelar');

                $('#btn-imprimir-hoja').hide();
                if (estadoCita !== 'Cancelada' && estadoCita !== 'Ausente') {
                    $('#btn-imprimir-hoja').show();
                }

                $btnEspera.hide();
                $btnCurso.hide();
                $btnFinalizar.hide();
                $btnEditar.hide();
                $btnCancelar.hide();

                if (estadoCita !== 'Finalizada' && estadoCita !== 'Cancelada' && estadoCita !== 'Ausente') {
                    $btnCancelar.show(); 
                }

                if (estadoCita === 'Pendiente') {
                    if (ROL_USUARIO === 'Secretario' || ROL_USUARIO === 'Administrador') $btnEspera.show();
                    if (ROL_USUARIO === 'Doctor' || ROL_USUARIO === 'Administrador') $btnCurso.show(); 
                    if (ROL_USUARIO !== 'Doctor') $btnEditar.show();
                } else if (estadoCita === 'En Espera') {
                    if (ROL_USUARIO === 'Doctor' || ROL_USUARIO === 'Administrador') $btnCurso.show();
                    if (ROL_USUARIO !== 'Doctor') $btnEditar.show(); 
                } else if (estadoCita === 'En Curso') {
                    if (ROL_USUARIO === 'Doctor' || ROL_USUARIO === 'Administrador') $btnFinalizar.show();
                }

                $('#modal-detalle-cita').modal('show');

            }, 'json').fail(function () {
                $('#detalle-paciente').text(p.paciente || 'S/D');
                $('#detalle-doctor').text(p.doctor || 'S/D');
                $('#modal-detalle-cita').modal('show');
            });
        }

        // =========================================================================
        // 4. SEMÁFORO ESTÁNDAR 
        // =========================================================================
        $(document).on('click', '.btn-semaforo', function () {
            var $btn         = $(this);
            var id_cita      = $('#semaforo-cita').data('id-cita');
            var nuevo_estado = $btn.data('estado');

            if (!id_cita || !nuevo_estado) return;

            var textOriginal = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'cambiarEstadoSemaforo', id_cita: id_cita, estado: nuevo_estado, csrf_token: CSRF_TOKEN }, function (r) {
                if (r && r.success) {
                    $('#modal-detalle-cita').modal('hide');
                    refrescarAgendaGlobal();
                } else {
                    Swal.fire('Atención', (r && r.error) ? r.error : 'No se pudo cambiar el estado.', 'warning');
                }
            }, 'json').always(function(){
                $btn.prop('disabled', false).html(textOriginal);
            });
        });

        // =========================================================================
        // 5. TABLA DINÁMICA DE RECETAS Y DOCUMENTOS
        // =========================================================================
       function renderizarReceta() {
            var tbody = $('#tbody-receta-actual').empty();
            if (recetaActual.length === 0) {
                tbody.append('<tr><td colspan="5" class="text-center text-muted">La receta está vacía.</td></tr>');
            } else {
                recetaActual.forEach(function(item, index) {
                    var nombreSeguro = escapeHTML(item.nombre_completo);
                    var dosisSeguro = escapeHTML(item.dosis || '');
                    var frecSeguro = escapeHTML(item.frecuencia || '');
                    var instrucSeguro = escapeHTML(item.instrucciones || '');

                    var fila = `<tr>
                        <td><strong>${nombreSeguro}</strong></td>
                        <td><input type="text" class="form-control input-sm receta-dosis" data-index="${index}" value="${dosisSeguro}"></td>
                        <td><input type="text" class="form-control input-sm receta-frecuencia" data-index="${index}" value="${frecSeguro}"></td>
                        <td><input type="text" class="form-control input-sm receta-instrucciones" data-index="${index}" value="${instrucSeguro}"></td>
                        <td><button type="button" class="btn btn-danger btn-xs btn-quitar-medicamento" data-index="${index}"><i class="fa fa-times"></i></button></td>
                    </tr>`;
                    tbody.append(fila);
                });
            }
            $('#receta_json_hidden').val(JSON.stringify(recetaActual));
        }

        $('#btn-anadir-de-inventario').on('click', function() {
            var sel = $('#select-medicamento-inventario');
            if (!sel.val()) { Swal.fire('Atención', 'Seleccione medicamento.', 'warning'); return; }
            recetaActual.push({ id_presentacion: sel.val(), nombre_completo: sel.find(':selected').data('nombre') || sel.find(':selected').text().trim(), dosis: '', frecuencia: '', instrucciones: '' });
            renderizarReceta(); sel.val('').trigger('change'); 
        });

        $('#btn-anadir-manual').on('click', function() {
            var nombreLibre = $('#input-medicamento-manual').val().trim();
            if (!nombreLibre) { Swal.fire('Atención', 'Escriba el nombre.', 'warning'); return; }
            recetaActual.push({ id_presentacion: null, nombre_completo: nombreLibre, dosis: '', frecuencia: '', instrucciones: '' });
            renderizarReceta(); $('#input-medicamento-manual').val(''); 
        });

        $('#tbody-receta-actual').on('input', 'input', function() {
            var index = $(this).data('index');
            if ($(this).hasClass('receta-dosis'))        recetaActual[index].dosis = $(this).val();
            if ($(this).hasClass('receta-frecuencia'))   recetaActual[index].frecuencia = $(this).val();
            if ($(this).hasClass('receta-instrucciones')) recetaActual[index].instrucciones = $(this).val();
            $('#receta_json_hidden').val(JSON.stringify(recetaActual));
        });

        $('#tbody-receta-actual').on('click', '.btn-quitar-medicamento', function() {
            recetaActual.splice($(this).data('index'), 1); renderizarReceta();
        });

        $('#generar_certificado_check').on('change', function() { $('#contenedor_certificado').toggle(this.checked); });
        $('#generar_receta_check').on('change', function() { $('#contenedor_receta_pdf').toggle(this.checked); });
        $('#generar_orden_check').on('change', function() { $('#contenedor_orden').toggle(this.checked); });

        var plantillaCertificadoBase = ''; 

        function renderizarCertificado() {
            if (!plantillaCertificadoBase) return;
            var texto = plantillaCertificadoBase;
            var ini = $('#input_inicio_reposo').val();
            var fin = $('#input_fin_reposo').val();

            if (ini && fin) {
                var mIni = moment(ini); var mFin = moment(fin);
                var diffDias = mFin.diff(mIni, 'days') + 1; if(diffDias < 1) diffDias = 1; 
                texto = texto.replace(/{DIAS_REPOSO}/g, diffDias).replace(/{FECHA_INICIO_REPOSO}/g, mIni.format('DD/MM/YYYY')).replace(/{FECHA_FIN_REPOSO}/g, mFin.format('DD/MM/YYYY'));
            } else {
                texto = texto.replace(/{DIAS_REPOSO}/g, '___').replace(/{FECHA_INICIO_REPOSO}/g, '___').replace(/{FECHA_FIN_REPOSO}/g, '___');
            }
            $('#certificado_texto_final').val(texto);
            if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['certificado_texto_final']) CKEDITOR.instances['certificado_texto_final'].setData(texto);
        }

        $('#select_plantilla_certificado').on('change', function() {
            var id = $(this).val();
            if (!id) { plantillaCertificadoBase = ''; $('#certificado_texto_final').val(''); if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['certificado_texto_final']) CKEDITOR.instances['certificado_texto_final'].setData(''); return; }
            $.post(BASE_URL + 'Ajax/plantillas-documentosA.php', { action: 'obtener', id_plantilla: id, csrf_token: CSRF_TOKEN }, function(r) {
                plantillaCertificadoBase = r.contenido || ''; renderizarCertificado(); 
            }, 'json');
        });

        $('#input_inicio_reposo, #input_fin_reposo').on('change', renderizarCertificado);

        // MANEJADOR PARA PLANTILLA DE RECETA (Faltaba en el original)
        $('#select_plantilla_receta').on('change', function() {
            var id = $(this).val();
            if (!id) { 
                $('#receta_texto_final').val(''); 
                if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['receta_texto_final']) CKEDITOR.instances['receta_texto_final'].setData(''); 
                return; 
            }
            $.post(BASE_URL + 'Ajax/plantillas-documentosA.php', { action: 'obtener', id_plantilla: id, csrf_token: CSRF_TOKEN }, function(r) {
                var texto = r.contenido || '';
                $('#receta_texto_final').val(texto);
                if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['receta_texto_final']) CKEDITOR.instances['receta_texto_final'].setData(texto);
            }, 'json');
        });

        $('#select_plantilla_orden').on('change', function() {
            var id = $(this).val();
            if (!id) { $('#orden_texto_final').data('plantilla-raw', '').val(''); if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['orden_texto_final']) CKEDITOR.instances['orden_texto_final'].setData(''); return; }
            $.post(BASE_URL + 'Ajax/plantillas-documentosA.php', { action: 'obtener', id_plantilla: id, csrf_token: CSRF_TOKEN }, function(r) {
                $('#orden_texto_final').data('plantilla-raw', r.contenido || '').val('');
                if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['orden_texto_final']) CKEDITOR.instances['orden_texto_final'].setData('');
            }, 'json');
        });

        // =========================================================================
        // 6. APERTURA DE MODALES DE ACCIÓN
        // =========================================================================
        $(document).on('click', '#btn-abrir-modal-finalizar', function () {
            var id_cita = $('#semaforo-cita').data('id-cita');
            var id_paciente = $('#semaforo-cita').data('id-paciente');
            if (!id_cita) return;
            
            var $form = $('#form-finalizar-cita');
            $form[0].reset();
            $form.find('.select2').val('').trigger('change.select2'); 
            
            recetaActual = []; renderizarReceta();
            plantillaCertificadoBase = '';
            $('#input_inicio_reposo').val(moment().format('YYYY-MM-DD'));
            $('#input_fin_reposo').val(moment().format('YYYY-MM-DD'));

            $('#contenedor_certificado, #contenedor_receta_pdf, #contenedor_orden').hide();
            $('#id_cita_finalizar').val(id_cita);

            actualizarAfiliaciones($form, id_paciente);
            $('#modal-detalle-cita').modal('hide'); $('#modal-finalizar-cita').modal('show');
        });

        $(document).on('click', '#btn-abrir-modal-cancelar', function () {
            var id_cita = $('#semaforo-cita').data('id-cita');
            if (!id_cita) return;
            $('#form-cancelar-cita')[0].reset();
            $('#id_cita_cancelar').val(id_cita);
            $('#modal-detalle-cita').modal('hide'); $('#modal-cancelar-cita').modal('show');
        });

        $(document).on('click', '.btn-editar-cita', function () {
            var $semaforo = $('#semaforo-cita');
            var id_cita = $semaforo.data('id-cita');
            var cita = $semaforo.data('cita-completa');
            if (!id_cita || !cita) return;
            
            var $form = $('#modal-editar-cita form');
            $form[0].reset();
            $('#id_cita_editar').val(id_cita);
            $form.data('hora-pre', cita.inicio ? moment(cita.inicio).format('HH:mm:ss') : '');
            $form.data('cobertura-pre', cita.id_cobertura_aplicada || '');
            
            if ($('#consultorio_display_editar').is('select')) $('#consultorio_display_editar').val(cita.id_consultorio).trigger('change.select2');
            
            actualizarSelectoresPorConsultorio($form, cita.id_consultorio, cita.id_doctor, cita.id_tratamiento);

            if (cita.id_paciente) {
                $('#id_paciente_editar').val(cita.id_paciente).trigger('change.select2');
                actualizarAfiliaciones($form, cita.id_paciente, cita.id_cobertura_aplicada);
            }
            
            if (cita.inicio) {
                $('#fecha_editar').val(moment(cita.inicio).format('YYYY-MM-DD'));
                actualizarHorarios($form, $form.data('hora-pre'), cita.id_doctor, cita.id_consultorio);
            }

            $('#modal-detalle-cita').modal('hide'); $('#modal-editar-cita').modal('show');
        });

        // =========================================================================
        // 6.5. CARGA DE SEDES DEL DOCTOR EN EL MODAL DE NUEVA CITA
        // =========================================================================
        function cargarSedesDelDoctorSiAplica($modal) {
            if (ROL_USUARIO !== 'Doctor') return;

            var $selSede = $modal.find('.select-consultorio');
            if (!$selSede.length || $selSede.is('input[type="hidden"]')) return;
            if ($selSede.data('cargado')) return;

            $selSede.empty().append('<option value="">Cargando sedes...</option>').prop('disabled', true);

            $.post(BASE_URL + 'Ajax/citasA.php', {
                action: 'obtenerConsultoriosPorDoctor',
                csrf_token: CSRF_TOKEN
            }, function (r) {
                var lista = (r && r.success && r.data) ? (r.data.consultorios || []) : [];
                $selSede.empty().data('cargado', true);

                if (lista.length === 0) {
                    $selSede.append('<option value="">Sin sedes asignadas</option>').prop('disabled', true);
                    return;
                }

                $selSede.append('<option value="">Seleccione sede...</option>');
                $.each(lista, function (i, c) {
                    $selSede.append('<option value="' + c.id + '">' + c.nombre + '</option>');
                });
                $selSede.prop('disabled', false).trigger('change.select2');

                if (lista.length === 1) {
                    $selSede.val(lista[0].id).trigger('change');
                }
            }, 'json').fail(function () {
                $selSede.empty().append('<option value="">Error al cargar sedes</option>').prop('disabled', false);
            });
        }

        // =========================================================================
        // 7. ENVÍOS DE FORMULARIOS AJAX
        // =========================================================================
        $('#modal-nueva-cita form, #modal-editar-cita form').on('submit', function () {
            var $form = $(this);
            $form.find('input, select').removeAttr('disabled').prop('disabled', false);
            var horaValue = $form.find('.select-hora-inicio').val();
            var nameAttr = $form.closest('.modal').attr('id') === 'modal-editar-cita' ? 'hora_inicio_editar' : 'hora_inicio';
            if (horaValue) $form.append('<input type="hidden" name="' + nameAttr + '" value="' + horaValue + '">');
            var $btn = $form.find('button[type="submit"]');
            if ($btn.attr('name')) $form.append('<input type="hidden" name="' + $btn.attr('name') + '" value="1">');
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Procesando...');
            return true; 
        });

        $('#form-cancelar-cita').on('submit', function (e) {
            e.preventDefault();
            var $btn = $(this).find('button[type="submit"]');
            var originalText = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Cancelando...');

            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'cancelarCita', id_cita: $('#id_cita_cancelar').val(), motivo: $('#motivo_cancelacion').val(), csrf_token: CSRF_TOKEN }, function (r) {
                if (r && r.success) {
                    $('#modal-cancelar-cita').modal('hide'); refrescarAgendaGlobal(); Swal.fire('Éxito', 'Cita cancelada.', 'success');
                } else {
                    Swal.fire('Error', r.error || 'No se pudo cancelar.', 'error');
                }
            }, 'json').always(function () { $btn.prop('disabled', false).html(originalText); });
        });

        $('#form-finalizar-cita').on('submit', function (e) {
            e.preventDefault();
            var $btn = $(this).find('button[type="submit"]');
            var originalText = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

            if (typeof CKEDITOR !== 'undefined') {
                for (var instance in CKEDITOR.instances) CKEDITOR.instances[instance].updateElement();
            }

            var formData = new FormData(this);
            if (!$('#generar_certificado_check').is(':checked')) formData.set('certificado_texto_final', '');
            if (!$('#generar_receta_check').is(':checked')) formData.set('receta_texto_final', '');
            if (!$('#generar_orden_check').is(':checked')) {
                formData.set('orden_texto_final', '');
            } else {
                var plantillaOrdenRaw = $('#orden_texto_final').data('plantilla-raw');
                var estudios = formData.get('orden_texto_final') || '';
                if (plantillaOrdenRaw && plantillaOrdenRaw.trim() !== '') {
                    var diagnostico = $('textarea[name="observaciones"]').val() || 'Sin especificar';
                    formData.set('orden_texto_final', plantillaOrdenRaw.replace(/{DIAGNOSTICO}/g, diagnostico).replace(/{LISTA_ESTUDIOS_SOLICITADOS}/g, estudios).replace(/{DETALLE_ORDEN}/g, estudios));
                } 
            }
            formData.append('action', 'finalizarCita');
            formData.append('csrf_token', CSRF_TOKEN);

            $.ajax({
                url: BASE_URL + 'Ajax/citasA.php', type: 'POST', data: formData, processData: false, contentType: false, dataType: 'json',
                success: function (r) {
                    if (r && r.success) {
                        $('#modal-finalizar-cita').modal('hide'); refrescarAgendaGlobal(); Swal.fire('Finalizada', 'Atención registrada correctamente.', 'success');
                    } else {
                        Swal.fire('Error Clínico', r.error || 'No se pudo guardar la consulta.', 'warning');
                    }
                },
                complete: function () { $btn.prop('disabled', false).html(originalText); }
            });
        });

        // =========================================================================
        // 8-10. OTROS SELECTORES Y DROPDOWNS EN CADENA
        // =========================================================================
        function actualizarAfiliaciones(form, idPaciente, idCoberturaPre) {
            var $selectCob = form.find('.select-cobertura');
            if (!$selectCob.length || !idPaciente) return;
            $selectCob.empty().append('<option value="">Cargando coberturas...</option>').prop('disabled', true);
            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerAfiliacionesPaciente', id_paciente: idPaciente, csrf_token: CSRF_TOKEN }, function (r) {
                $selectCob.empty().append('<option value="">-- Particular --</option>');
                var lista = normalizar(r, 'afiliaciones'); 
                $.each(lista, function (i, af) {
                    var textoVisible = escapeHTML(af.nombre || af.obra_social || 'Obra Social') + (af.plan ? ' [Plan: ' + escapeHTML(af.plan) + ']' : '') + ' - Nro: ' + escapeHTML(af.numero_afiliado || 'Sin Nro');
                    $selectCob.append('<option value="' + af.id + '">' + textoVisible + '</option>');
                });
                $selectCob.prop('disabled', false);
                if (idCoberturaPre) $selectCob.val(idCoberturaPre).trigger('change');
                else if (form.data('cobertura-pre')) $selectCob.val(form.data('cobertura-pre')).trigger('change');
            }, 'json').fail(function () { $selectCob.empty().append('<option value="">Error al cargar</option>').prop('disabled', false); });
        }

        function actualizarSelectoresPorConsultorio(form, idConsultorio, idDocPre, idTratPre) {
            var $selectDoctores = form.find('.select-doctor');
            var $selectTratamientos = form.find('.select-tratamiento');
            $selectDoctores.empty().append('<option value="">Cargando...</option>').prop('disabled', true);
            $selectTratamientos.empty().append('<option value="">Cargando...</option>').prop('disabled', true);
            if (!idConsultorio) return;

            var cacheKey = 'con_' + idConsultorio;
            if (_cacheDocConsultorio[cacheKey]) {
                _rellenarSelectDoctores($selectDoctores, _cacheDocConsultorio[cacheKey], idDocPre);
            } else {
                $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerDoctoresPorConsultorio', id_consultorio: idConsultorio, csrf_token: CSRF_TOKEN }, function (r) {
                    var lista = (r && r.success && r.data) ? (r.data.doctores || []) : [];
                    _cacheDocConsultorio[cacheKey] = lista; _rellenarSelectDoctores($selectDoctores, lista, idDocPre);
                }, 'json');
            }

            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerTratamientosPorConsultorio', id_consultorio: idConsultorio, csrf_token: CSRF_TOKEN }, function (r) {
                $selectTratamientos.empty().append('<option value="">Seleccione tratamiento...</option>');
                var lista = (r && r.success && r.data) ? (r.data.tratamientos || []) : [];
                $.each(lista, function (i, t) { $selectTratamientos.append('<option value="' + t.id + '">' + escapeHTML(t.nombre) + '</option>'); });
                $selectTratamientos.prop('disabled', false);
                if (idTratPre) $selectTratamientos.val(idTratPre).trigger('change.select2');
            }, 'json');
        }

        function _rellenarSelectDoctores($select, lista, idPre) {
            $select.empty().append('<option value="">Seleccione doctor...</option>');
            $.each(lista, function (i, d) { $select.append('<option value="' + d.id + '">' + escapeHTML(d.nombre) + ' ' + escapeHTML(d.apellido) + '</option>'); });
            $select.prop('disabled', false); if (idPre) $select.val(idPre); $select.trigger('change.select2'); 
        }

       function actualizarHorarios(form, horaSeleccionar, idDocForzado, idConsultorioForzado) {
            var idDoctor      = idDocForzado || form.find('.select-doctor').val() || form.find('.doctor-oculto').val();
            var idConsultorio = idConsultorioForzado || form.find('.select-consultorio').val() || $('#filtro-consultorio').val();
            var fecha         = form.find('.input-fecha').val();
            var $inputHorario = form.find('.select-hora-inicio');
            var $infoBadge    = form.find('small[id^="info-horario-doctor"]');

            if (!horaSeleccionar) horaSeleccionar = form.data('hora-pre');
            $inputHorario.prop('disabled', false).removeAttr('disabled');
            if (horaSeleccionar) {
                $inputHorario.val(horaSeleccionar.length > 5 ? horaSeleccionar.substring(0, 5) : horaSeleccionar);
            } else if (!$inputHorario.val()) {
                $inputHorario.val(moment().format('HH:mm'));
            }

            if (!idDoctor || idDoctor === '')          idDoctor = undefined;
            if (!idConsultorio || idConsultorio === '') idConsultorio = undefined;
            if (idDoctor)      idDoctor = form.find('.doctor-oculto').val() || idDoctor;
            if (idConsultorio) idConsultorio = idConsultorio || $('#filtro-consultorio').val();

            if (!idConsultorio) {
                $infoBadge.html('<i class="fa fa-info-circle text-muted"></i> Seleccione una sede para ver la disponibilidad.');
                return;
            }
            if (!idDoctor) {
                $infoBadge.html('<i class="fa fa-info-circle text-muted"></i> Seleccione un doctor.');
                return;
            }
            if (!fecha) {
                $infoBadge.html('<i class="fa fa-info-circle text-muted"></i> Seleccione una fecha.');
                return;
            }

            $infoBadge.html('<i class="fa fa-spinner fa-spin"></i> Consultando disponibilidad...');

            $.post(BASE_URL + 'Ajax/citasA.php', {
                action: 'obtenerHorariosDisponibles',
                id_doctor: idDoctor,
                id_consultorio: idConsultorio,
                fecha: fecha,
                csrf_token: CSRF_TOKEN
            }, function (r) {
                if (!r || !r.success) {
                    $infoBadge.html('<i class="fa fa-times text-danger"></i> ' 
                        + (r && r.error ? escapeHTML(r.error) : 'Error al consultar disponibilidad.'));
                    return;
                }

                var horarios   = Array.isArray(r.data.horarios) ? r.data.horarios : [];
                var rangoBase  = r.data.rango_base || null;
                var trabaja    = !!r.data.trabaja;

                if (!rangoBase && horarios.length > 0) {
                    rangoBase = { inicio: horarios[0], fin: horarios[horarios.length - 1] };
                    trabaja = true;
                }

                if (!trabaja) {
                    $infoBadge.html('<i class="fa fa-info-circle text-muted"></i> El doctor no atiende en esta sede este día.');
                    return;
                }

                if (horarios.length > 0) {
                    $infoBadge.html('<i class="fa fa-info-circle text-green"></i> Atiende de <b>'
                        + escapeHTML(rangoBase.inicio) + '</b> a <b>' + escapeHTML(rangoBase.fin) + '</b> · Turnos libres: <b>'
                        + horarios.length + '</b>');
                    return;
                }

                $infoBadge.html('<i class="fa fa-warning text-orange"></i> Atiende de <b>'
                    + escapeHTML(rangoBase.inicio) + '</b> a <b>' + escapeHTML(rangoBase.fin) + '</b> · <b>Sin turnos libres este día.</b>');

            }, 'json').fail(function (xhr) {
                $infoBadge.html('<i class="fa fa-times text-danger"></i> Error de red al consultar.');
            });
        }

        // =========================================================================
        // 11. FILTRO BARRA SUPERIOR
        // =========================================================================
        $('#filtro-consultorio').on('change', function () {
            var idConsultorio = $(this).val();
            var $selectDoctor = $('#filtro-doctor');

            if (!idConsultorio) {
                $selectDoctor.empty().append('<option value="">-- Sede primero --</option>').prop('disabled', true).trigger('change.select2');
                cargarCalendarioDinamico();
                return;
            }

            $selectDoctor.empty().append('<option value="">Cargando doctores...</option>').prop('disabled', true).trigger('change.select2');
            var cacheKey = 'con_' + idConsultorio;
            
            if (_cacheDocConsultorio[cacheKey]) {
                _rellenarSelectDoctores($selectDoctor, _cacheDocConsultorio[cacheKey]);
            } else {
                $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerDoctoresPorConsultorio', id_consultorio: idConsultorio, csrf_token: CSRF_TOKEN }, function (r) {
                    var lista = (r && r.success && r.data) ? (r.data.doctores || []) : [];
                    _cacheDocConsultorio[cacheKey] = lista; _rellenarSelectDoctores($selectDoctor, lista);
                }, 'json');
            }

            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerHorarioConsultorio', id_consultorio: idConsultorio, csrf_token: CSRF_TOKEN }, function(res) {
                var hor = parsearHorarios(res.data); inicializarCalendario(hor.apertura, hor.cierre);
            }, 'json');
        });

        // =========================================================================
        // 12. INICIALIZACIÓN
        // =========================================================================
        cargarCalendarioDinamico();

        $('#btn-nueva-cita-resumen').on('click', function () {
            var fecha = $(this).data('fecha');
            $('#modal-resumen-dia').one('hidden.bs.modal', function () {
                if (calendarObj) { calendarObj.gotoDate(fecha); calendarObj.changeView('timeGridDay'); }
                $('#modal-nueva-cita .input-fecha').val(fecha).trigger('change');
                $('#modal-nueva-cita').modal('show');
            });
            $('#modal-resumen-dia').modal('hide');
        });

        $(document).on('click', '#btn-imprimir-hoja', function(e) {
            var idCita = $('#semaforo-cita').data('id-cita');
            if (!idCita) { 
                e.preventDefault(); 
                Swal.fire('Atención', 'No hay cita seleccionada.', 'warning'); 
                return; 
            }
    
            $(this).attr('href', BASE_URL + 'Vistas/modulos/generar_hoja_servicio.php?id=' + idCita);
        });

        $('#filtro-doctor, #filtro-estado').on('change', refrescarAgendaGlobal);
        $('#btn-buscar-filtro').on('click', refrescarAgendaGlobal);
        $('#filtro-paciente').on('keypress', function (e) { if (e.which === 13) refrescarAgendaGlobal(); });

        $('#limpiar-filtros').on('click', function () {
            $('#filtro-paciente, #filtro-estado, #filtro-fecha').val('');
            if ($('#filtro-consultorio').is('select')) $('#filtro-consultorio').val('').trigger('change.select2'); 
            if ($('#filtro-doctor').is('select')) {
                if (ROL_USUARIO === 'Secretario') $('#filtro-doctor').val('').trigger('change.select2'); 
                else $('#filtro-doctor').empty().append('<option value="">-- Sede primero --</option>').prop('disabled', true).trigger('change.select2');
            }
            _cacheDocConsultorio = {}; refrescarAgendaGlobal();
        });

        $('#filtro-fecha').on('change', function () {
            var fecha = $(this).val();
            if (fecha && calendarObj) {
                calendarObj.gotoDate(fecha); calendarObj.changeView('timeGridDay');
                $('#botones-vista-calendario .btn').removeClass('active'); $('#botones-vista-calendario .btn[data-vista="timeGridDay"]').addClass('active');
            }
        });

        $('#modal-nueva-cita').on('show.bs.modal', function () {
            cargarSedesDelDoctorSiAplica($(this));
        });

        $('.select-paciente').on('change select2:select', function () { 
            actualizarAfiliaciones($(this).closest('form'), $(this).val()); 
        });

        $('#modal-nueva-cita, #modal-editar-cita').on('change', '.select-consultorio', function () {
            var $form = $(this).closest('form');
            var idCon = $(this).val();

            actualizarSelectoresPorConsultorio($form, idCon);
            actualizarHorarios($form, null, null, idCon);
        });

        $('#modal-nueva-cita, #modal-editar-cita').on('change', '.select-doctor, .input-fecha', function () { 
            actualizarHorarios($(this).closest('form'), null, null, $(this).closest('form').find('.select-consultorio').val() || $('#filtro-consultorio').val()); 
        });

        // =========================================================================
        // 13. AUTO-CARGA SECRETARIOS
        // =========================================================================
        if (ROL_USUARIO === 'Secretario' && ID_CONSULTORIO_SESION) {
            var sFiltro = $('#filtro-doctor'), sDocN = $('#modal-nueva-cita .select-doctor'), sDocE = $('#modal-editar-cita .select-doctor'), sTratN = $('#modal-nueva-cita .select-tratamiento'), sTratE = $('#modal-editar-cita .select-tratamiento');
            sFiltro.empty().prop('disabled', true); sDocN.empty().prop('disabled', true); sDocE.empty().prop('disabled', true); sTratN.empty().prop('disabled', true); sTratE.empty().prop('disabled', true);
            
            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerDoctoresPorConsultorio', id_consultorio: ID_CONSULTORIO_SESION, csrf_token: CSRF_TOKEN }, function (r) {
                var l = (r && r.success && r.data) ? (r.data.doctores || []) : [];
                sFiltro.append('<option value="">-- Todos --</option>'); sDocN.append('<option value="">Seleccione...</option>'); sDocE.append('<option value="">Seleccione...</option>');
                $.each(l, function (i, d) { var o = '<option value="' + d.id + '">' + escapeHTML(d.nombre) + ' ' + escapeHTML(d.apellido) + '</option>'; sFiltro.append(o); sDocN.append(o); sDocE.append(o); });
                sFiltro.prop('disabled', false).trigger('change.select2'); sDocN.prop('disabled', false).trigger('change.select2'); sDocE.prop('disabled', false).trigger('change.select2');
            }, 'json');

            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerTratamientosPorConsultorio', id_consultorio: ID_CONSULTORIO_SESION, csrf_token: CSRF_TOKEN }, function (r) {
                var l = (r && r.success && r.data) ? (r.data.tratamientos || []) : [];
                sTratN.append('<option value="">Seleccione...</option>'); sTratE.append('<option value="">Seleccione...</option>');
                $.each(l, function (i, t) { var o = '<option value="' + t.id + '">' + escapeHTML(t.nombre) + '</option>'; sTratN.append(o); sTratE.append(o); });
                sTratN.prop('disabled', false).trigger('change.select2'); sTratE.prop('disabled', false).trigger('change.select2');
            }, 'json');
        }
    };

    if (window.jQuery) iniciarModuloCalendario(window.jQuery);
    else window.addEventListener('load', function() { if (window.jQuery) iniciarModuloCalendario(window.jQuery); });
})();