$(document).ready(function() {
    
    // =========================================================================
    // 1. CONFIGURACIÓN E INICIALIZACIÓN
    // =========================================================================
    
    $('.dt-responsive').DataTable({
        "destroy": true,
        "language": { "url": BASE_URL_GLOBAL + "Vistas/plugins/datatables/Spanish.json" }
    });

    function safeParse(r) {
        if (typeof r === 'string') {
            try { return JSON.parse(r); } catch (e) { return {}; }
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
    // 2. LÓGICA: NUEVA CITA (AJAX)
    // =========================================================================
    
    function cargarCoberturas(idPaciente, modal, prePago, preCob) {
        var select = modal.find('.select-tipo-pago');
        var hidden = modal.find('.input-cobertura-aplicada');
        select.html('<option>Cargando...</option>').prop('disabled', true);
        hidden.val('');
        
        $.post(BASE_URL_GLOBAL + 'Ajax/citasA.php', { action: 'obtenerAfiliacionesPaciente', id_paciente: idPaciente }).done(function(r) {
            r = safeParse(r);
            select.empty().append('<option value="">-- Seleccione Cobertura --</option><option value="1" data-cobertura="">PARTICULAR (Pago Directo)</option>');
            if(r.success && r.afiliaciones) {
                r.afiliaciones.forEach(function(a) {
                    select.append('<option value="' + a.id_obra_social + '" data-cobertura="' + a.id + '">' + a.nombre_os + " [Plan: " + (a.plan || 'S/D') + "]</option>");
                });
            }
            select.prop('disabled', false);
            if(prePago) {
                select.val(prePago).trigger('change');
                hidden.val(preCob || '');
            }
        });
    }

    function cargarHorarios(idDoctor, fecha, selectObj, horaPre) {
        selectObj.html('<option>Cargando...</option>').prop('disabled', true);
        $.post(BASE_URL_GLOBAL + 'Ajax/citasA.php', { action: 'obtenerHorariosDisponibles', id_doctor: idDoctor, fecha: fecha }).done(function(r) {
            r = safeParse(r);
            selectObj.empty().append('<option value="">Seleccione Hora...</option>');
            if (r.success && r.horarios) {
                r.horarios.forEach(function(h) { selectObj.append('<option value="' + h + '">' + h + '</option>'); });
                if(horaPre && selectObj.find("option[value='"+horaPre+"']").length === 0) {
                    selectObj.append('<option value="'+horaPre+'">'+horaPre+' (Actual)</option>');
                }
                selectObj.prop('disabled', false);
                if(horaPre) selectObj.val(horaPre);
            } else {
                selectObj.append('<option>Sin cupos disponibles</option>');
            }
        });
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

    $('#hora_inicio_crear').on('change', function() {
        calcularFin($(this).val(), $('#hora_fin_crear'));
    });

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
    // 3. LÓGICA DE RECETAS Y FINALIZAR CITA
    // =========================================================================
    var recetaActual = [];
    
    function renderizarReceta() {
        var tbody = $('#tbody-receta-actual').empty();
        if (recetaActual.length === 0) { 
            tbody.append('<tr><td colspan="5" class="text-center text-muted">La receta está vacía.</td></tr>'); 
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

    $('.btnFinalizarCita').on('click', function(){ 
        var idCita = $(this).data('id-cita');
        $('#id_cita_finalizar').val(idCita); 
        
        // Auto-cargar coberturas del paciente al abrir Finalizar
        $.post(BASE_URL_GLOBAL + 'Ajax/citasA.php', { action: 'obtenerDetallesCita', id_cita: idCita }).done(function(r) {
            r = safeParse(r);
            if(r.success) {
                cargarCoberturas(r.datos.id_paciente, $('#modalFinalizarCita'), r.datos.id_tipo_pago, r.datos.id_cobertura_aplicada);
            }
        });
    });

    // Añadir desde Inventario
    $('#btn-anadir-de-inventario').on('click', function() {
        var sel = $('#select-medicamento-inventario');
        if(!sel.val()) {
            Swal.fire('Atención', 'Debe seleccionar un fármaco del listado.', 'warning');
            return;
        }
        recetaActual.push({
            id_presentacion: sel.val(), 
            nombre_completo: sel.find(':selected').data('nombre'), 
            dosis:'', frecuencia:'', instrucciones:''
        });
        renderizarReceta(); 
        sel.val('').trigger('change');
    });

    // Añadir Manualmente
    $('#btn-anadir-manual').on('click', function() {
        var farmaco = $('#manual-farmaco').val();
        var pres = $('#manual-presentacion').val();
        var dosis = $('#manual-dosis').val();
        var frec = $('#manual-frecuencia').val();
        
        if (!farmaco || !pres) { 
            Swal.fire('Atención', 'El fármaco y la presentación son obligatorios.', 'error');
            return; 
        }
        
        recetaActual.push({
            id_presentacion: 'manual', 
            nombre_completo: farmaco + ' - ' + pres, 
            dosis: dosis, 
            frecuencia: frec, 
            instrucciones: ''
        });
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
    // 4. GESTIÓN DE DOCUMENTOS PDF Y REPOSO
    // =========================================================================
    
    $('#generar_certificado_check').on('change', function() { 
        if($(this).is(':checked')) { $('#contenedor_certificado').slideDown(); } 
        else { $('#contenedor_certificado').slideUp(); }
    });

    $('#generar_receta_check').on('change', function() { 
        if($(this).is(':checked')) { $('#contenedor_receta_pdf').slideDown(); } 
        else { $('#contenedor_receta_pdf').slideUp(); }
    });

    function cargarPlantilla(selectId, textareaId) {
        $(selectId).on('change', function(){
            var id = $(this).val();
            if(id) {
                $.post(BASE_URL_GLOBAL + 'Ajax/plantillasA.php', {action:'obtenerContenido', id_plantilla:id}, function(r){ 
                    r = safeParse(r); 
                    $(textareaId).val(r.contenido || ''); 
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
        if ($('#modalFinalizarCita').is(':visible')) {
            $('body').addClass('modal-open'); 
        }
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
    // 5. CANCELAR CITA
    // =========================================================================
    $('.btnCancelarCita').on('click', function(){ 
        $('#modalCancelarCitaId').val($(this).data('id-cita')); 
    });

});