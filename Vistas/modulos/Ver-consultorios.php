<?php

$consultoriosControlador = new ConsultoriosC();
$datos_vista = $consultoriosControlador->ObtenerDatosAgrupadosParaDirectorioC();

$consultorios_agrupados = $datos_vista['directorio'];
$horarios_por_consultorio = $datos_vista['horarios_grid'];
$dias_semana_nombres = ['1' => 'Lunes', '2' => 'Martes', '3' => 'Miércoles', '4' => 'Jueves', '5' => 'Viernes', '6' => 'Sábado', '7' => 'Domingo'];

?>

<section class="content-header">
    <h1>Directorio Médico y Horarios de la Clínica</h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Directorio</li>
    </ol>
</section>

<section class="content">
    <div class="box box-primary shadow-sm">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-clock-o"></i> Horarios de Operación por Sede</h3>
        </div>
        <div class="box-body">
            <?php if (empty($horarios_por_consultorio)): ?>
                <div class="alert alert-warning text-center">No se encontraron horarios generales definidos para las sedes.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover text-center">
                        <thead>
                            <tr class="bg-gray">
                                <th class="text-left">Sede</th>
                                <?php foreach ($dias_semana_nombres as $nombre_dia): ?>
                                    <th><?= $nombre_dia ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($horarios_por_consultorio as $nombre_consultorio => $horarios): ?>
                                <?php 
                                $estado_manual_hoy = $consultorios_agrupados[$nombre_consultorio]['estado_manual'] ?? null;
                                $motivo_manual_hoy = $consultorios_agrupados[$nombre_consultorio]['motivo_manual'] ?? null;
                                ?>
                                <tr>
                                    <td class="text-left" style="vertical-align: middle;">
                                        <strong><?= htmlspecialchars($nombre_consultorio) ?></strong>
                                        <?php if ($estado_manual_hoy): ?>
                                            <span class="label label-danger pull-right" style="font-size: 12px; margin-top: 3px;" data-toggle="tooltip" title="<?= htmlspecialchars($motivo_manual_hoy) ?>">
                                                <i class="fa fa-warning"></i> Hoy: <?= htmlspecialchars(ucfirst($estado_manual_hoy)) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <?php for ($i = 1; $i <= 7; $i++): ?>
                                        <td style="vertical-align: middle;">
                                            <?php if ($estado_manual_hoy): ?>
                                                <span class="label label-default" data-toggle="tooltip" title="<?= htmlspecialchars($motivo_manual_hoy) ?>">
                                                    <?= htmlspecialchars(ucfirst($estado_manual_hoy)) ?>
                                                </span>
                                            <?php elseif (isset($horarios[$i])): ?>
                                                <span class="label bg-green" style="font-size: 13px;"><?= $horarios[$i] ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">Cerrado</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endfor; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="box box-solid shadow-sm">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-user-md"></i> Directorio de Profesionales por Sede</h3>
        </div>
        <div class="box-body bg-gray-light">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Buscar Doctor por Nombre:</label>
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-search"></i></span>
                            <input type="text" id="filtro-nombre" class="form-control" placeholder="Escriba un nombre...">
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Filtrar por Tratamiento:</label>
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-tags"></i></span>
                            <input type="text" id="filtro-tratamiento" class="form-control" placeholder="Escriba un tratamiento...">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row" id="directorio-medico-container">
        <?php if (empty($consultorios_agrupados)): ?>
             <div class="col-xs-12"><div class="alert alert-info text-center">No hay doctores disponibles en el directorio en este momento.</div></div>
        <?php else: ?>
            <?php foreach ($consultorios_agrupados as $data): ?>
                <div class="col-md-12">
                    <h2 class="page-header text-primary" style="border-color: #3c8dbc; margin-top: 20px; margin-bottom: 20px;">
                        <i class="fa fa-hospital-o"></i> <?= htmlspecialchars($data['nombre']) ?>
                        <small class="pull-right" style="font-size: 14px; color: #666; margin-top: 5px;">
                            <i class="fa fa-map-marker"></i> <?= htmlspecialchars($data['direccion'] ?? 'Dirección no disponible') ?> | 
                            <i class="fa fa-phone"></i> <?= htmlspecialchars($data['telefono'] ?? 'Teléfono no disponible') ?>
                        </small>
                    </h2>
                </div>
                <?php if (empty($data['doctores'])): ?>
                    <div class="col-md-12"><p class="text-muted" style="margin-left: 15px;">No hay doctores asignados a esta sede.</p></div>
                <?php else: ?>
                    <?php foreach ($data['doctores'] as $doctor): ?>
                        <div class="col-md-6 doctor-card" 
                             data-nombre="<?= strtolower(htmlspecialchars($doctor['nombre_doctor'])) ?>" 
                             data-tratamientos="<?= strtolower(htmlspecialchars($doctor['tratamientos_doctor'] ?? '')) ?>">
                            <div class="box box-widget widget-user shadow-sm">
                                <div class="widget-user-header bg-aqua-active">
                                    <h3 class="widget-user-username"><?= htmlspecialchars($doctor['nombre_doctor']) ?></h3>
                                    <h5 class="widget-user-desc">&nbsp;</h5>
                                </div>
                                <div class="widget-user-image">
                                    <img class="img-circle" 
                                         src="<?= !empty($doctor['foto_doctor']) ? BASE_URL . $doctor['foto_doctor'] : BASE_URL . 'Vistas/img/user-default.png' ?>" 
                                         alt="Foto del Doctor">
                                </div>
                                <div class="box-footer">
                                    <div class="row">
                                        <div class="col-sm-12 border-bottom" style="margin-bottom: 10px;">
                                            <div class="description-block">
                                                <h5 class="description-header text-muted">Tratamientos</h5>
                                                <div class="tratamientos-tags">
                                                    <?= ConsultoriosHelper::mostrarTratamientosComoEtiquetas($doctor['tratamientos_doctor']) ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-12">
                                            <div class="description-block">
                                                <h5 class="description-header text-muted">Horarios de Atención</h5>
                                                <ul class="list-group list-group-unbordered text-center" style="margin-top: 10px;">
                                                    <?= ConsultoriosHelper::formatearHorariosDoctor($doctor['horarios_doctor']) ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<style>
.tratamientos-tags { padding: 5px 10px 15px 10px; text-align: center; line-height: 2; }
.tratamientos-tags .label { margin: 2px; font-size: 13px; font-weight: 500; }
.box-footer .border-bottom { border-bottom: 1px solid #f4f4f4; }
</style>

<?php ob_start(); ?>
<script>
$(document).ready(function() {
    $('[data-toggle="tooltip"]').tooltip();

    function aplicarFiltros() {
        var nombreFiltro = $('#filtro-nombre').val().toLowerCase().trim();
        var tratamientoFiltro = $('#filtro-tratamiento').val().toLowerCase().trim();
        
        $('.doctor-card').each(function() {
            var card = $(this);
            var nombreDoctor = card.data('nombre');
            var tratamientosDoctor = card.data('tratamientos');
            
            var nombreMatch = nombreDoctor.includes(nombreFiltro);
            var tratamientoMatch = tratamientosDoctor.includes(tratamientoFiltro);
            
            if (nombreMatch && tratamientoMatch) {
                card.show(300);
            } else {
                card.hide(300);
            }
        });
    }
    
    $('#filtro-nombre, #filtro-tratamiento').on('keyup', aplicarFiltros);
});
</script>
<?php 
global $scriptDinamico; 
if (!isset($scriptDinamico)) { $scriptDinamico = ''; }
$scriptDinamico .= ob_get_clean(); 
?>