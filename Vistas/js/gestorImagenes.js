

$(document).ready(function() {
    
    // Al detectar un cambio en cualquier input que tenga la clase .preview-img
    $(".preview-img").change(function(){
        var imagen = this.files[0];
        
        // Si no hay archivo seleccionado (el usuario cancelo)
        if(!imagen) return;

        // 1. Validacion de formato
        if(imagen["type"] != "image/jpeg" && imagen["type"] != "image/png"){
            $(this).val("");
            alert("El formato de la imagen debe ser JPG o PNG.");
            return;
        }

        // 2. Validacion de tamano (Máximo 2MB = 2000000 bytes)
        if(imagen["size"] > 2000000){
            $(this).val("");
            alert("La imagen no debe superar los 2MB.");
            return;
        }

        // 3. Previsualizacion dinamica
        var datosImagen = new FileReader;
        datosImagen.readAsDataURL(imagen);

        $(datosImagen).on("load", function(event){
            var rutaImagen = event.target.result;
            // Busca la etiqueta img con id 'img-preview' y le inyecta la ruta
            $("#img-preview").attr("src", rutaImagen).show();
            // Oculta el texto de "Sin logo" si existiera
            $("#txt-preview").hide();
        });
    });

});