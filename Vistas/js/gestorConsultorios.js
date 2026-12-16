/* Archivo: Vistas/js/gestorConsultorios.js */
/* Encargado de las peticiones asincronas y manipulacion del DOM para Sedes */

$(document).ready(function() {
    
    /* Inicializacion de DataTables */
    if ($('#tabla-consultorios').length > 0) {
        $('#tabla-consultorios').DataTable({ 
            "language": {  }
        });
    }

    /* Evento: Editar Sede */
    $('#tabla-consultorios tbody').on('click', '.btn-editar', function() {
        var id = $(this).data('id');
        
        /* ARQUITECTURA: Uso de $.ajax para forzar el tipo de dato JSON (dataType estricto) */
        $.ajax({
            url: BASE_URL + 'Ajax/consultoriosA.php?action=obtenerParaEditar',
            method: 'POST',
            data: { id_consultorio: id },
            dataType: 'json'
        })
        .done(function(r) {
            if (r.success) {
                $('#id_consultorio_editar').val(id);
                $('#nombre_consultorio_editar').val(r.datos.nombre);
                $('#direccion_consultorio_editar').val(r.datos.direccion);
                $('#telefono_consultorio_editar').val(r.datos.telefono);
                $('#email_consultorio_editar').val(r.datos.email);

                var tablaHorarios = $('#tabla-horarios-editar');
                tablaHorarios.find('input[type="time"]').val('').prop('disabled', true);
                tablaHorarios.find('input[type="checkbox"]').prop('checked', false);

                if(r.horarios){
                    r.horarios.forEach(function(h) {
                        if(!h.dia_semana) return;
                        var cb = tablaHorarios.find('input[name="horario['+ h.dia_semana +'][activo]"]');
                        cb.prop('checked', true);
                        var fila = cb.closest('tr');
                        fila.find('input[name*="[apertura]"]').val(h.hora_apertura || '').prop('disabled', false);
                        fila.find('input[name*="[cierre]"]').val(h.hora_cierre || '').prop('disabled', false);
                    });
                }
            } else { 
                Swal.fire('Error', r.error || 'No se pudieron cargar los datos de la sede.', 'error'); 
            }
        }).fail(function() { 
            Swal.fire('Error', 'Fallo de comunicacion. El servidor no devolvio JSON valido.', 'error'); 
        });
    });

    /* Control de habilitacion de inputs de tiempo */
    $('#tabla-horarios-editar').on('change', 'input[type="checkbox"]', function() {
        var inputsTiempo = $(this).closest('tr').find('input[type="time"]');
        if(this.checked) {
            inputsTiempo.prop('disabled', false);
            if(inputsTiempo.eq(0).val() === '') inputsTiempo.eq(0).val('08:00');
            if(inputsTiempo.eq(1).val() === '') inputsTiempo.eq(1).val('18:00');
        } else {
            inputsTiempo.prop('disabled', true).val('');
        }
    });

    /* Evento: Eliminar Sede */
    $('#tabla-consultorios tbody').on('click', '.btn-eliminar', function() {
        var id = $(this).data('id');
        var nombre = $(this).data('nombre');
        
        Swal.fire({ 
            title: 'Confirmacion de borrado', 
            text: "La sede '" + nombre + "' sera eliminada permanentemente.", 
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Confirmar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if(result.isConfirmed){
                $.ajax({
                    url: BASE_URL + 'Ajax/consultoriosA.php?action=eliminar',
                    method: 'POST',
                    data: { id_consultorio: id },
                    dataType: 'json'
                })
                .done(function (r) { 
                    if(r.success) { location.reload(); } 
                    else { Swal.fire('Error', r.error || 'Fallo al eliminar.', 'error'); } 
                }).fail(function () { 
                    Swal.fire('Error', 'Fallo de conexion con el servidor.', 'error'); 
                });
            }
        });
    });

    /* Evento: Cambiar Estado Manual */
   $('#tabla-consultorios tbody').on('click', '.btn-cambiar-estado', function() {
    var $btn = $(this);
    
    $('#estado-id-consultorio').val($btn.data('id'));
    $('#nombre-consultorio-modal').text($btn.data('nombre'));
    $('#form-cambiar-estado')[0].reset();
    
    // Precargar el estado actual si existe (data-estado y data-motivo vienen de la vista)
    var estadoActual = $btn.data('estado-actual') || '';
    var motivoActual = $btn.data('motivo-actual') || '';
    
    if (estadoActual) {
        $('#form-cambiar-estado select[name="estado"]').val(estadoActual);
    }
    if (motivoActual) {
        $('#form-cambiar-estado textarea[name="motivo"]').val(motivoActual);
    }
    
    bootstrap.Modal.getOrCreateInstance(document.querySelector('#modal-estado-consultorio')).show();
});

    $('#form-cambiar-estado').submit(function (e) {
        e.preventDefault();
        $.ajax({
            url: BASE_URL + 'Ajax/consultoriosA.php?action=cambiarEstado',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json'
        })
        .done(function(r){ 
            if(r.success) { location.reload(); } 
            else { Swal.fire('Error', r.error || 'No se pudo actualizar el estado.', 'error'); } 
        }).fail(function(){ 
            Swal.fire('Error', 'Fallo de conexion con el servidor.', 'error'); 
        });
    });

    /* =========================================================================
       Evento: Asignar Tratamientos (CON PARCHE DE SEGURIDAD)
       ========================================================================= */
    $('#tabla-consultorios tbody').on('click', '.btn-asignar-tratamientos', function() {
        var idConsultorio = $(this).data('id');
        var nombreConsultorio = $(this).data('nombre');

        $('#id-consultorio-tratamientos').val(idConsultorio);
        $('#nombre-consultorio-tratamientos').text(nombreConsultorio);
        bootstrap.Modal.getOrCreateInstance(document.querySelector('#modal-asignar-tratamientos-consultorio')).show();

        var container = $('#contenedor-checkboxes-tratamientos');
        var btnGuardar = $('#btn-guardar-asignacion-consultorio');
        
        // FIX: Deshabilitar preventivamente el botón de guardar
        btnGuardar.prop('disabled', true);
        container.html('<p class="text-center text-muted" style="margin-top: 20px;"><i class="fa fa-spinner fa-spin fa-2x"></i><br>Cargando lista...</p>');

        $.ajax({
            url: BASE_URL + 'Ajax/consultoriosA.php?action=obtenerTratamientosParaAsignar',
            method: 'POST',
            data: { id_consultorio: idConsultorio },
            dataType: 'json'
        })
        .done(function(r){
            container.empty();
            
            // FIX: Manejo de la nueva excepción (fallo de BD)
            if (!r.success) {
                container.html(`
                    <div class="alert alert-danger text-center">
                        <i class="fa fa-exclamation-triangle"></i> ${r.error || 'Error al cargar los tratamientos.'}
                        <br><small>Por seguridad, la acción de guardar está deshabilitada para evitar pérdida de datos.</small>
                    </div>
                `);
                return; // El botón sigue deshabilitado
            }

            // FIX: Si llegamos aquí, la carga fue exitosa, habilitamos el botón
            btnGuardar.prop('disabled', false);

            if(r.todos && r.todos.length > 0){
                var html = '<div class="row">';
                r.todos.forEach(function(t, index){
                    var isChecked = r.asignados.map(String).includes(t.id.toString());
                    html += `
                    <div class="col-md-6">
                        <div class="checkbox" style="border-bottom: 1px solid #f4f4f4; padding-bottom: 5px;">
                            <label style="font-size: 1.1em;">
                                <input type="checkbox" value="${t.id}" ${isChecked ? 'checked' : ''} style="transform: scale(1.2); margin-right: 8px;"> 
                                ${t.nombre}
                            </label>
                        </div>
                    </div>`;
                });
                html += '</div>';
                container.append(html);
            } else { 
                container.append('<p class="text-muted text-center" style="margin-top: 20px;">Sin configuracion previa.</p>'); 
            }
        }).fail(function(){ 
            // FIX: Manejo de error de red
            container.html(`
                <div class="alert alert-danger text-center">
                    <i class="fa fa-exclamation-triangle"></i> Error de conexión al cargar los tratamientos.
                </div>
            `);
            // El botón sigue deshabilitado
        });
    });

    /* Evento: Guardar Asignacion de Tratamientos */
    $('#btn-guardar-asignacion-consultorio').click(function() {
        var btn = $(this);
        var idConsultorio = $('#id-consultorio-tratamientos').val();
        var ids = [];
        
        $('#contenedor-checkboxes-tratamientos input:checked').each(function(){ 
            ids.push($(this).val()); 
        });

        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Procesando...');

        $.ajax({
            url: BASE_URL + 'Ajax/consultoriosA.php?action=guardarTratamientosAsignados',
            method: 'POST',
            data: { id_consultorio: idConsultorio, ids_tratamientos: JSON.stringify(ids) },
            dataType: 'json'
        })
        .done(function(r){
            if(r.success){
                bootstrap.Modal.getOrCreateInstance(document.querySelector('#modal-asignar-tratamientos-consultorio')).hide();
                Swal.fire({
                    icon: 'success', title: 'Registro exitoso', showConfirmButton: false, timer: 1500
                });
            } else { 
                Swal.fire('Error', r.error || 'Fallo la actualizacion.', 'error'); 
            }
        }).fail(function(){ 
            Swal.fire('Error', 'Fallo de conexion con el servidor.', 'error'); 
        }).always(function() {
            // Restaurar el botón (aunque el modal se cierre, es buena práctica)
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Guardar Asignacion');
        });
    });
});