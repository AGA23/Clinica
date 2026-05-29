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
        <div class="alert alert-<?= $_SESSION['tipo_mensaje_documentos'] ?> alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-<?= $_SESSION['tipo_mensaje_documentos'] == 'success' ? 'check' : 'ban' ?>"></i> Notificación</h4>
            <?= $_SESSION['mensaje_documentos'] ?>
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

<div id="modalCrearPlantilla" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="">
                <div class="modal-header bg-primary" style="color:white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Crear Nueva Plantilla</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-header"></i></span>
                            <input type="text" class="form-control input-lg" name="tituloCrear" placeholder="Título descriptivo" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-file-o"></i></span>
                         <select class="form-control input-lg" name="tipoCrear" id="tipoCrear" required>
                                <option value="">Seleccionar tipo</option>
                                <option value="receta">Receta</option>
                                <option value="certificado">Certificado</option>
                                <option value="orden">Orden Médica</option>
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
                        <p id="placeholdersCrear" style="line-height: 1.8;">Selecciona un tipo para ver los placeholders.</p>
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

<div id="modalEditarPlantilla" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="">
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
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="button" class="btn btn-sm btn-info btn-flat" id="btnEjemploEditar" style="display:none;">
                            <i class="fa fa-magic"></i> Cargar Diseño por Defecto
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
                    <button type="submit" class="btn btn-warning btn-flat"><i class="fa fa-save"></i> Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<script>
$(document).ready(function(){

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
            "url":"<?= BASE_URL ?>Ajax/plantillas-documentosA.php",
            "type":"POST",
            "data":{action:"listar"}
        },
        "columns":[
            { "data": null, "render": (data,type,row,meta)=> meta.row+1 },
            { "data": "titulo", "render": function(data, type, row) {
                // Decoración especial si es del sistema
                if(row.origen === 'sistema') {
                    return `<i class="fa fa-lock text-muted"></i> <strong>${data}</strong> <span class="label label-default pull-right">Fija</span>`;
                }
                return data;
            }},
           { "data": "tipo", "render": function(data) {
                if(data === "receta") return '<span class="label label-success">Receta</span>';
                if(data === "certificado") return '<span class="label label-warning">Certificado</span>';
                if(data === "orden") return '<span class="label label-info">Orden Médica</span>';
                return '<span class="label label-default">' + data + '</span>';
            }},
            { "data": "id", "render": (data,type,row)=> {
                // Si es del sistema, solo mostramos botón de visualizar, sin opción a borrar
                if(row.origen === 'sistema') {
                    return `<button class='btn btn-info btn-sm btnVerPlantilla' data-id='${data}' data-toggle='modal' data-target='#modalEditarPlantilla' title='Ver Código Base'><i class='fa fa-eye'></i> Ver Base</button>`;
                } else {
                    return `
                    <div class='btn-group'>
                        <button class='btn btn-warning btn-sm btnEditarPlantilla' data-id='${data}' data-toggle='modal' data-target='#modalEditarPlantilla' title='Editar'><i class='fa fa-pencil'></i></button>
                        <button class='btn btn-danger btn-sm btnEliminarPlantilla' data-id='${data}' data-nombre='${row.titulo}' title='Eliminar'><i class='fa fa-times'></i></button>
                    </div>`;
                }
            }, "orderable":false, "searchable":false}
        ]
    });

    function formatearPlaceholders(arrayPlaceholders) {
        return arrayPlaceholders.map(p => `<code class="bg-warning text-dark" style="padding: 3px 6px; border-radius: 4px; margin-right: 5px; display: inline-block;">${p}</code>`).join(' ');
    }

    // Funciones del modal de Crear (Se mantienen igual)
    $('#tipoCrear').on('change', function(){
        var tipo = $(this).val();
        if(tipo){
            $('#btnEjemploCrear').show().data('tipo',tipo);
            $.post('<?= BASE_URL ?>Ajax/plantillas-documentosA.php',{action:'obtenerEjemplo',tipo:tipo},function(res){
                if(res.placeholders) $('#placeholdersCrear').html(formatearPlaceholders(res.placeholders));
            },'json');
        } else {
            $('#btnEjemploCrear').hide();
            $('#placeholdersCrear').html('Selecciona un tipo para ver los placeholders.');
        }
    });

    $('#btnEjemploCrear').on('click', function(){
        var tipo = $(this).data('tipo');
        $.post('<?= BASE_URL ?>Ajax/plantillas-documentosA.php',{action:'obtenerEjemplo',tipo:tipo},function(res){
            if(res.ejemplo && typeof CKEDITOR !== 'undefined') CKEDITOR.instances.contenidoCrear.setData(res.ejemplo);
        },'json');
    });

    // Cargar datos en modal para EDITAR
    $('.tablaPlantillas tbody').on('click','.btnEditarPlantilla', function(){
        var id = $(this).data('id');
        
        // Configuración visual para modo Edición Normal
        $('#modalEditarPlantilla .modal-title').html('Editar Plantilla');
        $('#modalEditarPlantilla button[type="submit"]').show();
        $('#tituloEditar').prop('readonly', false);
        $('#tipoEditar').prop('disabled', false);

        $.post('<?= BASE_URL ?>Ajax/plantillas-documentosA.php',{action:'obtener',id_plantilla:id}, function(res){
            $('#idPlantillaEditar').val(res.id);
            $('#tituloEditar').val(res.titulo);
            $('#tipoEditar').val(res.tipo).trigger('change');
            if(typeof CKEDITOR !== 'undefined') CKEDITOR.instances.contenidoEditar.setData(res.contenido);
        },'json');
    });

    // Cargar datos en modal para VER (Sistema)
    $('.tablaPlantillas tbody').on('click','.btnVerPlantilla', function(){
        var id = $(this).data('id');
        
        // Configuración visual para modo Solo Lectura
        $('#modalEditarPlantilla .modal-title').html('<i class="fa fa-lock"></i> Visualizar Plantilla del Sistema (Solo lectura)');
        $('#modalEditarPlantilla button[type="submit"]').hide(); // Ocultamos el botón de guardar
        $('#tituloEditar').prop('readonly', true);               // Bloqueamos el input
        $('#tipoEditar').prop('disabled', true);                 // Bloqueamos el select

        $.post('<?= BASE_URL ?>Ajax/plantillas-documentosA.php',{action:'obtener',id_plantilla:id}, function(res){
            $('#idPlantillaEditar').val(res.id);
            $('#tituloEditar').val(res.titulo);
            
            // Truco para habilitar temporalmente el select, asignarle el valor, y volverlo a bloquear
            $('#tipoEditar').prop('disabled', false).val(res.tipo).trigger('change').prop('disabled', true);
            
            if(typeof CKEDITOR !== 'undefined') {
                CKEDITOR.instances.contenidoEditar.setData(res.contenido);
            }
        },'json');
    });

    // Eliminar plantilla (Se mantiene igual)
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
                $.post('<?= BASE_URL ?>Ajax/plantillas-documentosA.php',{action:'eliminar',id_plantilla:id},function(res){
                    if(res.status == 'success'){ 
                        tablaPlantillas.Ajax.reload(null,false); 
                        Swal.fire('Eliminada','Plantilla eliminada correctamente.','success'); 
                    } else {
                        Swal.fire('Error','No se pudo eliminar la plantilla.','error');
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
