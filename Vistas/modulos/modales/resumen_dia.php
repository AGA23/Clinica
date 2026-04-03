<div class="modal fade" id="modal-resumen-dia" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 8px;">
            <div class="modal-header bg-primary text-white">
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-list"></i> Resumen del Día: <span id="resumen-fecha-titulo"></span></h4>
            </div>
            <div class="modal-body">
                <table class="table table-hover table-striped" id="tabla-resumen-dia">
                    <thead>
                        <tr class="bg-gray">
                            <th>Hora</th>
                            <th>Paciente / DNI</th>
                            <th>Cobertura</th>
                            <th>Tratamiento</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btn-nueva-cita-resumen" class="btn btn-primary"><i class="fa fa-plus"></i> Agendar en este día</button>
            </div>
        </div>
    </div>
</div>