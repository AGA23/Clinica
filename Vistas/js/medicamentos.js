
/* Gestor del catalogo de medicamentos y sus presentaciones (Solo Administrador) */

$(document).ready(function() {
    
    // 1. Inicializar DataTable
    if ($('#tabla-farmacos').length > 0) {
        $('#tabla-farmacos').DataTable();
    }

    // 2. Evento: Cargar presentaciones al abrir el modal
    document.getElementById('modal-gestionar-presentaciones').addEventListener('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var idFarmaco = button.data('id-farmaco');
        var nombreFarmaco = button.data('nombre-farmaco');
        
        var modal = $(this);
        modal.find('#id-farmaco-actual').val(idFarmaco);
        modal.find('#nombre-farmaco-modal').text(nombreFarmaco);
        
        cargarPresentaciones(idFarmaco);
    });

    // 3. Funcion core: Renderizar tabla de presentaciones
    function cargarPresentaciones(idFarmaco) {
        var container = $('#contenedor-tabla-presentaciones');
        container.html('<p class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando presentaciones...</p>');
        
        /* ARQUITECTURA: Peticion AJAX estricta */
        $.ajax({
            url: BASE_URL + 'Ajax/medicamentosA.php',
            type: 'POST',
            dataType: 'json',
            data: { 
                action: 'obtener_presentaciones', 
                id_farmaco: idFarmaco 
            }
        }).done(function(r) {
            container.empty();
            
            if (r.success && r.presentaciones.length > 0) {
                var tabla = '<table class="table table-striped"><thead><tr><th>Presentación</th><th>Observaciones</th><th>Crónico</th><th>Acciones</th></tr></thead><tbody>';
                
                r.presentaciones.forEach(function(p) {
                    var cronicoLabel = p.es_cronico == 1 ? '<span class="label label-danger">Sí</span>' : '<span class="label label-default">No</span>';
                    
                    tabla += `
                    <tr>
                        <td>${$('<span>').text(p.presentacion).html()}</td>
                        <td>${$('<span>').text(p.observaciones || '').html()}</td>
                        <td>${cronicoLabel}</td>
                        <td>
                            <button type="button" class="btn btn-danger btn-xs btn-eliminar-presentacion" data-id-presentacion="${p.id}">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>`;
                });
                
                tabla += '</tbody></table>';
                container.html(tabla);
            } else { 
                container.html('<div class="alert alert-info">Este fármaco no tiene presentaciones registradas.</div>'); 
            }
        }).fail(function() {
            container.html('<div class="alert alert-danger">Error de comunicación con el servidor.</div>');
        });
    }

    // 4. Evento: Añadir nueva presentacion (Submit)
    $('#form-nueva-presentacion').on('submit', function(e) {
        e.preventDefault();
        
        var btn = $(this).find('button[type="submit"]');
        var idFarmaco = $('#id-farmaco-actual').val();
        var presentacion = $('#nueva-presentacion-nombre').val();
        var observaciones = $('#nueva-presentacion-obs').val();
        var esCronico = $('#nueva-presentacion-cronico').is(':checked') ? 1 : 0;

        // Bloquear boton para evitar doble envio
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

        $.ajax({
            url: BASE_URL + 'Ajax/medicamentosA.php',
            type: 'POST',
            dataType: 'json',
            data: { 
                action: 'crear_presentacion', 
                id_farmaco: idFarmaco, 
                presentacion: presentacion, 
                observaciones: observaciones, 
                es_cronico: esCronico 
            }
        }).done(function(r) {
            if (r.success) {
                $('#form-nueva-presentacion')[0].reset();
                cargarPresentaciones(idFarmaco);
                Swal.fire({icon: 'success', title: 'Añadido', text: 'Presentación guardada correctamente.', timer: 1500, showConfirmButton: false});
            } else {
                Swal.fire('Error', r.error || 'No se pudo guardar la presentación.', 'error');
            }
        }).fail(function() {
            Swal.fire('Error', 'Fallo de conexión con el servidor AJAX.', 'error');
        }).always(function() {
            // Restaurar boton
            btn.prop('disabled', false).text('Añadir Presentación');
        });
    });
    
    // 5. Evento: Eliminar presentacion (Delegacion de eventos)
    $('#contenedor-tabla-presentaciones').on('click', '.btn-eliminar-presentacion', function() {
        var idPresentacion = $(this).data('id-presentacion');
        var idFarmaco = $('#id-farmaco-actual').val();

        Swal.fire({
            title: '¿Eliminar presentación?',
            text: "Esta acción borrará la presentación permanentemente.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: BASE_URL + 'Ajax/medicamentosA.php',
                    type: 'POST',
                    dataType: 'json',
                    data: { 
                        action: 'eliminar_presentacion', 
                        id_presentacion: idPresentacion 
                    }
                }).done(function(r) { 
                    if (r.success) { 
                        cargarPresentaciones(idFarmaco); 
                        Swal.fire({icon: 'success', title: 'Eliminado', timer: 1500, showConfirmButton: false});
                    } else {
                        Swal.fire('Error', r.error || 'No se pudo eliminar.', 'error');
                    }
                }).fail(function() {
                    Swal.fire('Error', 'Fallo de conexión.', 'error');
                });
            }
        });
    });
});