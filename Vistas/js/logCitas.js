
$(document).ready(function () {

    // =========================================================================
    // 0. HELPERS
    // =========================================================================

    /**
     * Escapa HTML para prevenir XSS en datos dinámicos.
     * @param {*} str
     * @returns {string}
     */
    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /**
     * Convierte fecha SQL (YYYY-MM-DD HH:mm:ss) a formato local es-AR.
     * @param {string} fechaSQL
     * @returns {string}
     */
    function formatearFecha(fechaSQL) {
        if (!fechaSQL) return '—';
        // Reemplaza el espacio por T para parseo consistente
        var iso = fechaSQL.replace(' ', 'T');
        var d = new Date(iso);
        if (isNaN(d.getTime())) return fechaSQL;
        return d.toLocaleString('es-AR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    // =========================================================================
    // 1. DATATABLE
    // =========================================================================
    $('#tablaLogsCitas').DataTable({
        "language": {
            "url": BASE_URL + "Vistas/plugins/datatables/Spanish.json"
        },
        "responsive": true,
        "autoWidth": false,
        "order": [[0, "desc"]],
        "pageLength": 25
    });

    // =========================================================================
    // 2. MODAL DE TRAZA
    // =========================================================================

    var $modal = $('#modal-traza-cita');

    /**
     * Abre el modal y carga la traza de la cita.
     */
    function abrirModalTraza(idCita) {
        if (!idCita) return;

        // Reset visual
        $modal.find('#traza-id-cita').text('#' + idCita);
        $modal.find('#traza-paciente, #traza-doctor, #traza-consultorio, ' +
                    '#traza-inicio, #traza-estado, #traza-integridad').text('—');
        $modal.find('#traza-timeline').html(
            '<p class="text-center text-muted">' +
            '<i class="fa fa-spinner fa-spin"></i> Cargando traza...</p>'
        );

        $modal.modal('show');

        $.post(BASE_URL + 'ajax/logCitasA.php', {
            action: 'obtenerTrazaCita',
            id_cita: idCita
        })
        .done(function (resp) {
            resp = normalizarRespuesta(resp);

            if (!resp.success) {
                $modal.find('#traza-timeline').html(
                    '<p class="text-danger">' + esc(resp.message || 'Error al cargar') + '</p>'
                );
                return;
            }

            pintarContexto(resp.contexto);
            pintarTimeline(resp.traza);
        })
        .fail(function () {
            $modal.find('#traza-timeline').html(
                '<p class="text-danger">Error de conexión al cargar la traza.</p>'
            );
        });
    }

    /**
     * Pinta el bloque de contexto clínico.
     */
    function pintarContexto(ctx) {
        if (!ctx) return;
        $modal.find('#traza-paciente').text(ctx.paciente    || '—');
        $modal.find('#traza-doctor').text(ctx.doctor        || '—');
        $modal.find('#traza-consultorio').text(ctx.consultorio || '—');
        $modal.find('#traza-inicio').text(formatearFecha(ctx.cita_inicio));
        $modal.find('#traza-estado').text(ctx.cita_estado   || '—');
    }

    /**
     * Pinta el timeline de cambios.
     */
    function pintarTimeline(traza) {
        traza = traza || [];
        if (!traza.length) {
            $modal.find('#traza-timeline').html(
                '<p class="text-muted">No hay cambios registrados para esta cita.</p>'
            );
            return;
        }

        var html = '<ul class="timeline">';

        traza.forEach(function (t) {
            var fecha       = formatearFecha(t.fecha_cambio);
            var badgeOrigen = badgeDeOrigen(t.origen);
            var iconoHash   = iconoDeIntegridad(t.hash_fila);

            html +=
                '<li>' +
                    '<i class="fa fa-circle bg-blue"></i>' +
                    '<div class="timeline-item">' +
                        '<span class="time"><i class="fa fa-clock-o"></i> ' + esc(fecha) + '</span>' +
                        '<h3 class="timeline-header">' +
                            '<strong>' + esc(t.usuario_modifico || 'Sistema') + '</strong> ' +
                            '<span class="label label-primary">' + esc(t.rol_usuario || 'N/A') + '</span> ' +
                            badgeOrigen + ' ' + iconoHash +
                        '</h3>' +
                        '<div class="timeline-body">' +
                            '<p><strong>Campo:</strong> ' + esc(t.campo_modificado || '—') + '</p>' +
                            (t.motivo_cambio
                                ? '<p><em>' + esc(t.motivo_cambio) + '</em></p>'
                                : '') +
                            '<p>' +
                                '<span class="text-danger">' + esc(t.valor_anterior || '—') + '</span>' +
                                ' <i class="fa fa-arrow-right"></i> ' +
                                '<span class="text-success">' + esc(t.valor_nuevo || '—') + '</span>' +
                            '</p>' +
                            '<p class="text-muted"><small>' +
                                'IP: ' + esc(t.ip_usuario || 'N/A') +
                                ' · Sesión: ' + esc(t.id_sesion || 'N/A') +
                            '</small></p>' +
                        '</div>' +
                    '</div>' +
                '</li>';
        });

        html += '</ul>';
        $modal.find('#traza-timeline').html(html);
    }

    /**
     * Devuelve el badge HTML según el origen del cambio.
     */
    function badgeDeOrigen(origen) {
        var mapa = {
            'App':     '<span class="label label-success">Manual</span>',
            'Trigger': '<span class="label label-warning">Automático</span>',
            'Sistema': '<span class="label label-default">Sistema</span>'
        };
        return mapa[origen] || '<span class="label label-default">' + esc(origen || '—') + '</span>';
    }

    /**
     * Devuelve el ícono de integridad según la presencia del hash.
     */
    function iconoDeIntegridad(hash) {
        return hash
            ? '<i class="fa fa-lock text-success" title="' + esc(hash) + '"></i>'
            : '<i class="fa fa-unlock text-muted" title="Sin hash"></i>';
    }

    // =========================================================================
    // 3. BOTÓN "VERIFICAR INTEGRIDAD"
    // =========================================================================

    $(document).on('click', '#btn-verificar-integridad', function () {
        var idCitaTexto = $modal.find('#traza-id-cita').text();
        var idCita = parseInt(idCitaTexto.replace('#', ''), 10);
        if (!idCita) return;

        var $btn = $(this);
        $btn.prop('disabled', true)
            .html('<i class="fa fa-spinner fa-spin"></i> Verificando...');

        $.post(BASE_URL + 'ajax/logCitasA.php', {
            action: 'verificarIntegridad',
            id_cita: idCita
        })
        .done(function (resp) {
            resp = normalizarRespuesta(resp);

            if (!resp.success) {
                $modal.find('#traza-integridad')
                    .html('<span class="label label-danger">Error de verificación</span>');
                return;
            }

            var d = resp.data || {};
            if (d.ok) {
                $modal.find('#traza-integridad').html(
                    '<span class="label label-success">' +
                    '<i class="fa fa-shield"></i> Íntegra (' + (d.total || 0) + ' registros)' +
                    '</span>'
                );
            } else {
                $modal.find('#traza-integridad').html(
                    '<span class="label label-danger">' +
                    '<i class="fa fa-exclamation-triangle"></i> Alterada (' +
                    ((d.alterados || []).length) + ' registros)' +
                    '</span>'
                );
                alert('⚠️ Se detectó manipulación en los registros: ' +
                      (d.alterados || []).join(', '));
            }
        })
        .fail(function () {
            $modal.find('#traza-integridad')
                .html('<span class="label label-danger">Error de conexión</span>');
        })
        .always(function () {
            $btn.prop('disabled', false)
                .html('<i class="fa fa-shield"></i> Verificar integridad');
        });
    });

    // =========================================================================
    // 4. DELEGACIÓN DE EVENTOS
    // =========================================================================

    // Click en el ID de cita → abrir modal
    $(document).on('click', '.ver-traza-cita', function (e) {
        e.preventDefault();
        var idCita = parseInt($(this).data('id'), 10);
        abrirModalTraza(idCita);
    });

    // =========================================================================
    // 5. HELPERS DE RESPUESTA
    // =========================================================================

    /**
     * Normaliza la respuesta AJAX (a veces viene como string JSON).
     */
    function normalizarRespuesta(resp) {
        if (typeof resp === 'string') {
            try { return JSON.parse(resp); }
            catch (e) { return { success: false, message: 'Respuesta inválida' }; }
        }
        return resp || { success: false };
    }

});