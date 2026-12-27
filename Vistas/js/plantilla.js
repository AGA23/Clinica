$.ajaxPrefilter(function(options, original, xhr) {
    if (!options.crossDomain && options.type.toUpperCase() === 'POST') {
        xhr.setRequestHeader('X-CSRF-Token', $('meta[name="csrf-token"]').attr('content'));
    }
});

$(document).ready(function() {

    /* =======================================================================
       1. CONFIGURACION GLOBAL DE DATATABLES
       ======================================================================= */
    $.extend(true, $.fn.dataTable.defaults, {
        "language": {
            "sProcessing":     "Procesando...",
            "sLengthMenu":     "Mostrar _MENU_ registros",
            "sZeroRecords":    "No se encontraron resultados",
            "sEmptyTable":     "No hay registros",
            "sInfo":           "_START_ a _END_ de _TOTAL_ registros",
            "sInfoEmpty":      "Sin registros",
            "sInfoFiltered":   "(filtrado de un total de _MAX_ registros)",
            "sInfoPostFix":    "",
            "sSearch":         "Buscar:",
            "sUrl":            "",
            "sInfoThousands":  ".",
            "sLoadingRecords": "Cargando...",
            "oPaginate": {
                "sFirst":    "Primero",
                "sLast":     "Último",
                "sNext":     "Siguiente",
                "sPrevious": "Anterior"
            },
            "oAria": {
                "sSortAscending":  ": Activar para ordenar la columna de manera ascendente",
                "sSortDescending": ": Activar para ordenar la columna de manera descendente"
            }
        },
        "responsive": true,
        "autoWidth": false
    });

    // Un desplegable dentro de un diálogo debe compartir su ámbito de foco.
    $('.select2').each(function () {
        const modal = $(this).closest('.modal');
        $(this).select2({ dropdownParent: modal.length ? modal : $(document.body), width: '100%' });
    });
});

// Asignación de tratamientos a profesionales y sedes.
$(function() {
    let solicitudTratamientos = 0;
    let guardandoTratamientos = false;
    let asignacionOriginal = [];
    const sede = document.querySelector('#modal-asignar-tratamientos-consultorio');
    const modalTratamientos = sede || document.querySelector('#modal-asignar-tratamientos');
    if (!modalTratamientos) return;
    const tipo = sede ? 'consultorio' : 'doctor';
    const endpoint = BASE_URL + (sede ? 'Ajax/consultoriosA.php' : 'Ajax/doctoresA.php');
    const guardar = '#btn-guardar-asignacion-' + tipo;
    const campo = '#id-' + tipo + '-tratamientos';
    $(modalTratamientos).on('hide.bs.modal', function (e) {
        if (guardandoTratamientos) e.preventDefault();
        else solicitudTratamientos++;
    });
    $(document).on('click', '.btn-asignar-tratamientos', function() {
        if (guardandoTratamientos) return;
        const id = $(this).data('id');
        const solicitud = ++solicitudTratamientos;
        asignacionOriginal = [];
        const btn = $(guardar);
        const contenedor = $('#contenedor-checkboxes-tratamientos');
        $(campo).val(id);
        $('#nombre-' + tipo + '-tratamientos').text($(this).data('nombre'));
        contenedor.text('Cargando...');
        btn.prop('disabled', true).text('Guardar');
        bootstrap.Modal.getOrCreateInstance(modalTratamientos).show();
        const error = mensaje => {
            if (solicitud !== solicitudTratamientos) return;
            contenedor.empty().append($('<p>', {class:'alert alert-danger'}).text(mensaje));
        };
        $.post(endpoint + '?action=obtenerTratamientosParaAsignar', {['id_' + tipo]:id}, function(res) {
            if (solicitud !== solicitudTratamientos) return;
            if (!res.success || !Array.isArray(res.todos) || !Array.isArray(res.asignados)) {
                error(res.error || 'No se pudieron cargar los tratamientos.'); return;
            }
            contenedor.empty();
            const asignados = new Set(res.asignados.map(String));
            asignacionOriginal = [...asignados];
            if (!res.todos.length) { contenedor.text('No hay tratamientos activos.'); return; }
            res.todos.forEach(t => {
                const input = $('<input>', {type:'checkbox', value:String(t.id)}).prop('checked', asignados.has(String(t.id)));
                const label = $('<label>', {class:'d-block mb-2'}).append(input, document.createTextNode(' '+t.nombre));
                contenedor.append(label);
            });
            btn.prop('disabled', false);
        }, 'json').fail(() => error('Error de conexión. Cerrá y volvé a abrir la asignación.'));
    });

    $(document).on('click', guardar, function() {
        if (guardandoTratamientos || this.disabled) return;
        const btn = $(this);
        const ids = $('#contenedor-checkboxes-tratamientos input:checked').map(function(){return this.value;}).get();
        guardandoTratamientos = true;
        btn.prop('disabled', true).text('Guardando...');
        $.post(endpoint + '?action=guardarTratamientosAsignados', {
            ['id_' + tipo]: $(campo).val(),
            ids_tratamientos: JSON.stringify(ids),
            asignacion_original: JSON.stringify(asignacionOriginal)
        }, function(res) {
            if (res.success) {
                guardandoTratamientos = false;
                bootstrap.Modal.getOrCreateInstance(modalTratamientos).hide();
                Swal.fire('Éxito', 'Tratamientos actualizados.', 'success');
            } else Swal.fire('Error', res.error || 'No se guardaron los tratamientos.', 'error');
        }, 'json').fail(() => {
            Swal.fire('Error', 'No se pudo confirmar el guardado. Cerrá y volvé a abrir para verificar.', 'error');
        }).always(() => {
            guardandoTratamientos = false;
            btn.prop('disabled', true).text('Guardar');
        });
    });
});
