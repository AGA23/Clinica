/* Archivo: Vistas/js/obras-sociales.js */

// Esta función verifica si jQuery ya existe, si no, espera a que cargue la ventana.
(function() {
    var iniciarModuloObras = function() {
        
        // 1. Inicializar DataTable
        if ($('#tabla-obras-sociales').length > 0) {
            $('#tabla-obras-sociales').DataTable({
                "language": {
                    "url": BASE_URL + "Vistas/plugins/datatables/Spanish.json"
                },
                "retrieve": true
            });
        }

        // 2. Lógica para Cargar y Gestionar Planes en el Modal
        $(".btnGestionarPlanes").on("click", function() {
            var idOS = $(this).attr("data-id");
            var nombre = $(this).attr("data-nombre");
            var b64 = $(this).attr("data-planes"); 
            
            $("#titulo_os_planes").text(nombre);
            $("#id_os_plan").val(idOS);
            
            var tbody = $("#tabla_planes_body");
            tbody.empty();

            var planes = [];

            if (b64) {
                try {
                    // Decodificación segura de Base64
                    var jsonString = decodeURIComponent(escape(window.atob(b64)));
                    planes = JSON.parse(jsonString);
                } catch (e) {
                    console.error("Error al decodificar planes:", e);
                }
            }

            if (!Array.isArray(planes) || planes.length === 0) {
                tbody.append('<tr><td colspan="2" class="text-center text-muted">No hay planes cargados.</td></tr>');
            } else {
                planes.forEach(function(plan) {
                    var nombrePlan = plan.nombre_plan || "Sin nombre";
                    var idPlan = plan.id;

                    var fila = `<tr>
                        <td>${nombrePlan}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-danger btn-xs btnEliminarPlan" data-id-plan="${idPlan}">
                                <i class="fa fa-times"></i>
                            </button>
                        </td>
                    </tr>`;
                    tbody.append(fila);
                });
            }
        });

        // 3. Borrar Plan
        $(document).on("click", ".btnEliminarPlan", function() {
            var idPlan = $(this).attr("data-id-plan");
            Swal.fire({
                title: '¿Eliminar este plan?',
                text: "Se quitará de la lista de opciones.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Sí, borrar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location = "index.php?url=obras-sociales&idPlan=" + idPlan;
                }
            });
        });

        // 4. Editar OS
        $(".btnEditarOS").on("click", function() {
            $("#id_editar").val($(this).attr("data-id"));
            $("#nombre_editar").val($(this).attr("data-nombre"));
            $("#sigla_editar").val($(this).attr("data-sigla"));
            $("#tipo_editar").val($(this).attr("data-tipo"));
            $("#cuit_editar").val($(this).attr("data-cuit"));
        });

        // 5. Borrar OS
        $(".btnEliminarOS").on("click", function() {
            var idOS = $(this).attr("data-id");
            var nombreOS = $(this).attr("data-nombre");
            Swal.fire({
                title: '¿Borrar ' + nombreOS + '?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location = "index.php?url=obras-sociales&idObraSocial=" + idOS;
                }
            });
        });
    };

    // Si jQuery ya está cargado, ejecutamos. Si no, esperamos al evento load.
    if (window.jQuery) {
        iniciarModuloObras();
    } else {
        window.addEventListener('load', iniciarModuloObras);
    }
})();