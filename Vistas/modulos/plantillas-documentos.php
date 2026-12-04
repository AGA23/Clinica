<?php
// --- Seguridad y Permisos ---
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] != "Administrador") {
    AlertasHelper::redirigir("inicio", "Acceso no autorizado.", "danger", "mensaje_inicio");
}

// --- Procesamiento de Formularios ---
$plantillasController = new PlantillasDocumentosC();
if (isset($_POST["tituloCrear"])) { 
    $plantillasController->CrearPlantillaC(); 
}
if (isset($_POST["tituloEditar"])) { 
    $plantillasController->ActualizarPlantillaC(); 
}
?>

<section class="content-header">
    <h1>Gestión de Plantillas de Documentos</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Plantillas de Documentos</li>
    </ol>
</section>

<section class="content">

    <?php if (isset($_SESSION['mensaje_documentos'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_documentos'] ?? 'info') ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-<?= ($_SESSION['tipo_mensaje_documentos'] ?? '') == 'success' ? 'check' : 'ban' ?>"></i> Notificación</h4>
            <?= htmlspecialchars($_SESSION['mensaje_documentos']) ?>
        </div>
        <?php unset($_SESSION['mensaje_documentos'], $_SESSION['tipo_mensaje_documentos']); ?>
    <?php endif; ?>

    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <button class="btn btn-primary btn-flat" data-toggle="modal" data-target="#modalCrearPlantilla">
                <i class="fa fa-plus"></i> Crear Nueva Plantilla
            </button>
        </div>
        <div class="box-body">
            <table class="table table-bordered table-striped dt-responsive tablaPlantillas" width="100%">
                <thead class="bg-primary text-white">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th>Título</th>
                        <th style="width: 15%;">Tipo</th>
                        <th style="width: 15%;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</section>

<!-- ======================================================= -->
<!-- MODAL CREAR -->
<!-- ======================================================= -->
<div id="modalCrearPlantilla" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="">
                <!-- CSRF TOKEN -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                
                <div class="modal-header bg-primary" style="color:white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Crear Nueva Plantilla</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-header"></i></span>
                            <input type="text" class="form-control input-lg" name="tituloCrear" placeholder="Título descriptivo (ej: Receta Standard)" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-file-o"></i></span>
                            <select class="form-control input-lg" name="tipoCrear" id="tipoCrear" required>
                                <option value="">Seleccionar tipo</option>
                                <option value="receta">Receta Médica</option>
                                <option value="certificado">Certificado</option>
                                <option value="orden">Orden Médica</option>
                                <option value="hoja_servicio">Hoja de Servicio</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="button" class="btn btn-sm btn-info btn-flat" id="btnEjemploCrear" style="display:none;">
                            <i class="fa fa-magic"></i> Cargar Diseño por Defecto
                        </button>
                    </div>

                    <div class="form-group">
                        <label>Contenido de la Plantilla:</label>
                        <textarea id="contenidoCrear" name="contenidoCrear" class="form-control" rows="10"></textarea>
                    </div>

                    <div class="callout callout-info" style="margin-bottom: 0;">
                        <h4><i class="fa fa-tags"></i> Placeholders Disponibles</h4>
                        <p id="placeholdersCrear" style="line-height: 1.8;">Selecciona un tipo para ver los placeholders (Variables Mágicas).</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Salir</button>
                    <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-save"></i> Guardar Plantilla</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- MODAL EDITAR / VER -->
<!-- ======================================================= -->
<div id="modalEditarPlantilla" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="">
                <!-- CSRF TOKEN -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                
                <div class="modal-header bg-yellow" style="color:white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Editar Plantilla</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="idPlantillaEditar" name="idPlantillaEditar">

                    <div class="form-group">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-header"></i></span>
                            <input type="text" class="form-control input-lg" id="tituloEditar" name="tituloEditar" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-file-o"></i></span>
                            <select class="form-control input-lg" id="tipoEditar" name="tipoEditar" required>
                                <option value="">Seleccionar tipo</option>
                                <option value="receta">Receta</option>
                                <option value="certificado">Certificado</option>
                                <option value="orden">Orden Médica</option>
                                <option value="hoja_servicio">Hoja de Servicio</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="button" class="btn btn-sm btn-info btn-flat" id="btnEjemploEditar" style="display:none;">
                            <i class="fa fa-magic"></i> Restaurar Diseño por Defecto
                        </button>
                    </div>

                    <div class="form-group">
                        <label>Contenido de la Plantilla:</label>
                        <textarea id="contenidoEditar" name="contenidoEditar" class="form-control" rows="10"></textarea>
                    </div>

                    <div class="callout callout-info" style="margin-bottom: 0;">
                        <h4><i class="fa fa-tags"></i> Placeholders Disponibles</h4>
                        <p id="placeholdersEditar" style="line-height: 1.8;">Selecciona un tipo para ver los placeholders.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Salir</button>
                    <button type="submit" class="btn btn-warning btn-flat" id="btnGuardarEdicion"><i class="fa fa-save"></i> Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<script>
$(document).ready(function(){

    const PATH = (typeof BASE_URL !== 'undefined') ? BASE_URL : "";

    // FUNCIÓN DE ESCAPE PARA PREVENIR XSS EN EL DATATABLE
    const escapeHTML = (str) => {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>'"]/g, 
            tag => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#39;',
                '"': '&quot;'
            }[tag] || tag)
        );
    };

    if (typeof CKEDITOR !== 'undefined') {
        let ckConfig = { 
            fullPage: true,          
            allowedContent: true,    
            height: 400,             
            removePlugins: 'elementspath', 
            resize_enabled: false 
        };
        CKEDITOR.replace('contenidoCrear', ckConfig);
        CKEDITOR.replace('contenidoEditar', ckConfig);
    } else {
        console.warn("CKEditor no se pudo cargar desde el CDN.");
    }

    var tablaPlantillas = $('.tablaPlantillas').DataTable({
        "ajax":{
            "url": PATH + "Ajax/plantillas-documentosA.php",
            "type": "POST",
            "data": {action: "listar"}
        },
        "columns":[
            { "data": null, "render": (data,type,row,meta)=> meta.row+1 },
            { "data": "titulo", "render": function(data, type, row) {
                const tituloSeguro = escapeHTML(data); // FIX XSS
                if(row.origen === 'sistema') {
                    return `<i class="fa fa-lock text-muted"></i> <strong>${tituloSeguro}</strong> <span class="label label-default pull-right">Base del Sistema</span>`;
                }
                return `<strong>${tituloSeguro}</strong>`;
            }},
           { "data": "tipo", "render": function(data) {
                if(data === "receta") return '<span class="label label-success">Receta</span>';
                if(data === "certificado") return '<span class="label label-warning">Certificado</span>';
                if(data === "orden") return '<span class="label label-info">Orden Médica</span>';
                if(data === "hoja_servicio") return '<span class="label bg-purple">Hoja de Servicio</span>';
                return '<span class="label label-default">' + escapeHTML(data) + '</span>'; // FIX XSS
            }},
            { "data": "id", "render": (data,type,row)=> {
                // FIX XSS en el atributo data-nombre
                const tituloSeguro = escapeHTML(row.titulo);
                if(row.origen === 'sistema') {
                    return `<button class='btn btn-info btn-sm btnVerPlantilla' data-id='${data}' data-toggle='modal' data-target='#modalEditarPlantilla' title='Ver Código Base'><i class='fa fa-eye'></i> Ver Base</button>`;
                } else {
                    return `
                    <div class='btn-group'>
                        <button class='btn btn-warning btn-sm btnEditarPlantilla' data-id='${data}' data-toggle='modal' data-target='#modalEditarPlantilla' title='Editar'><i class='fa fa-pencil'></i></button>
                        <button class='btn btn-danger btn-sm btnEliminarPlantilla' data-id='${data}' data-nombre='${tituloSeguro}' title='Eliminar'><i class='fa fa-times'></i></button>
                    </div>`;
                }
            }, "orderable":false, "searchable":false}
        ]
    });

    function formatearPlaceholders(arrayPlaceholders) {
        // FIX XSS en los placeholders
        return arrayPlaceholders.map(p => {
            const placeholderSeguro = escapeHTML(p);
            return `<code class="bg-warning text-dark" style="padding: 3px 6px; border-radius: 4px; margin-right: 5px; display: inline-block; cursor: pointer;" title="Haz clic para copiar" onclick="navigator.clipboard.writeText('${placeholderSeguro}'); Swal.fire({toast:true, position:'top-end', showConfirmButton:false, timer:1500, icon:'success', title:'Copiado: ${placeholderSeguro}'});">${placeholderSeguro}</code>`;
        }).join(' ');
    }

    // --- LÓGICA MODAL CREAR ---
    $('#tipoCrear').on('change', function(){
        var tipo = $(this).val();
        if(tipo){
            $('#btnEjemploCrear').show().data('tipo',tipo);
            $.post(PATH + 'Ajax/plantillas-documentosA.php', {action:'obtenerEjemplo', tipo:tipo}, function(res){
                if(res.success && res.placeholders) {
                    $('#placeholdersCrear').html(formatearPlaceholders(res.placeholders));
                }
            },'json');
        } else {
            $('#btnEjemploCrear').hide();
            $('#placeholdersCrear').html('Selecciona un tipo para ver los placeholders.');
        }
    });

    $('#btnEjemploCrear').on('click', function(){
        var tipo = $(this).data('tipo');
        $.post(PATH + 'Ajax/plantillas-documentosA.php', {action:'obtenerEjemplo', tipo:tipo}, function(res){
            if(res.success && typeof CKEDITOR !== 'undefined') {
                CKEDITOR.instances.contenidoCrear.setData(res.ejemplo);
            }
        },'json');
    });

    // --- LÓGICA MODAL EDITAR ---
    $('#tipoEditar').on('change', function(){
        var tipo = $(this).val();
        if(tipo){
            $('#btnEjemploEditar').show().data('tipo',tipo);
            $.post(PATH + 'Ajax/plantillas-documentosA.php', {action:'obtenerEjemplo', tipo:tipo}, function(res){
                if(res.success && res.placeholders) {
                    $('#placeholdersEditar').html(formatearPlaceholders(res.placeholders));
                }
            },'json');
        }
    });

    $('#btnEjemploEditar').on('click', function(){
        var tipo = $(this).data('tipo');
        Swal.fire({
            title: '¿Restaurar diseño por defecto?',
            text: "Esto sobreescribirá todo lo que tengas en el editor actualmente. Asegúrate de guardar si tienes cambios importantes.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, restaurar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(PATH + 'Ajax/plantillas-documentosA.php', {action:'obtenerEjemplo', tipo:tipo}, function(res){
                    if(res.success && typeof CKEDITOR !== 'undefined') {
                        CKEDITOR.instances.contenidoEditar.setData(res.ejemplo);
                    }
                },'json');
            }
        });
    });

    // Cargar datos para EDITAR
    $('.tablaPlantillas tbody').on('click','.btnEditarPlantilla', function(){
        var id = $(this).data('id');
        
        $('#modalEditarPlantilla .modal-title').html('<i class="fa fa-pencil"></i> Editar Plantilla');
        $('#btnGuardarEdicion').show();
        $('#tituloEditar').prop('readonly', false);
        $('#tipoEditar').prop('disabled', false);

        $.post(PATH + 'Ajax/plantillas-documentosA.php', {action:'obtener', id_plantilla:id}, function(res){
            if(res.id) {
                $('#idPlantillaEditar').val(res.id);
                $('#tituloEditar').val(res.titulo);
                $('#tipoEditar').val(res.tipo).trigger('change');
                if(typeof CKEDITOR !== 'undefined') CKEDITOR.instances.contenidoEditar.setData(res.contenido);
            }
        },'json');
    });

    // Cargar datos para VER (Sistema)
    $('.tablaPlantillas tbody').on('click','.btnVerPlantilla', function(){
        var id = $(this).data('id');
        
        $('#modalEditarPlantilla .modal-title').html('<i class="fa fa-lock"></i> Visualizar Plantilla del Sistema (Solo lectura)');
        $('#btnGuardarEdicion').hide(); 
        $('#tituloEditar').prop('readonly', true);               
        $('#tipoEditar').prop('disabled', true);                 

        $.post(PATH + 'Ajax/plantillas-documentosA.php', {action:'obtener', id_plantilla:id}, function(res){
            if(res.id) {
                $('#idPlantillaEditar').val(res.id);
                $('#tituloEditar').val(res.titulo);
                $('#tipoEditar').prop('disabled', false).val(res.tipo).trigger('change').prop('disabled', true);
                if(typeof CKEDITOR !== 'undefined') CKEDITOR.instances.contenidoEditar.setData(res.contenido);
            }
        },'json');
    });

    // Eliminar plantilla
    $('.tablaPlantillas tbody').on('click','.btnEliminarPlantilla', function(){
        var id = $(this).data('id');
        var titulo = $(this).data('nombre');
        
        Swal.fire({
            title:'¿Eliminar Plantilla?',
            text:`La plantilla "${titulo}" será eliminada permanentemente.`,
            icon:'warning',
            showCancelButton:true,
            confirmButtonColor:'#d33',
            cancelButtonColor:'#3085d6',
            confirmButtonText:'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result)=>{
            if(result.isConfirmed){
                $.post(PATH + 'Ajax/plantillas-documentosA.php', {action:'eliminar', id_plantilla:id}, function(res){
                    if(res.success){ 
                        tablaPlantillas.ajax.reload(null,false); 
                        Swal.fire('Eliminada','Plantilla eliminada correctamente.','success'); 
                    } else {
                        Swal.fire('Error', res.error || 'No se pudo eliminar la plantilla.','error');
                    }
                },'json');
            }
        });
    });

});
</script>
<?php 
global $scriptDinamico; 
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>