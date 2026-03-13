/* Archivo: Vistas/js/obras-sociales.js */

$(document).ready(function() {
    
    // 1. Inicializar DataTable
    if ($('#tabla-obras-sociales').length > 0) {
        $('#tabla-obras-sociales').DataTable({
            "language": {
                "url": BASE_URL + "Vistas/plugins/datatables/Spanish.json"
            }
        });
    }

    // 2. Cargar Planes en el Modal
    $(".btnGestionarPlanes").click(function() {
        var idOS = $(this).attr("data-id");
        var nombre = $(this).attr("data-nombre");
        var planes = JSON.parse($(this).attr("data-planes"));

        $("#titulo_os_planes").text(nombre);
        $("#id_os_plan").val(idOS);
        
        var tbody = $("#tabla_planes_body");
        tbody.empty();

        if (planes.length === 0) {
            tbody.append('<tr><td colspan="2" class="text-center">No hay planes cargados</td></tr>');
        } else {
            planes.forEach(function(plan) {
                var fila = `<tr>
                    <td>${plan.nombre_plan}</td>
                    <td>
                        <button type="button" class="btn btn-danger btn-xs btnEliminarPlan" data-id-plan="${plan.id}">
                            <i class="fa fa-times"></i>
                        </button>
                    </td>
                </tr>`;
                tbody.append(fila);
            });
        }
    });

    // 3. Alerta y Redirección para Borrar Plan
    $(document).on("click", ".btnEliminarPlan", function() {
        var idPlan = $(this).attr("data-id-plan");
        Swal.fire({
            title: '¿Borrar plan?',
            text: "Se eliminará de la lista de opciones",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, borrar'
        }).then((result) => {
            if (result.isConfirmed) {
                // CORRECCIÓN: Se usa ?url= en lugar de ?ruta=
                window.location = BASE_URL + "index.php?url=obras-sociales&idPlan=" + idPlan;
            }
        });
    });

    // 4. Cargar Datos en el Modal de Editar Obra Social
    $(".btnEditarOS").click(function() {
        $("#id_editar").val($(this).attr("data-id"));
        $("#nombre_editar").val($(this).attr("data-nombre"));
        $("#sigla_editar").val($(this).attr("data-sigla"));
        $("#tipo_editar").val($(this).attr("data-tipo"));
        $("#cuit_editar").val($(this).attr("data-cuit"));
    });

    // 5. Alerta y Redirección para Borrar Obra Social
    $(".btnEliminarOS").click(function() {
        var idOS = $(this).attr("data-id");
        Swal.fire({
            title: '¿Borrar Obra Social?',
            text: "Esta acción no se puede deshacer.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, borrar'
        }).then((result) => {
            if (result.isConfirmed) {
                // CORRECCIÓN: Se usa ?url= en lugar de ?ruta=
                window.location = BASE_URL + "index.php?url=obras-sociales&idObraSocial=" + idOS;
            }
        });
    });
});