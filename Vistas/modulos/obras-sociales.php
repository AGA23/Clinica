<?php
// 1. SEGURIDAD
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Administrador") {
    echo '<script>window.location = "inicio";</script>';
    return;
}

// 2. PROCESAMIENTO DE ACCIONES (POST Y GET)
$controlador = new ObrasSocialesC();
$controlador->CrearPlanC();
$controlador->CrearObraSocialC();
$controlador->EditarObraSocialC();
$controlador->BorrarPlanC();
$controlador->BorrarObraSocialC();

// 3. OBTENCIÓN DE DATOS (LECTURA)
$obras = ObrasSocialesC::ObtenerTodasC() ?: [];
?>

<div class="content-wrapper">
    <section class="content-header">
        <h1>Gestor de Obras Sociales y Planes</h1>
        <ol class="breadcrumb">
            <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
            <li class="active">Obras Sociales</li>
        </ol>
    </section>

    <section class="content">
        <div class="box">
            <div class="box-header with-border">
                <button class="btn btn-primary" data-toggle="modal" data-target="#modalAgregarOS">
                    <i class="fa fa-plus"></i> Agregar Entidad
                </button>
            </div>

            <div class="box-body">
                <table id="tabla-obras-sociales" class="table table-bordered table-striped dt-responsive" width="100%">
                    <thead>
                        <tr>
                            <th style="width:10px">#</th>
                            <th>Sigla</th>
                            <th>Nombre</th>
                            <th>Tipo</th>
                            <th>Planes Cargados</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($obras as $key => $value): 
                            // Obtenemos los planes de la tabla planes_obras
                            $idOS = (int)$value["id"];
                            $planes = ObrasSocialesC::ObtenerPlanesPorOSC($idOS) ?: [];
                            $cantPlanes = count($planes);
                            
                            /**
                             * CORRECCIÓN ESTRUCTURAL:
                             * Convertimos el array de planes a Base64. Esto evita que comillas o
                             * acentos rompan el atributo HTML 'data-planes'.
                             */
                            $jsonPlanesB64 = base64_encode(json_encode($planes));
                        ?>
                            <tr>
                                <td><?= ($key + 1) ?></td>
                                <td><b><?= htmlspecialchars($value["sigla"] ?? '') ?></b></td>
                                <td><?= htmlspecialchars($value["nombre"] ?? '') ?></td>
                                <td><?= strtoupper($value["tipo"] ?? '') ?></td>
                                <td>
                                    <?php if($value["tipo"] != "particular"): ?>
                                        <span class="badge bg-teal"><?= $cantPlanes ?> Planes</span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <?php if($value["tipo"] != "particular"): ?>
                                            <button class="btn btn-info btnGestionarPlanes" 
                                                data-id="<?= $idOS ?>" 
                                                data-nombre="<?= htmlspecialchars($value["nombre"]) ?>" 
                                                data-planes="<?= $jsonPlanesB64 ?>"
                                                data-toggle="modal" data-target="#modalGestionarPlanes">
                                                <i class="fa fa-list-alt"></i> Planes
                                            </button>
                                        <?php endif; ?>

                                        <button class="btn btn-warning btnEditarOS" 
                                            data-id="<?= $idOS ?>" 
                                            data-nombre="<?= htmlspecialchars($value["nombre"]) ?>" 
                                            data-sigla="<?= htmlspecialchars($value["sigla"] ?? '') ?>" 
                                            data-tipo="<?= $value["tipo"] ?>" 
                                            data-cuit="<?= htmlspecialchars($value["cuit"] ?? '') ?>" 
                                            data-toggle="modal" data-target="#modalEditarOS">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        
                                        <?php if($idOS != 1): ?>
                                            <button class="btn btn-danger btnEliminarOS" 
                                                data-id="<?= $idOS ?>" 
                                                data-nombre="<?= htmlspecialchars($value["nombre"]) ?>">
                                                <i class="fa fa-times"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<div id="modalGestionarPlanes" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background:#00c0ef; color:white">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Planes de <span id="titulo_os_planes"></span></h4>
            </div>
            <div class="modal-body">
                <form method="post" class="row">
                    <input type="hidden" name="id_os_plan" id="id_os_plan">
                    <div class="col-xs-8">
                        <input type="text" class="form-control" name="nuevo_plan_nombre" placeholder="Nombre del Plan (Ej: 210, Oro, Global)" required>
                    </div>
                    <div class="col-xs-4">
                        <button type="submit" class="btn btn-success btn-block">Agregar</button>
                    </div>
                </form>
                <hr>
                <table class="table table-bordered table-hover">
                    <thead><tr><th>Nombre del Plan</th><th style="width:50px">Borrar</th></tr></thead>
                    <tbody id="tabla_planes_body"></tbody>
                </table>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button></div>
        </div>
    </div>
</div>

<div id="modalAgregarOS" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <form role="form" method="post">
            <div class="modal-content">
                <div class="modal-header" style="background:#3c8dbc; color:white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Agregar Obra Social</h4>
                </div>
                <div class="modal-body">
                    <div class="box-body">
                        <div class="form-group">
                            <label>Nombre:</label>
                            <input type="text" class="form-control input-lg" name="nombre_nuevo" required>
                        </div>
                        <div class="form-group">
                            <label>Sigla:</label>
                            <input type="text" class="form-control input-lg" name="sigla_nuevo">
                        </div>
                        <div class="form-group">
                            <label>Tipo:</label>
                            <select class="form-control input-lg" name="tipo_nuevo" required>
                                <option value="obra_social">Obra Social</option>
                                <option value="prepaga">Prepaga</option>
                                <option value="particular">Particular</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>CUIT:</label>
                            <input type="text" class="form-control input-lg" name="cuit_nuevo">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Salir</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="modalEditarOS" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <form role="form" method="post">
            <div class="modal-content">
                <div class="modal-header" style="background:#f39c12; color:white">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Editar Obra Social</h4>
                </div>
                <div class="modal-body">
                    <div class="box-body">
                        <input type="hidden" id="id_editar" name="id_editar">
                        <div class="form-group">
                            <label>Nombre:</label>
                            <input type="text" class="form-control input-lg" id="nombre_editar" name="nombre_editar" required>
                        </div>
                        <div class="form-group">
                            <label>Sigla:</label>
                            <input type="text" class="form-control input-lg" id="sigla_editar" name="sigla_editar">
                        </div>
                        <div class="form-group">
                            <label>Tipo:</label>
                            <select class="form-control input-lg" id="tipo_editar" name="tipo_editar" required>
                                <option value="obra_social">Obra Social</option>
                                <option value="prepaga">Prepaga</option>
                                <option value="particular">Particular</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>CUIT:</label>
                            <input type="text" class="form-control input-lg" id="cuit_editar" name="cuit_editar">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Salir</button>
                    <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="<?= BASE_URL ?>Vistas/js/obras-sociales.js"></script>