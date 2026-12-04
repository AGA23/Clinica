<?php
// =============================================================================
//  FIREWALL DEFENSIVO
//  La autorización primaria vive en plantilla.php (router).
//  Esto es solo un assert por si el archivo se incluye desde un contexto
//  no controlado (test, script suelto, include manual).
// =============================================================================
if (($_SESSION['rol'] ?? '') !== 'Administrador') {
    http_response_code(403);
    exit('Acceso denegado');
}

// Instanciación limpia del controlador
$logCitasController = new LogCitasC();
$logs = $logCitasController->VerLogsCitasC();

if (!is_array($logs)) {
    $logs = [];
}
?>

<div class="content-wrapper">
    <section class="content-header">
        <h1>
            Historial de Cambios en Citas
            <small>Registro de auditoría clínica</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="<?= BASE_URL ?>inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
            <li class="active">Historial de Citas</li>
        </ol>
    </section>

    <section class="content">

        <?php if (!empty($_SESSION['audit_error'])): ?>
            <div class="alert alert-warning alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">×</button>
                <i class="fa fa-exclamation-triangle"></i>
                <?= htmlspecialchars($_SESSION['audit_error']) ?>
            </div>
            <?php unset($_SESSION['audit_error']); ?>
        <?php endif; ?>

        <div class="box box-primary shadow-sm">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-lock text-success"></i>
                    Registro inmutable · Ley 26.529
                </h3>
                <div class="box-tools pull-right">
                    <span class="label label-info">
                        <?= count($logs) ?> registros
                    </span>
                </div>
            </div>

            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped table-hover dt-responsive"
                       id="tablaLogsCitas" width="100%">
                    <thead class="bg-gray">
                        <tr>
                            <th style="width: 130px;">Fecha</th>
                            <th style="width: 70px;">Cita</th>
                            <th>Paciente</th>
                            <th>Doctor</th>
                            <th>Consultorio</th>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Campo</th>
                            <th>Motivo</th>
                            <th>Cambio</th>
                            <th style="width: 90px;">Origen</th>
                            <th style="width: 110px;">IP</th>
                            <th style="width: 40px;">🔒</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <?php
                                $paciente = trim(($log['paciente_apellido'] ?? '') . ', ' . ($log['paciente_nombre'] ?? ''), ', ');
                                $doctor   = trim(($log['doctor_apellido']   ?? '') . ', ' . ($log['doctor_nombre']   ?? ''), ', ');
                            ?>
                            <tr>
                                <td data-sort="<?= htmlspecialchars($log['fecha_cambio'] ?? '') ?>">
                                    <?= !empty($log['fecha_cambio'])
                                        ? date('d/m/Y H:i', strtotime($log['fecha_cambio']))
                                        : '—' ?>
                                </td>

                                <td>
                                    <a href="#"
                                       class="ver-traza-cita"
                                       data-id="<?= (int)($log['id_cita'] ?? 0) ?>"
                                       title="Ver traza completa de esta cita">
                                        <strong>#<?= (int)($log['id_cita'] ?? 0) ?></strong>
                                    </a>
                                </td>

                                <td><?= htmlspecialchars($paciente ?: '—') ?></td>
                                <td><?= htmlspecialchars($doctor   ?: '—') ?></td>
                                <td><?= htmlspecialchars($log['consultorio'] ?? '—') ?></td>

                                <td><?= htmlspecialchars($log['usuario_modifico'] ?? 'Sistema') ?></td>

                                <td>
                                    <span class="label label-primary">
                                        <?= htmlspecialchars($log['rol_usuario'] ?? 'N/A') ?>
                                    </span>
                                </td>

                                <td><strong><?= htmlspecialchars($log['campo_modificado'] ?? '—') ?></strong></td>

                                <td>
                                    <em class="text-muted">
                                        <?= htmlspecialchars($log['motivo_cambio'] ?? '—') ?>
                                    </em>
                                </td>

                                <td>
                                    <small class="text-danger"><?= htmlspecialchars($log['valor_anterior'] ?? '—') ?></small>
                                    <i class="fa fa-arrow-right text-muted"></i>
                                    <small class="text-success"><?= htmlspecialchars($log['valor_nuevo'] ?? '—') ?></small>
                                </td>

                                <td>
                                    <?php
                                        $origen = $log['origen'] ?? 'Sistema';
                                        $badge = [
                                            'App'     => '<span class="label label-success">Manual</span>',
                                            'Trigger' => '<span class="label label-warning">Automático</span>',
                                            'Sistema' => '<span class="label label-default">Sistema</span>',
                                        ][$origen] ?? '<span class="label label-default">' . htmlspecialchars($origen) . '</span>';
                                    ?>
                                    <?= $badge ?>
                                </td>

                                <td>
                                    <span class="label label-default">
                                        <?= htmlspecialchars($log['ip_usuario'] ?? 'N/A') ?>
                                    </span>
                                </td>

                                <td class="text-center">
                                    <?php if (!empty($log['hash_fila'])): ?>
                                        <i class="fa fa-lock text-success"
                                           title="Hash verificado: <?= htmlspecialchars($log['hash_fila']) ?>"></i>
                                    <?php else: ?>
                                        <i class="fa fa-unlock text-muted"
                                           title="Registro previo (sin hash)"></i>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>


<!-- =========================================================================
     MODAL: TRAZA COMPLETA DE UNA CITA
     ========================================================================= -->
<div class="modal fade" id="modal-traza-cita" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header bg-primary">
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">
                    <i class="fa fa-history"></i>
                    Traza de auditoría — Cita <span id="traza-id-cita">#</span>
                </h4>
            </div>

            <div class="modal-body">

                <!-- Contexto clínico -->
                <div class="row">
                    <div class="col-md-6">
                        <dl class="dl-horizontal">
                            <dt>Paciente:</dt>
                            <dd id="traza-paciente">—</dd>
                            <dt>Doctor:</dt>
                            <dd id="traza-doctor">—</dd>
                            <dt>Consultorio:</dt>
                            <dd id="traza-consultorio">—</dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="dl-horizontal">
                            <dt>Inicio:</dt>
                            <dd id="traza-inicio">—</dd>
                            <dt>Estado actual:</dt>
                            <dd id="traza-estado">—</dd>
                            <dt>Integridad:</dt>
                            <dd id="traza-integridad">—</dd>
                        </dl>
                    </div>
                </div>

                <hr>

                <!-- Timeline de cambios -->
                <h4><i class="fa fa-list-alt"></i> Cambios registrados</h4>
                <div id="traza-timeline">
                    <!-- Se llena por JS -->
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-warning" id="btn-verificar-integridad">
                    <i class="fa fa-shield"></i> Verificar integridad
                </button>
            </div>

        </div>
    </div>
</div>


<!-- =========================================================================
     CSS PROPIO DE LA VISTA
     Ajustes menores del timeline dentro del modal
     ========================================================================= -->
<style>
    /* Timeline dentro del modal */
    #traza-timeline .timeline {
        margin: 0;
        padding: 0;
    }
    #traza-timeline .timeline > li {
        margin-right: 0;
    }
    #traza-timeline .timeline > li > .timeline-item {
        margin-left: 60px;
    }
    #traza-timeline .timeline > li > .fa {
        font-size: 14px;
        padding-top: 3px;
    }

    /* Badge de integridad */
    #traza-integridad .label {
        font-size: 12px;
    }

    /* Fila de la tabla: link del ID de cita */
    .ver-traza-cita {
        color: #3c8dbc;
        text-decoration: none;
    }
    .ver-traza-cita:hover {
        color: #23527c;
        text-decoration: underline;
    }
</style>