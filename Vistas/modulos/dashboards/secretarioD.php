<section class="content-header">
    <h1>Panel de Recepción<small>Centro de Operaciones</small></h1>
    <ol class="breadcrumb"><li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li><li class="active">Recepción</li></ol>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-7">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Agenda del Día</h3></div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover">
                        <thead><tr><th>Hora</th><th>Paciente / Evento</th><th>Doctor</th><th>Estado / Motivo</th></tr></thead>
                        <tbody>
                            <?php if (empty($datos['agenda_dia'])): ?>
                                <tr><td colspan="4" class="text-center">No hay actividad programada para hoy.</td></tr>
                            <?php else: ?>
                                <?php foreach($datos['agenda_dia'] as $evento): ?>
                                    <?php if (isset($evento['nyaP']) && $evento['nyaP'] === 'BLOQUEADO'): ?>
                                        <tr class="danger">
                                            <td><?= date("H:i A", strtotime($evento['inicio'])) ?></td>
                                            <td><strong><i class="fa fa-lock"></i> BLOQUEADO</strong></td>
                                            <td>Dr(a). <?= htmlspecialchars($evento['doctor']) ?></td>
                                            <td><span class="label label-danger"><?= htmlspecialchars($evento['motivo']) ?></span></td>
                                        </tr>
                                    <?php else: ?>
                                        <?php $clase = $clasesEstado[$evento['estado']] ?? 'default'; ?>
                                        <tr>
                                            <td><?= date("H:i A", strtotime($evento['inicio'])) ?></td>
                                            <td><?= htmlspecialchars($evento['nyaP']) ?></td>
                                            <td>Dr(a). <?= htmlspecialchars($evento['doctor']) ?></td>
                                            <td><span class="label label-<?= $clase ?>"><?= htmlspecialchars($evento['estado']) ?></span></td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="row">
                <div class="col-sm-6 col-xs-12"><div class="info-box"><span class="info-box-icon bg-aqua"><i class="fa fa-calendar"></i></span><div class="info-box-content"><span class="info-box-text">Citas Hoy</span><span class="info-box-number"><?= $datos['citas_hoy'] ?></span></div></div></div>
                <div class="col-sm-6 col-xs-12"><div class="info-box"><span class="info-box-icon bg-yellow"><i class="fa fa-phone"></i></span><div class="info-box-content"><span class="info-box-text">Futuras</span><span class="info-box-number"><?= $datos['citas_pendientes'] ?></span></div></div></div>
            </div>
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Acciones Principales</h3></div>
                <div class="box-body text-center">
                    <a href="calendario-citas" class="btn btn-app"><i class="fa fa-calendar-plus-o"></i> Agendar Cita</a>
                    <a href="pacientes" class="btn btn-app"><i class="fa fa-user-plus"></i> Gestionar Pacientes</a>
                </div>
            </div>
        </div>
    </div>
</section>