<section class="content-header"><h1>Dashboard<small>Panel de Control</small></h1></section>
<section class="content">
    <div class="row">
        <div class="col-lg-4 col-xs-6"><div class="small-box bg-aqua"><div class="inner"><h3><?= $datos['citas_hoy'] ?></h3><p>Citas para Hoy</p></div><div class="icon"><i class="fa fa-calendar-check-o"></i></div></div></div>
        <div class="col-lg-4 col-xs-6"><div class="small-box bg-green"><div class="inner"><h3><?= $datos['citas_proximas'] ?></h3><p>Próximas Citas</p></div><div class="icon"><i class="fa fa-calendar-plus-o"></i></div></div></div>
        <div class="col-lg-4 col-xs-6"><div class="small-box bg-yellow"><div class="inner"><h3><?= $datos['pacientes_atendidos'] ?></h3><p>Pacientes Históricos</p></div><div class="icon"><i class="fa fa-users"></i></div></div></div>
    </div>
    <div class="row">
        <div class="col-md-7">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Panel de Acción Principal</h3></div>
                <div class="box-body">
                    <?php if ($siguiente_evento): ?>
                        <?php if ($siguiente_evento['nyaP'] === 'BLOQUEADO'): ?>
                            <p><strong>Próximo Evento:</strong> <span class="text-danger">HORARIO BLOQUEADO</span> a las <?= date("H:i A", strtotime($siguiente_evento['inicio'])) ?></p>
                            <p><strong>Motivo:</strong> <?= htmlspecialchars($siguiente_evento['motivo']) ?></p>
                            <button class="btn btn-lg btn-danger btn-block btn-desbloquear-horario" data-id-cita="<?= $siguiente_evento['id'] ?>"><i class="fa fa-unlock"></i> Desbloquear Horario</button>
                        <?php else: ?>
                            <p><strong>Siguiente Consulta:</strong> <?= htmlspecialchars($siguiente_evento['nyaP']) ?> a las <?= date("H:i A", strtotime($siguiente_evento['inicio'])) ?></p>
                            <button class="btn btn-lg btn-success btn-block btnFinalizarCita" data-toggle="modal" data-target="#modalFinalizarCita" data-id-cita="<?= $siguiente_evento['id'] ?>" data-motivo="<?= htmlspecialchars($siguiente_evento['motivo']) ?>"><i class="fa fa-play-circle"></i> Iniciar y Finalizar</button>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-muted">No tiene más eventos programados para hoy.</p>
                    <?php endif; ?>
                    <hr>
                    <button class="btn btn-warning pull-right" data-toggle="modal" data-target="#modalBloquearHorario"><i class="fa fa-lock"></i> Planificar Bloqueo</button>
                </div>
            </div>
            <div class="box box-danger" style="margin-top: 20px;">
                <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-lock"></i> Mis Horarios Bloqueados (Futuros)</h3></div>
                <div class="box-body no-padding">
                    <table class="table table-condensed">
                        <thead><tr><th>Fecha y Hora</th><th>Motivo</th><th style="width: 40px">Acción</th></tr></thead>
                        <tbody>
                            <?php if (empty($datos['bloqueos_futuros'])): ?>
                                <tr><td colspan="3" class="text-center text-muted">No hay bloqueos planificados.</td></tr>
                            <?php else: ?>
                                <?php foreach ($datos['bloqueos_futuros'] as $bloqueo): ?>
                                    <tr>
                                        <td><span class="label label-danger"><?= date("d/m/Y H:i", strtotime($bloqueo['inicio'])) ?></span></td>
                                        <td><?= htmlspecialchars($bloqueo['motivo']) ?></td>
                                        <td><button class="btn btn-xs btn-default btn-desbloquear-horario" data-id-cita="<?= $bloqueo['id'] ?>" title="Eliminar"><i class="fa fa-unlock"></i></button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="box box-danger"><div class="box-header with-border"><h3 class="box-title"><i class="fa fa-bell"></i> Alertas</h3></div><div class="box-body"><div class="alert alert-info" style="margin-bottom:0;">No hay alertas.</div></div></div>
            <div class="box box-success" style="margin-top: 20px;"><div class="box-header with-border"><h3 class="box-title">Actividad (Últimos 6 Meses)</h3></div><div class="box-body"><div class="chart"><canvas id="barChart" style="height:230px"></canvas></div></div></div>
        </div>
    </div>
</section>

