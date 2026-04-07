/* Archivo: Vistas/js/mis-pacientes.js */

$(document).ready(function() {
    
    // Si la tabla vieja aún existe en algún lado por caché, la destruimos
    if ($('#tabla-mis-pacientes').length > 0) {
        $('#tabla-mis-pacientes').DataTable().destroy();
    }

    // LÓGICA DEL BUSCADOR INTELIGENTE PARA TARJETAS
    var $buscador = $('#buscador-pacientes');
    
    if ($buscador.length > 0) {
        $buscador.on('input', function() {
            var termino = $(this).val().toLowerCase().trim();
            
            $('.contenedor-tarjeta').each(function() {
                var $contenedor = $(this);
                var $tarjeta = $contenedor.find('.tarjeta-paciente');
                
                // Obtenemos los datos de los atributos HTML
                var nombre = $tarjeta.data('nombre').toLowerCase();
                var dni = String($tarjeta.data('dni')).toLowerCase();
                
                // REGLA: 
                // 1. Si el término está vacío (muestra todo)
                // 2. Si el DNI empieza con los números escritos
                // 3. Si el Nombre contiene el texto escrito
                if (termino === "" || dni.startsWith(termino) || nombre.includes(termino)) {
                    $contenedor.fadeIn(200); // Muestra suavemente
                } else {
                    $contenedor.hide(); // Oculta instantáneamente para que el grid se acomode
                }
            });
        });
    }
});