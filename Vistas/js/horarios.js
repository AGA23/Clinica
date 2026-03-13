/* Archivo: Vistas/js/horarios.js */
/* Gestion de horarios dinamicos de doctores y validacion de fechas de citas */

$(document).ready(function() {

    // ==========================================
    // SECCION 1: VALIDACION DE FECHAS (CITAS)
    // ==========================================
    var $fechaInput = $('#fechaCita');
    
    if ($fechaInput.length > 0) {
        var hoy = new Date();
        var hoyStr = hoy.toISOString().split('T')[0];
        $fechaInput.attr('min', hoyStr);
        
        // Limite: 6 meses a futuro
        var seisMesesDespues = new Date(hoy);
        seisMesesDespues.setMonth(seisMesesDespues.getMonth() + 6);
        var maxFechaStr = seisMesesDespues.toISOString().split('T')[0];
        $fechaInput.attr('max', maxFechaStr);
        
        $fechaInput.on('change', function() {
            var fechaSeleccionada = new Date(this.value);
            // Se normalizan las fechas a medianoche para evitar errores por horas
            fechaSeleccionada.setHours(0,0,0,0);
            var hoyNormalizado = new Date(hoy);
            hoyNormalizado.setHours(0,0,0,0);

            if (fechaSeleccionada < hoyNormalizado) {
                Swal.fire('Atención', 'No puede seleccionar una fecha anterior a hoy.', 'warning');
                this.value = '';
            } else if (fechaSeleccionada > seisMesesDespues) {
                Swal.fire('Atención', 'El límite máximo para agendar es de 6 meses.', 'warning');
                this.value = '';
            }
        });
    }

    // ==========================================
    // SECCION 2: GESTION DINAMICA DE HORARIOS
    // ==========================================

    /* EVENTO: Agregar nueva fila de horario vacia */
    $(document).on('click', '#btnAgregarHorario', function() {
        var nuevaFila = `
        <div class="row fila-horario mb-2" data-id="new">
            <div class="col-md-3">
                <select class="form-control dia-semana" required>
                    <option value="">Seleccione día</option>
                    <option value="1">Lunes</option>
                    <option value="2">Martes</option>
                    <option value="3">Miércoles</option>
                    <option value="4">Jueves</option>
                    <option value="5">Viernes</option>
                    <option value="6">Sábado</option>
                    <option value="7">Domingo</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="time" class="form-control hora-inicio" required>
            </div>
            <div class="col-md-3">
                <input type="time" class="form-control hora-fin" required>
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-danger btn-eliminar-horario">
                    <i class="fa fa-trash"></i> Eliminar
                </button>
            </div>
        </div>`;
        $('#contenedorHorarios').append(nuevaFila);
    });

    /* EVENTO: Eliminar fila (El type="button" previene submit accidental) */
    $(document).on('click', '.btn-eliminar-horario', function() {
        $(this).closest('.fila-horario').remove();
    });

    /* EVENTO: Cargar horarios existentes al abrir el modal */
    $(document).on('click', '.btn-horarios', function() {
        var idDoctor = $(this).data('id');
        var nombreDoctor = $(this).data('nombre');
        
        $('#nombreDoctorHorario').text(nombreDoctor);
        $('#modalHorariosDoctor').data('id-doctor', idDoctor);
        
        // Mostrar spinner de carga
        $('#contenedorHorarios').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i> Cargando...</div>');
        
        /* ARQUITECTURA: Uso de BASE_URL y archivo AJAX dedicado */
        $.ajax({
            url: BASE_URL + 'Ajax/doctoresA.php', // Asumiendo que crearás este archivo
            type: 'POST',
            dataType: 'json',
            data: {
                accion: 'obtenerHorarios',
                id_doctor: idDoctor
            }
        }).done(function(r) {
            // Evaluamos si el backend (PHP) devolvió el formato esperado
            if (r && r.length > 0) {
                var html = '';
                r.forEach(function(horario) {
                    html += `
                    <div class="row fila-horario mb-2" data-id="${horario.id}">
                        <div class="col-md-3">
                            <select class="form-control dia-semana" required>
                                <option value="1" ${horario.dia_semana == 1 ? 'selected' : ''}>Lunes</option>
                                <option value="2" ${horario.dia_semana == 2 ? 'selected' : ''}>Martes</option>
                                <option value="3" ${horario.dia_semana == 3 ? 'selected' : ''}>Miércoles</option>
                                <option value="4" ${horario.dia_semana == 4 ? 'selected' : ''}>Jueves</option>
                                <option value="5" ${horario.dia_semana == 5 ? 'selected' : ''}>Viernes</option>
                                <option value="6" ${horario.dia_semana == 6 ? 'selected' : ''}>Sábado</option>
                                <option value="7" ${horario.dia_semana == 7 ? 'selected' : ''}>Domingo</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="time" class="form-control hora-inicio" value="${horario.hora_inicio}" required>
                        </div>
                        <div class="col-md-3">
                            <input type="time" class="form-control hora-fin" value="${horario.hora_fin}" required>
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-danger btn-eliminar-horario">
                                <i class="fa fa-trash"></i> Eliminar
                            </button>
                        </div>
                    </div>`;
                });
                $('#contenedorHorarios').html(html);
            } else {
                $('#contenedorHorarios').html('<div class="alert alert-info">No hay horarios asignados</div>');
            }
        }).fail(function() {
            $('#contenedorHorarios').html('<div class="alert alert-danger">Error al cargar datos del servidor.</div>');
        });
    });

    /* EVENTO: Guardar configuracion de horarios (POST) */
    $('#btnGuardarHorarios').click(function() {
        var idDoctor = $('#modalHorariosDoctor').data('id-doctor');
        
        // Corrección del valor mágico: Capturamos el consultorio del input oculto del modal
        var idConsultorio = $('#id_consultorio_modal').val() || null; 
        
        var horarios = [];
        var valid = true;
        
        $('.fila-horario').each(function() {
            var $fila = $(this);
            var dia = $fila.find('.dia-semana').val();
            var inicio = $fila.find('.hora-inicio').val();
            var fin = $fila.find('.hora-fin').val();
            
            if (!dia || !inicio || !fin) {
                valid = false;
                return false; 
            }
            
            horarios.push({
                id: $fila.data('id') !== 'new' ? $fila.data('id') : null,
                dia_semana: dia,
                hora_inicio: inicio,
                hora_fin: fin,
                id_consultorio: idConsultorio // Ya no esta hardcodeado a 1
            });
        });
        
        if (!valid) {
            Swal.fire('Error', 'Por favor complete todos los campos de horario (día, inicio y fin).', 'error');
            return;
        }
        
        if (horarios.length === 0) {
            if (!confirm('¿Desea eliminar todos los horarios de este doctor?')) {
                return;
            }
        }
        
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

        /* ARQUITECTURA: Envio seguro a traves de AJAX dedicado */
        $.ajax({
            url: BASE_URL + 'Ajax/doctoresA.php', // Ruta segura
            type: 'POST',
            dataType: 'json',
            data: {
                accion: 'guardarHorarios',
                id_doctor: idDoctor,
                horarios: JSON.stringify(horarios)
            }
        }).done(function(r) {
            if (r.success) {
                $('#modalHorariosDoctor').modal('hide');
                Swal.fire({
                    icon: 'success', title: 'Guardado', text: 'Los horarios se actualizaron correctamente.', showConfirmButton: false, timer: 1500
                }).then(() => {
                    location.reload(); 
                });
            } else {
                Swal.fire('Error', r.error || 'Error interno al guardar.', 'error');
            }
        }).fail(function() {
            Swal.fire('Error', 'Fallo de conexión con el servidor.', 'error');
        }).always(function() {
            btn.prop('disabled', false).text('Guardar Horarios');
        });
    });
});