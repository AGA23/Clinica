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
