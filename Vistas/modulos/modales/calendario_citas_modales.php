<div class="modal fade" id="modal-detalle-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-info-circle"></i> Detalles de la Cita</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <dl class="dl-horizontal" style="font-size: 15px;">
                            <dt><i class="fa fa-user"></i> Paciente:</dt> <dd id="detalle-paciente"></dd>
                            <dt><i class="fa fa-user-md"></i> Doctor:</dt> <dd id="detalle-doctor"></dd>
                            <dt><i class="fa fa-hospital-o"></i> Sede:</dt> <dd id="detalle-consultorio"></dd>
                            <dt><i class="fa fa-calendar"></i> Fecha:</dt> <dd id="detalle-fecha"></dd>
                            <dt><i class="fa fa-stethoscope"></i> Motivo:</dt> <dd id="detalle-motivo"></dd>
                            <dt><i class="fa fa-shield"></i> Cobertura:</dt> <dd id="detalle-cobertura"></dd>
                            <dt><i class="fa fa-tag"></i> Estado:</dt> <dd id="detalle-estado"></dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-warning btn-flat btn-editar-cita"><i class="fa fa-edit"></i> Editar / Reprogramar</button>
                <button type="button" class="btn btn-danger btn-flat btn-cancelar-cita"><i class="fa fa-trash"></i> Cancelar Cita</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-nueva-cita">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="id_consultorio" value="<?= $id_consultorio_sesion ?>">
                
                <div class="modal-header bg-primary">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Agendar Nueva Cita</h4>
                </div>
                
                <div class="modal-body">
                    <div class="form-group">
                        <label>Doctor:</label>
                        <select name="id_doctor" class="form-control select-doctor" required>
                            <option value="">Seleccione profesional...</option>
                            <?php foreach ($doctores_disponibles as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= $d['apellido']." ".$d['nombre'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Paciente:</label>
                        <select name="id_paciente" class="form-control select2 select-paciente-nueva-cita" style="width:100%" required>
                            <option value="">Buscar paciente...</option>
                            <?php foreach ($pacientes_agenda as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= $p['apellido']." ".$p['nombre']." - DNI: ".$p['numero_documento'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Fecha:</label>
                            <input type="date" name="fecha" class="form-control input-fecha" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Hora Inicio:</label>
                            <select name="hora_inicio" class="form-control select-hora-inicio" required disabled>
                                <option value="">Seleccione fecha...</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Tratamiento / Motivo:</label>
                        <select name="id_tratamiento" class="form-control select-tratamiento" required>
                            <?php foreach ($tratamientos_disponibles as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= $t['nombre'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left btn-flat" data-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary btn-flat" name="crear_cita_secretario"><b>GUARDAR CITA</b></button>
                </div>
            </form>
        </div>
    </div>
</div>