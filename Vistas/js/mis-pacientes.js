/* Archivo: Vistas/js/mis-pacientes.js */

$(document).ready(function() {
    // Verificar si la tabla existe en el DOM antes de instanciar DataTable
    if ($('#tabla-mis-pacientes').length > 0) {
        $('#tabla-mis-pacientes').DataTable({
            "language": { 
                "url": BASE_URL + "Vistas/plugins/datatables/Spanish.json" 
            }
        });
    }
});