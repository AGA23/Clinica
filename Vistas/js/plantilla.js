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
            "sEmptyTable":     "Ningun dato disponible en esta tabla",
            "sInfo":           "Mostrando registros del _START_ al _END_ de un total de _TOTAL_",
            "sInfoEmpty":      "Mostrando registros del 0 al 0 de un total de 0",
            "sInfoFiltered":   "(filtrado de un total de _MAX_ registros)",
            "sInfoPostFix":    "",
            "sSearch":         "Buscar:",
            "sUrl":            "",
            "sInfoThousands":  ",",
            "sLoadingRecords": "Cargando...",
            "oPaginate": {
                "sFirst":    "Primero",
                "sLast":     "Ultimo",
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

    /* =======================================================================
       2. INICIALIZACION GLOBAL DE SELECT2
       ======================================================================= */
    if ($('.select2').length > 0) {
        $('.select2').select2();
    }

    /* =======================================================================
       3. UX MEJORADA: AUTO-CERRAR ALERTAS
       ======================================================================= */
    window.setTimeout(function() {
        $(".alert-dismissible").fadeTo(500, 0).slideUp(500, function(){
            $(this).remove(); 
        });
    }, 4000);

    /* =======================================================================
       4. CORRECCION DE MENU LATERAL ADMINLTE
       ======================================================================= */
    var urlActual = window.location.href;
    $('ul.sidebar-menu a').filter(function() {
        return this.href == urlActual;
    }).parent().addClass('active').closest('.treeview').addClass('active menu-open');

});