<div class="modal fade" id="modalBloquearHorario">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="">
                <div class="modal-header bg-yellow"><h4 class="modal-title">Planificar Bloqueo de Horario</h4></div>
                <div class="modal-body">
                    <input type="hidden" name="accion" value="bloquear_horario">
                    
                    <!-- CAMBIO: Añadido selector de consultorio -->
                    <div class="form-group">
                        <label>Seleccione el Consultorio</label>
                        <select name="id_consultorio_bloqueo" class="form-control" required>
                            <option value="">-- Elegir consultorio --</option>
                            <?php foreach($consultorios_asignados as $consultorio): ?>
                                <option value="<?= $consultorio['id_consultorio'] ?>"><?= htmlspecialchars($consultorio['nombre_consultorio']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-- FIN DEL CAMBIO -->

                    <div class="form-group">
                        <label>Seleccione el Día</label>
                        <select name="bloqueo_fecha" class="form-control" required>
                            <?php foreach($opciones_fecha as $fecha): ?>
                                <option value="<?= $fecha['valor'] ?>"><?= $fecha['texto'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-xs-6"><div class="form-group"><label>Hora Inicio</label><input type="time" name="bloqueo_inicio" class="form-control" required></div></div>
                        <div class="col-xs-6"><div class="form-group"><label>Hora Fin</label><input type="time" name="bloqueo_fin" class="form-control" required></div></div>
                    </div>
                    <div class="form-group"><label>Motivo</label><input type="text" name="bloqueo_motivo" class="form-control" placeholder="Ej: Conferencia..." required></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-warning">Confirmar</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalFinalizarCita">
    <div class="modal-dialog modal-lg" role="document">
        <form method="post" action="citas_doctor">
            <div class="modal-content">
                <div class="modal-header bg-green"><h4 class="modal-title">Finalizar Cita</h4></div>
                <div class="modal-body">
                    <input type="hidden" name="id_cita_finalizar" id="id_cita_finalizar">
                    <div class="form-group"><label>Motivo Final</label><input type="text" class="form-control" name="motivo" id="motivo_finalizar" required></div>
                    <div class="form-group"><label>Diagnóstico / Observaciones</label><textarea class="form-control" name="observaciones" id="observaciones_finalizar" rows="3" required></textarea></div>
                    <div class="form-group"><label>Peso (kg)</label><input type="number" step="0.1" class="form-control" name="peso" id="peso_finalizar" min="1" max="500"></div>
                    <div class="form-group"><label>Presión Arterial</label><input type="text" class="form-control" name="presion_arterial" placeholder="Sistólica/Diastólica"></div>
                    <hr><h5>Receta Médica</h5>
                    <div class="form-group">
                        <select class="form-control" name="medicamentos[]" id="medicamentos" multiple style="width: 100%;">
                            <?php foreach ($presentaciones_agrupadas as $farmaco => $presentaciones): ?>
                                <optgroup label="<?= htmlspecialchars($farmaco) ?>">
                                    <?php foreach ($presentaciones as $pres): ?>
                                        <option value="<?= $pres['id'] ?>"><?= htmlspecialchars($pres['presentacion']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <hr><h5>Tratamientos Aplicados</h5>
                    <div class="form-group">
                        <select class="form-control" name="tratamientos[]" id="tratamientos" multiple style="width: 100%;">
                            <?php foreach ($tratamientos_disponibles as $trat): ?>
                                <option value="<?= $trat['id'] ?>"><?= htmlspecialchars($trat['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" name="guardar_finalizacion" class="btn btn-success">Guardar</button></div>
            </div>
        </form>
    </div>
</div>


<?php ob_start(); ?>
<script>
$(function () { 
    var AjaxUrl = BASE_URL + 'Ajax/citasA.php'; 
    
    
    // --- BLINDAJE: Solo dibujamos el gráfico si la librería existe ---
    if (typeof Chart !== 'undefined') {
        var labelsGrafico = <?= json_encode(!empty($meses_grafico) ? $meses_grafico : []) ?>;
        var datosGrafico = <?= json_encode(!empty($totales_grafico) ? $totales_grafico : []) ?>;
        
        if ($('#barChart').length > 0) {
            var barChartCanvas = $('#barChart').get(0).getContext('2d'); 
            new Chart(barChartCanvas, { 
                type:'bar', 
                data:{ labels: labelsGrafico, datasets: [{ label:'Citas', backgroundColor:'rgba(60,148,188,0.9)', data: datosGrafico }] }, 
                options:{ responsive:true, maintainAspectRatio:false, scales:{ yAxes:[{ticks:{beginAtZero:true, callback:function(v){if(v%1===0)return v;}}}]}}
            }); 
        }
    } else {
        console.warn("⚠️ Chart.js no está cargado. El gráfico se omitió, pero los botones funcionarán.");
    }
    // -----------------------------------------------------------------
    
    $('.btnFinalizarCita').on('click', function(e){
        e.preventDefault();
        $('#id_cita_finalizar').val($(this).data('id-cita'));
        $('#motivo_finalizar').val($(this).data('motivo'));
    });

    $('body').on('click', '.btn-desbloquear-horario', function(e) {
        e.preventDefault();
        var idCitaBloqueo = $(this).data('id-cita');
        
        Swal.fire({
            title: '¿Eliminar este Bloqueo?', 
            text: "El horario volverá a estar disponible.", 
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonText: 'Sí, eliminar', 
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(AjaxUrl, { action: 'eliminarBloqueo', id_cita: idCitaBloqueo })
                .done(function(r) {
                    if (r.success) { 
                        Swal.fire('¡Eliminado!', '', 'success').then(() => { location.reload(); }); 
                    } else { 
                        Swal.fire('Error', r.error || 'No se pudo eliminar.', 'error'); 
                    }
                }).fail(function(jqXHR) { 
                    Swal.fire('Error', 'Error de red. Revisa la consola.', 'error'); 
                });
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