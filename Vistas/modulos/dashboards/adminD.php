<section class="content-header">
    <h1>Panel de Control del Sistema</h1>
    <ol class="breadcrumb"><li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li><li class="active">Admin</li></ol>
</section>
<section class="content">
    <div class="row">
        <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-aqua"><div class="inner"><h3><?= htmlspecialchars($stats['doctores']) ?></h3><p>Doctores</p></div><div class="icon"><i class="fa fa-user-md"></i></div><a href="doctores" class="small-box-footer">Ver más <i class="fa fa-arrow-circle-right"></i></a></div>
        </div>
        <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-green"><div class="inner"><h3><?= htmlspecialchars($stats['pacientes']) ?></h3><p>Pacientes</p></div><div class="icon"><i class="fa fa-users"></i></div><a href="pacientes" class="small-box-footer">Ver más <i class="fa fa-arrow-circle-right"></i></a></div>
        </div>
        <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-yellow"><div class="inner"><h3><?= htmlspecialchars($stats['secretarios']) ?></h3><p>Recepción</p></div><div class="icon"><i class="fa fa-id-card-o"></i></div><a href="secretarios" class="small-box-footer">Ver más <i class="fa fa-arrow-circle-right"></i></a></div>
        </div>
        <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-red"><div class="inner"><h3><?= htmlspecialchars($stats['citas_semana']) ?></h3><p>Citas (7 días)</p></div><div class="icon"><i class="fa fa-calendar-check-o"></i></div><a href="citas-log" class="small-box-footer">Ver historial <i class="fa fa-arrow-circle-right"></i></a></div>
        </div>
    </div>
    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Acciones Principales</h3></div>
        <div class="box-body text-center">
            <a href="doctores" class="btn btn-app"><i class="fa fa-user-md"></i> Doctores</a>
            <a href="pacientes" class="btn btn-app"><i class="fa fa-users"></i> Pacientes</a>
            <a href="secretarios" class="btn btn-app"><i class="fa fa-id-card-o"></i> Recepción</a>
            <a href="consultorios" class="btn btn-app"><i class="fa fa-hospital-o"></i> Consultorios</a>
            <a href="citas-log" class="btn btn-app"><i class="fa fa-history"></i> Historial</a>
        </div>
    </div>
</section>