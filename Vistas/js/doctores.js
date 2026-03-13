/* Archivo: Vistas/js/doctores.js */

$(document).ready(function () {
    
    // Inicializar DataTables
    var table = $('.DT').DataTable({
        Ajax: {
            // Se debe colocar el archivo real que lista los doctores
            url: typeof BASE_URL !== 'undefined' ? BASE_URL + 'Ajax/doctoresA.php' : 'Ajax/doctoresA.php', 
            method: 'POST',
            dataSrc: 'data'
        },
        columns: [
            { data: 'id' },
            { data: 'apellido' },
            { data: 'nombre' },
            { data: 'usuario' },
            { data: 'sexo' },
            {
                data: null,
                render: function (data, type, row) {
                    return `
                        <button class="btn btn-success EditarDoctor" Did="${data.id}">Editar</button>
                        <button class="btn btn-danger EliminarDoctor" Did="${data.id}" imgD="${data.foto || ''}">Eliminar</button>
                    `;
                }
            }
        ]
    });

    // Evento para crear un doctor
    $("#formCrearDoctor").on("submit", function (e) {
        e.preventDefault(); 
        var datos = new FormData(this); 

        $.ajax({
            url: typeof BASE_URL !== 'undefined' ? BASE_URL + 'Ajax/doctoresC.php' : 'Ajax/doctoresC.php',
            method: "POST",
            data: datos,
            dataType: "json",
            contentType: false,
            cache: false,
            processData: false,
            success: function (response) {
                if (typeof response === 'object' && response !== null) {
                    if (response.success) {
                        Swal.fire('¡Éxito!', 'Doctor creado correctamente.', 'success');
                        table.Ajax.reload(); 
                        $("#CrearDoctor").modal("hide"); 
                        $("#formCrearDoctor")[0].reset(); 
                    } else {
                        Swal.fire('Error', response.error || 'Hubo un error al crear el doctor.', 'error');
                    }
                } else {
                    Swal.fire('Error', 'La respuesta del servidor no es válida.', 'error');
                }
            },
            error: function (xhr, status, error) {
                console.error("Error en AJAX:", status, error);
                Swal.fire('Error', 'Hubo un problema al procesar la creación.', 'error');
            }
        });
    });

    // Evento para editar un doctor
    $(".DT").on("click", ".EditarDoctor", function () {
        var Did = $(this).attr("Did");
        var datos = new FormData();
        datos.append("Did", Did);

        $.ajax({
            url: typeof BASE_URL !== 'undefined' ? BASE_URL + 'Ajax/doctoresA.php' : 'Ajax/doctoresA.php',
            method: "POST",
            data: datos,
            dataType: "json",
            contentType: false,
            cache: false,
            processData: false,
            success: function (resultado) {
                if (typeof resultado === 'object' && resultado !== null) {
                    if (resultado.error) {
                        Swal.fire('Error', resultado.error, 'error'); 
                    } else if (resultado.data) {
                        $("#Did").val(resultado.data["id"]);
                        $("#apellidoE").val(resultado.data["apellido"]);
                        $("#nombreE").val(resultado.data["nombre"]);
                        $("#usuarioE").val(resultado.data["usuario"]);
                        $("#claveE").val(resultado.data["clave"]);
                        $("#sexoE").val(resultado.data["sexo"]);
                        $("#EditarDoctor").modal("show");
                    }
                } else {
                    Swal.fire('Error', 'La respuesta del servidor no es válida.', 'error');
                }
            },
            error: function (xhr, status, error) {
                console.error("Error en AJAX:", status, error);
                Swal.fire('Error', 'Hubo un problema al obtener los datos.', 'error');
            }
        });
    });

    // Evento para eliminar un doctor
    $(".DT").on("click", ".EliminarDoctor", function () {
        var Did = $(this).attr("Did");
        var imgD = $(this).attr("imgD");

        Swal.fire({
            title: '¿Eliminar Doctor?',
            text: "Esta acción no se puede deshacer.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                var datos = new FormData();
                datos.append("Did", Did);
                datos.append("imgD", imgD); 

                $.ajax({
                    url: typeof BASE_URL !== 'undefined' ? BASE_URL + 'Ajax/doctoresE.php' : 'Ajax/doctoresE.php',
                    method: "POST",
                    data: datos,
                    dataType: "json",
                    contentType: false,
                    cache: false,
                    processData: false,
                    success: function (response) {
                        if (typeof response === 'object' && response !== null) {
                            if (response.success) {
                                Swal.fire('Eliminado', 'Doctor eliminado exitosamente.', 'success');
                                table.Ajax.reload(); 
                            } else {
                                Swal.fire('Error', response.error || 'Hubo un error al eliminar el doctor.', 'error');
                            }
                        } else {
                            Swal.fire('Error', 'La respuesta del servidor no es válida.', 'error');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error("Error en AJAX:", status, error);
                        Swal.fire('Error', 'Hubo un problema al procesar la eliminación.', 'error');
                    }
                });
            }
        });
    });

    // Evento para guardar los cambios al editar un doctor
    $("#formEditarDoctor").on("submit", function (e) {
        e.preventDefault(); 
        var datos = new FormData(this);

        $.ajax({
            url: typeof BASE_URL !== 'undefined' ? BASE_URL + 'Ajax/doctoresE.php' : 'Ajax/doctoresE.php',
            method: "POST",
            data: datos,
            dataType: "json",
            contentType: false,
            cache: false,
            processData: false,
            success: function (response) {
                if (typeof response === 'object' && response !== null) {
                    if (response.success) {
                        Swal.fire('¡Éxito!', 'Doctor actualizado correctamente.', 'success');
                        table.Ajax.reload(); 
                        $("#EditarDoctor").modal("hide"); 
                    } else {
                        Swal.fire('Error', response.error || 'Hubo un error al actualizar el doctor.', 'error');
                    }
                } else {
                    Swal.fire('Error', 'La respuesta del servidor no es válida.', 'error');
                }
            },
            error: function (xhr, status, error) {
                console.error("Error en AJAX:", status, error);
                Swal.fire('Error', 'Hubo un problema al procesar la actualización.', 'error');
            }
        });
    });
});