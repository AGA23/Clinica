/* Archivo: Vistas/js/calendario.js */
/* Controlador Frontend para la Agenda Médica y FullCalendar */

(function() {
    var iniciarModuloCalendario = function($) {
        
        var $calGlobal = $('#calendario-maestro');
        var _cacheDocConsultorio = {};
        var recetaActual = []; 

        // ── Select2 Inicialización Temprana ──────────────────────────────────────
        try {
            $('#modal-nueva-cita .select2').select2({ dropdownParent: $('#modal-nueva-cita'), width: '100%', language: 'es' });
            $('#modal-editar-cita .select2').select2({ dropdownParent: $('#modal-editar-cita'), width: '100%', language: 'es' });
            $('#modal-finalizar-cita .select2').select2({ width: '100%', language: 'es' });
            $('.select2').not('#modal-nueva-cita .select2, #modal-editar-cita .select2, #modal-finalizar-cita .select2').select2({ width: '100%', language: 'es' });
        } catch (e) {
            console.warn('Select2 no disponible: ' + e.message);
        }

        // =========================================================================
        // HELPERS
        // =========================================================================

        function refrescarAgendaGlobal() {
            if ($calGlobal.data('fullCalendar')) {
                $calGlobal.fullCalendar('refetchEvents');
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

        // =========================================================================
        // 1. CARGA DINÁMICA DEL CALENDARIO
        // =========================================================================
        function cargarCalendarioDinamico() {
            var calendarioInicializado = false;

            var fallbackTimer = setTimeout(function() {
                if (!calendarioInicializado) {
                    calendarioInicializado = true;
                    inicializarCalendario('08:00:00', '20:00:00');
                }
            }, 2000);

            $.post(BASE_URL + 'Ajax/citasA.php', { action: 'obtenerConfiguracionClinica' })
             .done(function (res) {
                 if (calendarioInicializado) return; 
                 clearTimeout(fallbackTimer);
                 calendarioInicializado = true;

                 var cfg = {};
                 try {
                     cfg = (typeof res === 'object') ? (res.data || res) : (JSON.parse(res).data || JSON.parse(res));
                 } catch(e) {}

                 var apertura = cfg.apertura || '08:00:00';
                 var cierre   = cfg.cierre   || '20:00:00';
                 
                 inicializarCalendario(apertura, cierre);
             })
             .fail(function () {
                 if (calendarioInicializado) return;
                 clearTimeout(fallbackTimer);
                 calendarioInicializado = true;
                 inicializarCalendario('08:00:00', '20:00:00');
             });
        }

        function inicializarCalendario(apertura, cierre) {
            var vistaActual = 'month';
            var fechaActual = moment();

            if ($calGlobal.data('fullCalendar')) {
                vistaActual = $calGlobal.fullCalendar('getView').name;
                fechaActual = $calGlobal.fullCalendar('getDate');
                $calGlobal.fullCalendar('destroy');
            }

            var ahora             = moment().format('HH:mm:ss');
            var mostrarIndicador  = (ahora >= apertura && ahora <= cierre);

            $calGlobal.fullCalendar({
                header: {
                    left:   'prev,next today',
                    center: 'title',
                    right:  'month,agendaWeek,agendaDay'
                },
                locale:        'es',
                defaultView:   vistaActual, 
                defaultDate:   fechaActual, 
                navLinks:      false,
                selectable:    false,
                selectHelper:  false,
                nowIndicator:  mostrarIndicador,
                minTime:       apertura,
                maxTime:       cierre,
                slotDuration:  '00:15:00',
                snapDuration:  '00:15:00',
                businessHours: {
                    dow:   [1, 2, 3, 4, 5, 6],
                    start: apertura,
                    end:   cierre
                },

                events: function (start, end, timezone, callback) {
                    $.ajax({
                        url:      BASE_URL + 'Ajax/citasA.php',
                        type:     'GET',
                        dataType: 'json',
                        data: {
                            action:         'obtenerCitasAdmin',
                            id_consultorio: $('#filtro-consultorio').val() || '',
                            id_doctor:      $('#filtro-doctor').val()      || '',
                            paciente:       $('#filtro-paciente').val()    || '',
                            estado:         $('#filtro-estado').val()      || '',
                            start:          start.format('YYYY-MM-DD'),
                            end:            end.format('YYYY-MM-DD')
                        },
                        success: function (r) {
                            callback(normalizar(r, 'citas'));
                        },
                        error: function (xhr, status, err) {
                            mostrarErrorCalendario('No se pudieron cargar las citas.');
                            callback([]);
                        }
                    });
                },

                dayClick: function (date) {
                    abrirResumenDiario(date.format('YYYY-MM-DD'));
                },

                eventClick: function (calEvent) {
                    // Modal Especial para Bloqueos
                    if (calEvent.tipo === 'bloqueo') {
                        var p = calEvent.extendedProps || {};
                        var inicio = moment(calEvent.start).format('DD/MM/YYYY HH:mm');
                        var fin = calEvent.end ? moment(calEvent.end).format('DD/MM/YYYY HH:mm') : 'Sin fin definido';
                        
                        Swal.fire({
                            title: '<i class="fa fa-lock text-red"></i> Agenda Bloqueada',
                            html: '<div style="text-align: left; font-size: 16px;">' +
                                  '<hr>' +
                                  '<b>Doctor:</b> ' + (p.doctor || 'S/D') + '<br><br>' +
                                  '<b>Matrícula:</b> ' + (p.matricula || 'No registrada') + '<br><br>' +
                                  '<b>Sede:</b> ' + (p.consultorio || 'S/D') + '<br><br>' +
                                  '<b>Desde:</b> ' + inicio + '<br><br>' +
                                  '<b>Hasta:</b> ' + fin + '<br><br>' +
                                  '<div class="alert alert-danger" style="margin-top: 10px;"><b>Motivo:</b> ' + (calEvent.title || 'S/D') + '</div>' +
                                  '</div>',
                            showCancelButton: true, // Habilitamos el segundo botón
                            confirmButtonColor: '#2c3e50',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Cerrar',
                            cancelButtonText: '<i class="fa fa-trash"></i> Eliminar Bloqueo'
                        }).then((result) => {
                            // Si el usuario hace clic en "Eliminar Bloqueo" (que es el botón de cancelar en SweetAlert)
                            if (result.dismiss === Swal.DismissReason.cancel) {
                                Swal.fire({
                                    title: '¿Eliminar este bloqueo?',
                                    text: 'Se liberará el horario en la agenda. Esta acción no se puede deshacer.',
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
                                            id_bloqueo: calEvent.id
                                        }, function(r) {
                                            if (r && r.success) {
                                                refrescarAgendaGlobal();
                                                Swal.fire('Eliminado', r.message || 'Bloqueo eliminado correctamente.', 'success');
                                            } else {
                                                Swal.fire('Acción denegada', r.error || 'No se pudo eliminar el bloqueo.', 'error');
                                            }
                                        }, 'json').fail(function() {
                                            Swal.fire('Error', 'Falla de conexión con el servidor.', 'error');
                                        });
                                    }
                                });
                            }
                        });
                        return; // Detiene la ejecución para no abrir la tarjeta de citas normales
                    }
                    
                    mostrarDetalleCita(calEvent);
                },

                eventRender: function (event, element) {
                    if (event.tipo !== 'cita') return;
                    var p = event.extendedProps || {};
                    element.find('.fc-content').html(
                        '<div style="color:#fff; padding:2px;">' +
                            '<div class="fc-time"><i class="fa fa-clock-o"></i> ' + moment(event.start).format('HH:mm') + '</div>' +
                            '<div class="fc-title"><b>' + (event.title || '') + '</b></div>' +
                            '<div style="font-size:10px;"><i class="fa fa-user-md"></i> ' + (p.doctor || 'S/D') + '</div>' +
                            (p.retraso === 'SI' ? '<div style="font-size:10px;color:#ffe082;">⚠ Demorado</div>' : '') +
                        '</div>'
                    );
                }
            });
        }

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
                    id_doctor:      $('#filtro-doctor').val()      || '',
                    id_consultorio: $('#filtro-consultorio').val() || ''
                },
                success: function (r) {
                    var items = normalizar(r);
                    var eventos = items.filter(function (e) { return e.tipo === 'cita' || e.tipo === 'bloqueo'; });
                    var html  = '';

                    if (eventos.length > 0) {
                        $.each(eventos, function (i, c) {
                            var p = c.extendedProps || {};
                            
                            if (c.tipo === 'bloqueo') {
                                html += '<tr style="background-color: #fdeaea;">' +
                                            '<td><b>' + moment(c.start).format('HH:mm') + '</b></td>' +
                                            '<td colspan="3"><b><i class="fa fa-lock text-danger"></i> BLOQUEO DE AGENDA:</b> ' + (c.title || 'S/D') + '<br><small class="text-muted">Dr(a). ' + (p.doctor || 'S/D') + '</small></td>' +
                                            '<td><span class="label label-danger">Bloqueado</span></td>' +
                                        '</tr>';
                            } else {
                                html += '<tr>' +
                                            '<td><b>' + moment(c.start).format('HH:mm') + '</b></td>' +
                                            '<td>' + (p.paciente || c.title || 'S/D') +
                                                '<br><small class="text-muted">DNI: ' + (p.dni || 'S/D') + '</small></td>' +
                                            '<td>' + (p.cobertura   || 'Particular') + '</td>' +
                                            '<td>' + (p.tratamiento || 'Consulta')   + '</td>' +
                                            '<td><span class="label" style="background-color:' + (c.color || '#777') + '">' + (p.estado || '') + '</span></td>' +
                                        '</tr>';
                            }
                        });
                    } else {
                        html = '<tr><td colspan="5" class="text-center text-muted">Sin agenda para este día.</td></tr>';
                    }
                    $('#tabla-resumen-dia tbody').html(html);
                },
                error: function () {
                    $('#tabla-resumen-dia tbody').html(
                        '<tr><td colspan="5" class="text-center text-danger">Error al cargar la agenda.</td></tr>'
                    );
                }
            });
        }

        // =========================================================================
        // 3. DETALLE DE CITA
        // =========================================================================
        function mostrarDetalleCita(calEvent) {
            var p = calEvent.extendedProps || {};

            $.post(BASE_URL + 'Ajax/citasA.php', {
                action:  'obtenerDetallesCita',
                id_cita: calEvent.id
            }, function (r) {
                var cita = (r && r.success && r.data) ? r.data : p;
                var estadoCita = cita.estado || p.estado || 'Pendiente';

                $('#detalle-paciente').text(cita.nombre_completo_paciente || p.paciente || 'S/D');
                $('#detalle-doctor').text(cita.nombre_doctor || p.doctor || 'S/D');
                $('#detalle-consultorio').text(cita.nombre_consultorio || p.consultorio || 'S/D');
                $('#detalle-motivo').text(cita.motivo || p.motivo || 'S/D');
                $('#detalle-estado').text(estadoCita);
                $('#detalle-inicio').text(cita.inicio_formateado || moment(calEvent.start).format('DD/MM/YYYY HH:mm'));
                $('#detalle-fin').text(cita.fin_formateado || (calEvent.end ? moment(calEvent.end).format('DD/MM/YYYY HH:mm') : 'En curso'));

                var $semaforo = $('#semaforo-cita');
                if ($semaforo.length) {
                    $semaforo.data('id-cita', calEvent.id)
                             .data('estado-actual', estadoCita)
                             .data('id-paciente', cita.id_paciente); 
                }

                var $btnEspera    = $('#btn-estado-espera');
                var $btnCurso     = $('#btn-estado-curso');
                var $btnFinalizar = $('#btn-abrir-modal-finalizar');
                var $btnEditar    = $('.btn-editar-cita');
                var $btnCancelar  = $('#btn-abrir-modal-cancelar');

                $btnEspera.hide();
                $btnCurso.hide();
                $btnFinalizar.hide();
                $btnEditar.hide();
                $btnCancelar.hide();

                if (estadoCita !== 'Finalizada' && estadoCita !== 'Cancelada' && estadoCita !== 'Ausente') {
                    $btnCancelar.show(); 
                }

                if (estadoCita === 'Pendiente') {
                    $btnEspera.show();
                    if (typeof ROL_USUARIO !== 'undefined' && ROL_USUARIO !== 'Doctor') $btnEditar.show();
                } else if (estadoCita === 'En Espera') {
                    $btnCurso.show();
                    if (typeof ROL_USUARIO !== 'undefined' && ROL_USUARIO !== 'Doctor') $btnEditar.show(); 
                } else if (estadoCita === 'En Curso') {
                    if (typeof ROL_USUARIO !== 'undefined' && ROL_USUARIO === 'Doctor') $btnFinalizar.show();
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

            $.post(BASE_URL + 'Ajax/citasA.php', {
                action:  'cambiarEstadoSemaforo',
                id_cita: id_cita,
                estado:  nuevo_estado
            }, function (r) {
                if (r && r.success) {
                    $('#modal-detalle-cita').modal('hide');
                    refrescarAgendaGlobal();
                } else {
                    var msg = (r && r.error) ? r.error : 'No se pudo cambiar el estado.';
                    alert('⚠ ' + msg);
                }
            }, 'json')
            .always(function(){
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
                    var fila = '<tr>' +
                        '<td><strong>' + item.nombre_completo + '</strong></td>' +
                        '<td><input type="text" class="form-control input-sm receta-dosis" data-index="'+index+'" value="'+(item.dosis||'')+'"></td>' +
                        '<td><input type="text" class="form-control input-sm receta-frecuencia" data-index="'+index+'" value="'+(item.frecuencia||'')+'"></td>' +
                        '<td><input type="text" class="form-control input-sm receta-instrucciones" data-index="'+index+'" value="'+(item.instrucciones||'')+'"></td>' +
                        '<td><button type="button" class="btn btn-danger btn-xs btn-quitar-medicamento" data-index="'+index+'"><i class="fa fa-times"></i></button></td>' +
                    '</tr>';
                    tbody.append(fila);
                });
            }
            $('#receta_json_hidden').val(JSON.stringify(recetaActual));
        }

        $('#btn-anadir-de-inventario').on('click', function() {
            var sel = $('#select-medicamento-inventario');
            if (!sel.val()) {
                alert('Atención: Seleccione un medicamento del inventario primero.');
                return;
            }

            recetaActual.push({
                id_presentacion: sel.val(),
                nombre_completo: sel.find(':selected').data('nombre') || sel.find(':selected').text().trim(),
                dosis: '',
                frecuencia: '',
                instrucciones: ''
            });

            renderizarReceta();
            sel.val('').trigger('change'); 
        });

        $('#btn-anadir-manual').on('click', function() {
            var nombreLibre = $('#input-medicamento-manual').val().trim();
            if (!nombreLibre) {
                alert('Atención: Escriba el nombre del medicamento manual.');
                return;
            }

            recetaActual.push({
                id_presentacion: null, 
                nombre_completo: nombreLibre,
                dosis: '',
                frecuencia: '',
                instrucciones: ''
            });

            renderizarReceta();
            $('#input-medicamento-manual').val(''); 
        });

        $('#tbody-receta-actual').on('input', 'input', function() {
            var index = $(this).data('index');
            if ($(this).hasClass('receta-dosis'))         recetaActual[index].dosis = $(this).val();
            if ($(this).hasClass('receta-frecuencia'))    recetaActual[index].frecuencia = $(this).val();
            if ($(this).hasClass('receta-instrucciones')) recetaActual[index].instrucciones = $(this).val();
            $('#receta_json_hidden').val(JSON.stringify(recetaActual));
        });

        $('#tbody-receta-actual').on('click', '.btn-quitar-medicamento', function() {
            recetaActual.splice($(this).data('index'), 1);
            renderizarReceta();
        });

        $('#generar_certificado_check').on('change', function() {
            $('#contenedor_certificado').toggle(this.checked);
        });
        
        $('#generar_receta_check').on('change', function() {
            $('#contenedor_receta_pdf').toggle(this.checked);
        });

        var plantillaCertificadoBase = ''; 

        function renderizarCertificado() {
            if (!plantillaCertificadoBase) return;
            
            var texto = plantillaCertificadoBase;
            var ini = $('#input_inicio_reposo').val();
            var fin = $('#input_fin_reposo').val();

            if (ini && fin) {
                var mIni = moment(ini);
                var mFin = moment(fin);
                var diffDias = mFin.diff(mIni, 'days') + 1;
                if(diffDias < 1) diffDias = 1; 

                texto = texto.replace(/{DIAS_REPOSO}/g, diffDias);
                texto = texto.replace(/{FECHA_INICIO_REPOSO}/g, mIni.format('DD/MM/YYYY'));
                texto = texto.replace(/{FECHA_FIN_REPOSO}/g, mFin.format('DD/MM/YYYY'));
            } else {
                texto = texto.replace(/{DIAS_REPOSO}/g, '___');
                texto = texto.replace(/{FECHA_INICIO_REPOSO}/g, '___');
                texto = texto.replace(/{FECHA_FIN_REPOSO}/g, '___');
            }

            $('#certificado_texto_final').val(texto);
            if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['certificado_texto_final']) {
                CKEDITOR.instances['certificado_texto_final'].setData(texto);
            }
        }

        $('#select_plantilla_certificado').on('change', function() {
            var id = $(this).val();
            if (!id) { 
                plantillaCertificadoBase = '';
                $('#certificado_texto_final').val(''); 
                if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['certificado_texto_final']) {
                    CKEDITOR.instances['certificado_texto_final'].setData('');
                }
                return; 
            }
            
            $.post(BASE_URL + 'Ajax/plantillas-documentosA.php', { action: 'obtener', id_plantilla: id }, function(r) {
                var res = normalizar(r);
                plantillaCertificadoBase = res.contenido || r.contenido || '';
                renderizarCertificado(); 
            }, 'json');
        });

        $('#input_inicio_reposo, #input_fin_reposo').on('change', function() {
            renderizarCertificado();
        });

        $('#select_plantilla_receta').on('change', function() {
            var id = $(this).val();
            if (!id) { 
                $('#receta_texto_final').val(''); 
                if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['receta_texto_final']) {
                    CKEDITOR.instances['receta_texto_final'].setData('');
                }
                return; 
            }
            $.post(BASE_URL + 'Ajax/plantillas-documentosA.php', { action: 'obtener', id_plantilla: id }, function(r) {
                var res = normalizar(r);
                var texto = res.contenido || r.contenido || '';
                $('#receta_texto_final').val(texto);
                if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['receta_texto_final']) {
                    CKEDITOR.instances['receta_texto_final'].setData(texto);
                }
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
            
            recetaActual = [];
            renderizarReceta();

            plantillaCertificadoBase = '';
            $('#input_inicio_reposo').val(moment().format('YYYY-MM-DD'));
            $('#input_fin_reposo').val(moment().format('YYYY-MM-DD'));

            $('#contenedor_certificado, #contenedor_receta_pdf').hide();
            $('#id_cita_finalizar').val(id_cita);

            actualizarAfiliaciones($form, id_paciente);

            $('#modal-detalle-cita').modal('hide');
            $('#modal-finalizar-cita').modal('show');
        });

        $(document).on('click', '#btn-abrir-modal-cancelar', function () {
            var id_cita = $('#semaforo-cita').data('id-cita');
            if (!id_cita) return;
            
            $('#form-cancelar-cita')[0].reset();
            $('#id_cita_cancelar').val(id_cita);
            
            $('#modal-detalle-cita').modal('hide');
            $('#modal-cancelar-cita').modal('show');
        });

        $(document).on('click', '.btn-editar-cita', function () {
            var id_cita = $('#semaforo-cita').data('id-cita');
            if (!id_cita) return;
            
            $('#id_cita_editar').val(id_cita);
            $('#modal-detalle-cita').modal('hide');
            $('#modal-editar-cita').modal('show');
        });

        // =========================================================================
        // 7. ENVÍOS DE FORMULARIOS AJAX
        // =========================================================================
        $('#form-cancelar-cita').on('submit', function (e) {
            e.preventDefault();
            var $btn = $(this).find('button[type="submit"]');
            var originalText = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Cancelando...');

            $.post(BASE_URL + 'Ajax/citasA.php', {
                action: 'cancelarCita',
                id_cita: $('#id_cita_cancelar').val(),
                motivo: $('#motivo_cancelacion').val()
            }, function (r) {
                if (r && r.success) {
                    $('#modal-cancelar-cita').modal('hide');
                    refrescarAgendaGlobal();
                    alert('La cita fue cancelada exitosamente.');
                } else {
                    alert('Error: ' + (r.error || 'No se pudo cancelar.'));
                }
            }, 'json')
            .fail(function() {
                alert("Error de red al intentar cancelar la cita.");
            })
            .always(function () {
                $btn.prop('disabled', false).html(originalText);
            });
        });

        $('#form-finalizar-cita').on('submit', function (e) {
            e.preventDefault();
            var $btn = $(this).find('button[type="submit"]');
            var originalText = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

            var formData = new FormData(this);
            formData.append('action', 'finalizarCita');

            $.ajax({
                url: BASE_URL + 'Ajax/citasA.php',
                type: 'POST',
                data: formData,
                processData: false, 
                contentType: false, 
                dataType: 'json',
                success: function (r) {
                    if (r && r.success) {
                        $('#modal-finalizar-cita').modal('hide');
                        refrescarAgendaGlobal();
                        alert('Atención médica registrada y finalizada correctamente.');
                    } else {
                        alert('Error: ' + (r.error || 'No se pudo guardar la consulta.'));
                    }
                },
                error: function () {
                    alert('Error de conexión al finalizar la cita.');
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalText);
                }
            });
        });

        // =========================================================================
        // 8-10. OTROS SELECTORES
        // =========================================================================
        function actualizarAfiliaciones(form, idPaciente) {
            var $selectCob = form.find('.select-cobertura');
            if (!$selectCob.length || !idPaciente) return;

            $selectCob.empty().append('<option value="">Cargando coberturas...</option>').prop('disabled', true);

            $.post(BASE_URL + 'Ajax/citasA.php', {
                action:      'obtenerAfiliacionesPaciente',
                id_paciente: idPaciente
            }, function (r) {
                $selectCob.empty().append('<option value="">-- Particular --</option>');
                var lista = normalizar(r, 'afiliaciones'); 
                $.each(lista, function (i, af) {
                    var nombreOS = af.nombre || af.nombre_obra_social || af.obra_social || 'Obra Social';
                    var plan     = af.plan ? ' [Plan: ' + af.plan + ']' : '';
                    var nroAfil  = af.numero_afiliado || af.nro_afiliado || 'Sin Nro';
                    var textoVisible = nombreOS + plan + ' - Nro: ' + nroAfil;
                    $selectCob.append('<option value="' + af.id + '">' + textoVisible + '</option>');
                });
                $selectCob.prop('disabled', false);
            }, 'json').fail(function () {
                $selectCob.empty().append('<option value="">Error al cargar</option>').prop('disabled', false);
            });
        }

        function actualizarSelectoresPorConsultorio(form, idConsultorio, idDocPre, idTratPre) {
            var $selectDoctores    = form.find('.select-doctor');
            var $selectTratamientos = form.find('.select-tratamiento');

            $selectDoctores.empty().append('<option value="">Cargando...</option>').prop('disabled', true);
            $selectTratamientos.empty().append('<option value="">Cargando...</option>').prop('disabled', true);

            if (!idConsultorio) {
                $selectDoctores.empty().append('<option value="">Seleccione sede primero</option>').prop('disabled', true);
                $selectTratamientos.empty().append('<option value="">Seleccione sede primero</option>').prop('disabled', true);
                return;
            }

            var cacheKey = 'con_' + idConsultorio;
            
            if (_cacheDocConsultorio[cacheKey]) {
                _rellenarSelectDoctores($selectDoctores, _cacheDocConsultorio[cacheKey], idDocPre);
            } else {
                $.post(BASE_URL + 'Ajax/citasA.php', {
                    action:         'obtenerDoctoresPorConsultorio',
                    id_consultorio: idConsultorio
                }, function (r) {
                    var lista = (r && r.success && r.data) ? (r.data.doctores || []) : [];
                    _cacheDocConsultorio[cacheKey] = lista;
                    _rellenarSelectDoctores($selectDoctores, lista, idDocPre);
                }, 'json').fail(function () {
                    $selectDoctores.empty().append('<option value="">Error al cargar</option>').prop('disabled', false);
                });
            }

            $.post(BASE_URL + 'Ajax/citasA.php', {
                action:         'obtenerTratamientosPorConsultorio',
                id_consultorio: idConsultorio
            }, function (r) {
                $selectTratamientos.empty().append('<option value="">Seleccione tratamiento...</option>');
                var lista = (r && r.success && r.data) ? (r.data.tratamientos || []) : [];
                $.each(lista, function (i, t) {
                    $selectTratamientos.append('<option value="' + t.id + '">' + t.nombre + '</option>');
                });
                $selectTratamientos.prop('disabled', false);
                if (idTratPre) $selectTratamientos.val(idTratPre).trigger('change.select2');
            }, 'json').fail(function () {
                $selectTratamientos.empty().append('<option value="">Error al cargar</option>').prop('disabled', false);
            });
        }

        function _rellenarSelectDoctores($select, lista, idPre) {
            $select.empty().append('<option value="">Seleccione doctor...</option>');
            $.each(lista, function (i, d) {
                $select.append('<option value="' + d.id + '">' + d.nombre + ' ' + d.apellido + '</option>');
            });
            $select.prop('disabled', false);
            if (idPre) $select.val(idPre);
            $select.trigger('change.select2'); // Actualiza UI sin forzar bucles
        }

        function actualizarHorarios(form, horaSeleccionar) {
            var idDoctor       = form.find('.select-doctor').val() || form.find('.doctor-oculto').val();
            var fecha          = form.find('.input-fecha').val();
            var $selectHorario = form.find('.select-hora-inicio');

            if (!idDoctor || !fecha) {
                $selectHorario.empty().append('<option value="">Seleccione doctor y fecha primero</option>').prop('disabled', true);
                return;
            }

            $selectHorario.empty().append('<option value="">Cargando horarios...</option>').prop('disabled', true);

            $.post(BASE_URL + 'Ajax/citasA.php', {
                action:    'obtenerHorariosDisponibles',
                id_doctor: idDoctor,
                fecha:     fecha
            }, function (r) {
                $selectHorario.empty().append('<option value="">Seleccione hora de inicio...</option>');
                var horarios = (r && r.success && r.data) ? (r.data.horarios || []) : [];

                if (horarios.length > 0) {
                    $.each(horarios, function (i, h) {
                        $selectHorario.append('<option value="' + h + '">' + h + '</option>');
                    });
                    $selectHorario.prop('disabled', false);
                    if (horaSeleccionar) $selectHorario.val(horaSeleccionar);
                } else {
                    $selectHorario.append('<option value="" disabled>Sin horarios disponibles</option>');
                }
            }, 'json').fail(function () {
                $selectHorario.empty().append('<option value="">Error al cargar horarios</option>').prop('disabled', false);
            });
        }

        // =========================================================================
        // 11. FILTRO BARRA SUPERIOR E INICIALIZACIÓN DINÁMICA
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
            
            function poblarFiltroDoctor(lista) {
                $selectDoctor.empty().append('<option value="">-- Todos --</option>');
                $.each(lista, function (i, d) {
                    $selectDoctor.append('<option value="' + d.id + '">' + d.nombre + ' ' + d.apellido + '</option>');
                });
                $selectDoctor.prop('disabled', false).trigger('change.select2');
            }

            if (_cacheDocConsultorio[cacheKey]) {
                poblarFiltroDoctor(_cacheDocConsultorio[cacheKey]);
            } else {
                $.post(BASE_URL + 'Ajax/citasA.php', {
                    action:         'obtenerDoctoresPorConsultorio',
                    id_consultorio: idConsultorio
                }, function (r) {
                    var lista = (r && r.success && r.data) ? (r.data.doctores || []) : [];
                    _cacheDocConsultorio[cacheKey] = lista;
                    poblarFiltroDoctor(lista);
                }, 'json').fail(function () {
                    $selectDoctor.empty().append('<option value="">Error al cargar</option>').prop('disabled', false).trigger('change.select2');
                });
            }

            $.post(BASE_URL + 'Ajax/citasA.php', {
                action: 'obtenerHorarioConsultorio',
                id_consultorio: idConsultorio
            }, function(res) {
                var cfg = {};
                try {
                    cfg = (typeof res === 'object') ? (res.data || res) : (JSON.parse(res).data || JSON.parse(res));
                } catch(e) {}
                
                var apertura = cfg.apertura || '08:00:00';
                var cierre   = cfg.cierre   || '20:00:00';
                
                inicializarCalendario(apertura, cierre);
            }).fail(function() {
                inicializarCalendario('08:00:00', '20:00:00');
            });

        });

        // =========================================================================
        // 12. INICIALIZACIÓN DE EVENTOS FINALES
        // =========================================================================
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

        // Corrección de Limpieza para evitar Loops
        $('#limpiar-filtros').on('click', function () {
            $('#filtro-paciente').val('');
            $('#filtro-estado').val('');
            $('#filtro-fecha').val('');

            var $fConsultorio = $('#filtro-consultorio');
            if ($fConsultorio.length && $fConsultorio[0].tagName.toLowerCase() === 'select') {
                // Al limpiar, solo reseteamos el valor sin forzar el recargo inmediato de FullCalendar
                $fConsultorio.val('').trigger('change.select2'); 
            }
            
            var $fDoctor = $('#filtro-doctor');
            if ($fDoctor.length && $fDoctor[0].tagName.toLowerCase() === 'select') {
                if (typeof ROL_USUARIO !== 'undefined' && ROL_USUARIO === 'Secretario') {
                    $fDoctor.val('').trigger('change.select2'); 
                } else {
                    $fDoctor.empty().append('<option value="">-- Sede primero --</option>').prop('disabled', true).trigger('change.select2');
                }
            }
            
            _cacheDocConsultorio = {};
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

        // =========================================================================
        // 13. AUTO-CARGA SEGURA DE DOCTORES Y TRATAMIENTOS PARA SECRETARIOS
        // =========================================================================
        if (typeof ROL_USUARIO !== 'undefined' && ROL_USUARIO === 'Secretario') {
            var sedeAsignada = $('#filtro-consultorio').val() || (typeof ID_CONSULTORIO_SESION !== 'undefined' ? ID_CONSULTORIO_SESION : '');
            
            if (sedeAsignada) {
                var $selectDoctorFiltro = $('#filtro-doctor');
                var $selectDocNueva     = $('#modal-nueva-cita .select-doctor');
                var $selectDocEditar    = $('#modal-editar-cita .select-doctor');
                var $selectTratNueva    = $('#modal-nueva-cita .select-tratamiento');
                var $selectTratEditar   = $('#modal-editar-cita .select-tratamiento');

                // Ponemos los selectores en estado "Cargando"
                $selectDoctorFiltro.empty().append('<option value="">Cargando...</option>').prop('disabled', true);
                $selectDocNueva.empty().append('<option value="">Cargando...</option>').prop('disabled', true);
                $selectDocEditar.empty().append('<option value="">Cargando...</option>').prop('disabled', true);
                
                $selectTratNueva.empty().append('<option value="">Cargando...</option>').prop('disabled', true);
                $selectTratEditar.empty().append('<option value="">Cargando...</option>').prop('disabled', true);
                
                // Petición para cargar Doctores
                $.post(BASE_URL + 'Ajax/citasA.php', {
                    action: 'obtenerDoctoresPorConsultorio',
                    id_consultorio: sedeAsignada
                }, function (r) {
                    var lista = (r && r.success && r.data) ? (r.data.doctores || []) : [];
                    
                    $selectDoctorFiltro.empty().append('<option value="">-- Todos --</option>');
                    $selectDocNueva.empty().append('<option value="">Seleccione Doctor...</option>');
                    $selectDocEditar.empty().append('<option value="">Seleccione Doctor...</option>');
                    
                    $.each(lista, function (i, d) {
                        var opt = '<option value="' + d.id + '">' + d.nombre + ' ' + d.apellido + '</option>';
                        $selectDoctorFiltro.append(opt);
                        $selectDocNueva.append(opt);
                        $selectDocEditar.append(opt);
                    });
                    
                    // Activamos y actualizamos visualmente (sin trabar el DOM)
                    $selectDoctorFiltro.prop('disabled', false).trigger('change.select2');
                    $selectDocNueva.prop('disabled', false).trigger('change.select2');
                    $selectDocEditar.prop('disabled', false).trigger('change.select2');
                    
                }, 'json');

                // Petición para cargar Tratamientos
                $.post(BASE_URL + 'Ajax/citasA.php', {
                    action: 'obtenerTratamientosPorConsultorio',
                    id_consultorio: sedeAsignada
                }, function (r) {
                    var listaTrat = (r && r.success && r.data) ? (r.data.tratamientos || []) : [];
                    
                    $selectTratNueva.empty().append('<option value="">Seleccione Tratamiento...</option>');
                    $selectTratEditar.empty().append('<option value="">Seleccione Tratamiento...</option>');
                    
                    $.each(listaTrat, function (i, t) {
                        var opt = '<option value="' + t.id + '">' + t.nombre + '</option>';
                        $selectTratNueva.append(opt);
                        $selectTratEditar.append(opt);
                    });
                    
                    $selectTratNueva.prop('disabled', false).trigger('change.select2');
                    $selectTratEditar.prop('disabled', false).trigger('change.select2');
                }, 'json');
            }
        }

    };

    if (window.jQuery) {
        iniciarModuloCalendario(window.jQuery);
    } else {
        window.addEventListener('load', function() {
            if (window.jQuery) iniciarModuloCalendario(window.jQuery);
        });
    }
})();