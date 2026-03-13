/* Archivo: Vistas/js/historiaClinica.js */
/* Encargado de las peticiones AJAX para la historia clinica de pacientes */

$(document).ready(function() {
    // Inicializar Select2 en modo tags solo si el elemento existe en el DOM
    if ($('.select2-tags').length > 0) {
        $('.select2-tags').select2({
            tags: true,
            tokenSeparators: [',']
        });
    }
});

$(document).ready(function(){
    
    /* Delegacion de eventos: Solo se activa si el boton existe en el DOM */
    $('.content').on('click', '.btn-validar-condicion', function() {
        var btn = $(this);
        var condicionId = btn.data('condicion-id');
        var pacienteId = btn.data('paciente-id');
        
        Swal.fire({
            title: '¿Confirmar Verificación?',
            text: "Esta acción marcará esta condición como clínicamente verificada.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, verificar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                
                $.ajax({
                    url: BASE_URL + 'index.php?url=Ajax/pacientes',
                    method: 'POST',
                    data: {
                        action: 'validarCondicionDoctor',
                        id_paciente: pacienteId,
                        id_condicion: condicionId
                    },
                    dataType: 'json'
                })
                .done(function(r){
                    if(r.success) {
                        Swal.fire('¡Verificado!', 'La condición ha sido marcada como verificada.', 'success');
                        
                        /* Actualizacion visual del DOM buscando hacia arriba el contenedor correcto */
                        var container = btn.closest('.pull-right');
                        container.html('<span class="label label-success"><i class="fa fa-check-circle"></i> Verificado</span>');
                    } else {
                        Swal.fire('Error', r.error || 'No se pudo completar la acción.', 'error');
                    }
                })
                .fail(function() {
                    Swal.fire('Error', 'Error de comunicación con el servidor. Verifica la respuesta AJAX.', 'error');
                });
            }
        });
    });
});