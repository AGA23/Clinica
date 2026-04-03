<section class="content-header">
    <h1>Portal del Paciente</h1>
    <ol class="breadcrumb">
        <li><a href="<?= BASE_URL ?>inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Portal</li>
    </ol>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-8">
            <div class="box box-primary shadow-sm">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-calendar"></i> Próximas Citas</h3>
                </div>
                <div class="box-body">
                    <?php if (empty($proximas_citas)): ?>
                        <div class="alert alert-info">
                            <h4><i class="icon fa fa-info-circle"></i> Sin Citas Pendientes</h4>
                            No tienes citas próximas programadas.
                        </div>
                    <?php else: ?>
                        <?php foreach ($proximas_citas as $cita): ?>
                            <div class="box box-widget widget-user-2" style="margin-bottom: 25px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-radius: 8px; overflow: hidden;">
                                <div class="widget-user-header bg-green" style="padding: 20px;">
                                    <div class="widget-user-image">
                                        <?php 
                                            $fotoDoctor = !empty($cita['foto_doctor']) && file_exists($cita['foto_doctor']) 
                                                          ? BASE_URL . $cita['foto_doctor'] 
                                                          : BASE_URL . 'Vistas/img/user-default.png';
                                        ?>
                                        <img class="img-circle" src="<?= $fotoDoctor ?>" alt="Doctor" style="border: 3px solid #fff; width: 65px; height: 65px; object-fit: cover;">
                                    </div>
                                    <h3 class="widget-user-username" style="font-weight: 700; font-size: 22px; margin-left: 75px;">
                                        Dr(a). <?= htmlspecialchars($cita['nombre_doctor']) ?>
                                    </h3>
                                    <h5 class="widget-user-desc" style="margin-top: 5px; margin-left: 75px; opacity: 0.9; font-size: 15px;">
                                        <i class="fa fa-hospital-o"></i> <?= htmlspecialchars($cita['nombre_consultorio']) ?>
                                    </h5>
                                    
                                    <div style="margin-top: 12px; margin-left: 75px; background: rgba(0,0,0,0.15); padding: 8px 12px; border-radius: 4px; display: inline-block; border-left: 3px solid #f39c12;">
                                        <span style="display: block; font-size: 11px; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; color: #f39c12; margin-bottom: 2px;">
                                            Ubicación del Consultorio:
                                        </span>
                                        <span style="display: block; color: #ffffff; font-size: 14px; font-weight: 500; line-height: 1.2;">
                                            <i class="fa fa-map-marker text-yellow" style="margin-right: 5px;"></i> 
                                            <?= htmlspecialchars($cita['direccion_consultorio'] ?? 'Dirección no disponible') ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="box-footer no-padding">
                                    <ul class="nav nav-stacked">
                                        <li><a style="padding: 12px 15px; cursor:default;"><strong>Fecha y Hora:</strong> <span class="pull-right badge bg-blue" style="font-size: 1.2em; padding: 6px 12px;"><?= date("d/m/Y H:i", strtotime($cita['inicio'])) ?> hs</span></a></li>
                                        <li><a style="padding: 12px 15px; cursor:default;"><strong>Motivo:</strong> <span class="pull-right text-muted" style="font-size: 14px;"><?= htmlspecialchars($cita['motivo']) ?></span></a></li>
                                    </ul>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="text-center" style="margin-top: 20px; padding: 10px;">
                            <a href="<?= BASE_URL ?>citas" class="btn btn-default btn-block btn-lg shadow-sm" style="border: 2px dashed #bbb; font-weight: 600; color: #666;">
                                <i class="fa fa-list-ul"></i> Ver historial completo de citas
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="box box-solid shadow-sm">
                <div class="box-header with-border text-center" style="background-color: #f9f9f9; padding: 20px;">
                    <?php if(!empty($info_clinica['logo_clinica'])): ?>
                        <img src="<?= BASE_URL . htmlspecialchars($info_clinica['logo_clinica']) ?>" style="max-height: 100px; margin-bottom: 15px;" alt="Logo">
                    <?php endif; ?>
                    <h3 class="box-title" style="display: block; width: 100%; font-weight: 700; color: #333;"><?= htmlspecialchars($info_clinica['nombre_clinica']) ?></h3>
                </div>
                <div class="box-body" style="padding: 20px;">
                    <?php if(empty($sedes)): ?>
                        <p class="text-muted text-center">No hay información de sedes disponible.</p>
                    <?php else: ?>
                        <h5 class="text-uppercase text-muted" style="font-size: 0.85em; font-weight: 700; letter-spacing: 1.5px; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px;">Nuestras Sedes</h5>
                        <?php foreach($sedes as $sede): ?>
                            <div style="margin-bottom: 20px; padding: 12px; background-color: #f9f9f9; border-radius: 6px; border-left: 4px solid #3c8dbc;">
                                <strong style="font-size: 15px;"><i class="fa fa-hospital-o text-blue"></i> <?= htmlspecialchars($sede['nombre']) ?></strong>
                                <address style="margin-left: 22px; margin-top: 10px; font-size: 13px; color: #555; line-height: 1.8;">
                                    <i class="fa fa-map-marker text-red"></i> <?= htmlspecialchars($sede['direccion'] ?? '') ?><br>
                                    <i class="fa fa-phone text-green"></i> <?= htmlspecialchars($sede['telefono'] ?? '') ?><br>
                                    <i class="fa fa-envelope-o text-muted"></i> <?= htmlspecialchars($sede['email'] ?? '') ?>
                                </address>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="callout callout-info shadow-sm" style="background-color: #fff !important; border-left: 5px solid #00c0ef !important; color: #444 !important; padding: 20px;">
                <h4 style="color: #0073b7; font-weight: 700;"><i class="fa fa-question-circle"></i> ¿Necesitas ayuda?</h4>
                <p style="font-size: 14px;">Para reprogramar su turno, comuníquese directamente con la sede correspondiente.</p>
            </div>
        </div>
    </div>
</section>