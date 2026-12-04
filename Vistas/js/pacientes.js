/* Archivo: Vistas/js/pacientes.js */

// Evento para eliminar un paciente de forma segura (AJAX POST)
$(".DT").on("click", ".EliminarPaciente", function(){
    var Pid = $(this).attr("Pid");
    var imgP = $(this).attr("imgP");

    Swal.fire({
        title: '¿Eliminar Paciente?',
        text: "Se borrarán todos sus datos del sistema. ¡Esta acción no se puede deshacer!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            
            var datos = new FormData();
            datos.append("action", "eliminar"); // FIX: action explícita
            datos.append("id_paciente", Pid);   // FIX: nombre correcto
            datos.append("ruta_foto", imgP);    // FIX: nombre correcto

            $.ajax({
                url: typeof BASE_URL !== 'undefined' ? BASE_URL + "Ajax/pacientesA.php" : "Ajax/pacientesA.php",
                method: "POST",
                data: datos,
                dataType: "json",
                cache: false,
                contentType: false,
                processData: false,
                success: function(respuesta){
                    if(respuesta.success) {
                        Swal.fire('¡Eliminado!', 'El paciente ha sido borrado.', 'success');
                        if ($.fn.DataTable.isDataTable('.DT')) {
                            $('.DT').DataTable().ajax.reload();
                        } else {
                            window.location.reload();
                        }
                    } else {
                        Swal.fire('Error', respuesta.error || 'No se pudo eliminar el paciente.', 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Hubo un problema de conexión con el servidor.', 'error');
                }
            });
        }
    });
});

// Evento para cargar datos en el modal de edición
$(".DT").on("click", ".EditarPaciente", function(){
    var Pid = $(this).attr("Pid");
    var datos = new FormData();
    datos.append("action", "obtener");   // FIX: action explícita
    datos.append("id_paciente", Pid);    // FIX: nombre correcto

    $.ajax({
        url: typeof BASE_URL !== 'undefined' ? BASE_URL + "Ajax/pacientesA.php" : "Ajax/pacientesA.php",
        method: "POST",
        data: datos,
        dataType: "json",
        cache: false,
        contentType: false,
        processData: false,
        success: function(resultado){
            // El endpoint devuelve {success:true, datos: {...}}
            if(resultado && resultado.success && resultado.datos) {
                var d = resultado.datos;
                $("#Pid").val(d.id);
                $("#apellidoE").val(d.apellido);
                $("#nombreE").val(d.nombre);
                $("#usuarioE").val(d.usuario);
                $("#claveE").val(d.clave);
            }
        },
        error: function() {
            Swal.fire('Error', 'No se pudieron cargar los datos del paciente.', 'error');
        }
    });
});

// Unificación del evento para validar si el usuario existe (Principios DRY)
$("#usuario, #usuarioE").change(function(){
    var inputActual = $(this);
    var usuario = inputActual.val();
    
    $(".alert-usuario-duplicado").remove();

    if(usuario === "") return;

    var datos = new FormData();
    datos.append("action", "verificarUsuario"); // FIX: action explícita
    datos.append("usuario", usuario);           // FIX: nombre correcto

    $.ajax({
        url: typeof BASE_URL !== 'undefined' ? BASE_URL + "Ajax/pacientesA.php" : "Ajax/pacientesA.php",
        method: "POST",
        data: datos,
        dataType: "json",
        cache: false,
        contentType: false,
        processData: false,
        success: function(resultado){
            // El nuevo endpoint devuelve {existe: true/false}
            if(resultado && resultado.existe) {
                inputActual.parent().after('<div class="alert alert-danger alert-usuario-duplicado">El Usuario ya existe.</div>');
                inputActual.val("");
            }
        }
    });
});

// Evento para obtener el nombre completo al seleccionar un paciente (Ej: agendar cita)
$(".SP").change(function(){
    var Pid = $(this).val();
    if(Pid === "") {
        $("#nombreP").val("");
        return;
    }

    var datos = new FormData();
    datos.append("action", "obtener"); // FIX: action explícita
    datos.append("id_paciente", Pid);  // FIX: nombre correcto

    $.ajax({
        url: typeof BASE_URL !== 'undefined' ? BASE_URL + "Ajax/pacientesA.php" : "Ajax/pacientesA.php",
        method: "POST",
        data: datos,
        dataType: "json",
        cache: false,
        contentType: false,
        processData: false,
        success: function(resultado){
            if(resultado && resultado.success && resultado.datos) {
                $("#nombreP").val(resultado.datos.nombre + " " + resultado.datos.apellido);
            }
        }
    });
});