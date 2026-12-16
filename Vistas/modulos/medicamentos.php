<?php
// 1. SEGURIDAD: Solo Administrador
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Administrador") {
    echo '<script>window.location = "inicio";</script>';
    return; // Usamos return para no romper la plantilla principal
}

// 2. PROCESAMIENTO DE DATOS (POST)
// El autoloader se encarga de cargar MedicamentosC
if (isset($_POST["crear_farmaco"])) {
    $controller = new MedicamentosC();
    $controller->CrearFarmacoC();
}

// 3. CARGA DE DATOS (MVC)
// Inicializamos como array vacio para que la tabla no de error si no hay datos
$farmacos = MedicamentosM::ListarFarmacosM() ?: [];
?>

<section class="content-header">
    <h1>Gestor de Fármacos y Presentaciones</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Medicamentos</li>
    </ol>
</section>

<section class="content">
    
    <?php if (isset($_SESSION['mensaje_medicamentos'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje_medicamentos']) ?> alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <?= htmlspecialchars($_SESSION['mensaje_medicamentos']) ?>
        </div>
        <?php unset($_SESSION['mensaje_medicamentos'], $_SESSION['tipo_mensaje_medicamentos']); ?>
    <?php endif; ?>
    
    <div class="box box-primary">
        <div class="box-header with-border">
            <button class="btn btn-primary" data-toggle="modal" data-target="#modal-nuevo-farmaco">
                <i class="fa fa-plus"></i> Nuevo Fármaco
            </button>
        </div>

        <div class="box-body">
            <table id="tabla-farmacos" class="table table-bordered table-hover dt-responsive" width="100%">
                <thead>
                    <tr>
                        <th>Nombre Genérico / Fármaco</th>
                        <th style="width: 150px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($farmacos as $farmaco): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($farmaco['nombre_generico']) ?></strong></td>
                        <td>
                            <button class="btn btn-info btn-sm btn-gestionar-presentaciones" 
                                    data-id-farmaco="<?= $farmaco['id'] ?>"
                                    data-nombre-farmaco="<?= htmlspecialchars($farmaco['nombre_generico']) ?>"
                                    data-toggle="modal" data-target="#modal-gestionar-presentaciones">
                                <i class="fa fa-th-list"></i> Presentaciones
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<div class="modal fade" id="modal-nuevo-farmaco">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post"><?= csrf() ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Crear Nuevo Fármaco Genérico</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="crear_farmaco" value="ok">
                    <div class="form-group">
                        <label>Nombre del Fármaco (ej. Ibuprofeno):</label>
                        <input type="text" name="nombre_generico" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Guardar Fármaco</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-gestionar-presentaciones">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Presentaciones de: <strong id="nombre-farmaco-modal"></strong></h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="id-farmaco-actual">
                
                <div id="contenedor-tabla-presentaciones">
                    </div>

                <hr>
                <h5><i class="fa fa-plus-circle"></i> Añadir Nueva Presentación</h5>
                <form id="form-nueva-presentacion" class="form-horizontal">
                    <div class="form-group">
                        <label class="col-sm-2 control-label">Nombre</label>
                        <div class="col-sm-10">
                            <input type="text" id="nueva-presentacion-nombre" class="form-control" placeholder="Ej: 600mg Comprimidos" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-2 control-label">Obs.</label>
                        <div class="col-sm-10">
                            <textarea id="nueva-presentacion-obs" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-2 col-sm-10">
                            <div class="checkbox">
                                <label><input type="checkbox" id="nueva-presentacion-cronico"> Es medicamento crónico</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-2 col-sm-10">
                            <button type="submit" class="btn btn-success">Añadir</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>