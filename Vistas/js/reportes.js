

// ==================== INICIALIZACIÓN ====================
document.addEventListener("DOMContentLoaded", function () {
    asignarEventosDeLaCaja();
});

// Exposición al iframe (los gráficos llaman a estas funciones desde window.parent)
window.abrirTratamientosConsultorio = abrirTratamientosConsultorio;

// ==================== UTILIDADES ====================

function obtenerFechaDesde() {
    return document.querySelector('input[name="fecha_desde"]')?.value || '';
}

function obtenerFechaHasta() {
    return document.querySelector('input[name="fecha_hasta"]')?.value || '';
}

function obtenerIdConsultorio() {
    return document.querySelector('select[name="id_consultorio"]')?.value || '';
}

/** Devuelve el CSRF token si la app lo expone en <meta name="csrf-token">. */
function obtenerCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

/** Escapa caracteres especiales en HTML. */
function escapeHTML(text) {
    if (text === null || text === undefined) return '';
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
}

/**
 * Ejecuta un POST al endpoint de reportes y devuelve el JSON.
 * Adjunta CSRF automáticamente si la app lo expone.
 */
function fetchJSON(action, extraParams = {}) {
    const body = new URLSearchParams({
        action,
        fecha_desde: obtenerFechaDesde(),
        fecha_hasta: obtenerFechaHasta(),
        id_consultorio: obtenerIdConsultorio(),
        ...extraParams,
    });

    const csrf = obtenerCsrfToken();
    if (csrf) body.append('csrf_token', csrf);

    return fetch('Ajax/reportesA.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString(),
    }).then(res => res.json());
}

// ==================== MODALES - RANKINGS ====================

/**
 * Abre modal con ranking completo (doctores o pacientes).
 * @param {string} tipo - 'doctores' o 'pacientes'
 */
function abrirRankingCompleto(tipo) {
    const modalId = tipo === 'doctores' ? '#modalRankingDoctores' : '#modalRankingPacientes';
    const bodyId  = tipo === 'doctores' ? '#bodyRankingDoctores' : '#bodyRankingPacientes';

    if (tipo === 'pacientes') {
        $('#modalRankingPacientes .modal-title').html('<i class="fa fa-users"></i> Ranking Completo de Pacientes');
    }

    bootstrap.Modal.getOrCreateInstance(document.querySelector(modalId)).show();
    cargarRankingCompleto(tipo, bodyId);
}

function cargarRankingCompleto(tipo, bodyId) {
    const action = tipo === 'doctores' ? 'obtenerRankingDoctores' : 'obtenerRankingPacientes';

    $(bodyId).html('<div class="text-center" style="padding:40px;"><div class="loading"></div><p style="margin-top: 15px; color: var(--muted);">Cargando datos...</p></div>');

    fetchJSON(action)
        .then(res => {
            if (!res.success) {
                $(bodyId).html(`<div class="alert alert-danger">${escapeHTML(res.error || 'Error desconocido')}</div>`);
                return;
            }
            let html = '<div style="max-height: 600px; overflow-y: auto;">';
            html += tipo === 'doctores'
                ? construirHTMLRankingDoctores(res.data || [])
                : construirHTMLRankingPacientes(res.data || []);
            html += '</div>';
            $(bodyId).html(html);
        })
        .catch(err => {
            console.error('Error:', err);
            $(bodyId).html('<div class="alert alert-danger">Error al cargar los datos</div>');
        });
}

function construirHTMLRankingDoctores(data) {
    if (!data.length) {
        return '<div class="empty-state"><i class="fa fa-inbox"></i><p>No hay doctores con actividad</p></div>';
    }
    return data.map((d, i) => `
        <div class="rank-item top${Math.min(i + 1, 3)}" style="margin-bottom: 15px; cursor: pointer;" onclick="abrirPerfilDoctor(${Number(d.id)}, '${obtenerFechaDesde()}', '${obtenerFechaHasta()}')">
            <div class="rank-header">
                <span>
                    <i class="fa fa-medal" style="margin-right: 8px; color: ${i === 0 ? '#ffc107' : (i === 1 ? '#c0c0c0' : '#cd7f32')}"></i>
                    <strong>${i + 1}. ${escapeHTML(d.doctor)}</strong>
                </span>
                <span class="rank-value">${parseFloat(d.eficiencia).toFixed(1)}%</span>
            </div>
            <div style="margin-top: 8px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; font-size: 12px; color: var(--muted);">
                <div>Ocupados: ${Number(d.minutos_ocupados) || 0} min</div>
                <div>⏸️ Cancelados: ${Number(d.minutos_cancelados) || 0} min</div>
                <div>Disponibles: ${Number(d.minutos_disponibles) || 0} min</div>
            </div>
        </div>
    `).join('');
}

function construirHTMLRankingPacientes(data) {
    if (!data.length) {
        return '<div class="empty-state"><i class="fa fa-inbox"></i><p>No hay pacientes con actividad</p></div>';
    }
    return data.map((p) => `
        <div class="rank-item" style="margin-bottom: 15px; cursor: pointer;" onclick="abrirPerfilPaciente(${Number(p.id)}, '${obtenerFechaDesde()}', '${obtenerFechaHasta()}')">
            <div class="rank-header">
                <span>
                    <i class="fa fa-user-circle" style="margin-right: 8px;"></i>
                    <strong>${escapeHTML(p.nombre)} ${escapeHTML(p.apellido)}</strong>
                </span>
                <span class="rank-value">${Number(p.total_citas) || 0} citas</span>
            </div>
            <div style="margin-top: 8px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; font-size: 12px; color: var(--muted);">
                <div>Total: ${Number(p.total_citas) || 0}</div>
                <div>Completadas: ${Number(p.completadas) || 0}</div>
                <div>Canceladas: ${Number(p.canceladas) || 0}</div>
                <div>Ausentes: ${Number(p.ausentes) || 0}</div>
            </div>
            <small style="color: var(--acento); margin-top: 5px; display: block;">
                ${escapeHTML(p.numero_documento || 'N/A')} • ${escapeHTML(p.cobertura || 'Sin cobertura')}
            </small>
        </div>
    `).join('');
}

// ==================== MODALES - PERFILES ====================

function abrirPerfilDoctor(idDoctor, desde, hasta) {
    bootstrap.Modal.getOrCreateInstance(document.querySelector('#modalPerfilDoctor')).show();
    $('#bodyPerfilDoctor').html('<div class="text-center" style="padding: 40px;"><div class="loading"></div><p style="margin-top: 15px; color: var(--muted);">Cargando perfil...</p></div>');

    fetchJSON('obtenerPerfilDoctor', { id_doctor: idDoctor })
        .then(res => {
            if (!res.success) {
                $('#bodyPerfilDoctor').html(`<div class="alert alert-danger">${escapeHTML(res.error || 'Error desconocido')}</div>`);
                return;
            }
            $('#bodyPerfilDoctor').html(construirHTMLPerfilDoctor(res.data));
        })
        .catch(err => {
            console.error('Error:', err);
            $('#bodyPerfilDoctor').html('<div class="alert alert-danger">Error al cargar el perfil</div>');
        });
}

function construirHTMLPerfilDoctor(data) {
    const d = data.doctor || {};
    const stats = data.estadisticas || {};
    const tratamientos = data.tratamientos_frecuentes || [];
    const foto = (d.foto && d.foto.trim() !== '')
        ? d.foto
        : 'Vistas/img/usuarios/default/anonymous.png';

    return `
        <div class="profile-header">
            <img src="${escapeHTML(foto)}" class="profile-avatar" alt="Foto Doctor" onerror="this.src='Vistas/img/usuarios/default/anonymous.png'">
            <div class="profile-info">
                <h3>${escapeHTML(d.nombre)} ${escapeHTML(d.apellido)}</h3>
                <p>‍⚕️ ${escapeHTML(d.consultorio || 'Sin consultorio')}</p>
                <p>${escapeHTML(d.email || 'N/A')}</p>
                <p>Matrícula: ${escapeHTML(d.matricula_nacional || 'N/A')}</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><div class="label">Total de Citas</div><div class="value">${Number(stats.total_citas) || 0}</div></div>
            <div class="stat-card"><div class="label">Completadas</div><div class="value" style="color: var(--exito);">${Number(stats.completadas) || 0}</div></div>
            <div class="stat-card"><div class="label">Canceladas</div><div class="value" style="color: var(--error);">${Number(stats.canceladas) || 0}</div></div>
            <div class="stat-card"><div class="label">Ausentes</div><div class="value" style="color: var(--alerta);">${Number(stats.ausentes) || 0}</div></div>
            <div class="stat-card"><div class="label">Pacientes Atendidos</div><div class="value">${Number(stats.pacientes_atendidos) || 0}</div></div>
            <div class="stat-card"><div class="label">Asistencia</div><div class="value" style="color: var(--acento);">${Number(stats.tasa_asistencia) || 0}%</div></div>
        </div>

        <hr>
        <h4><i class="fa fa-pills"></i> Tratamientos Frecuentes</h4>
        ${tratamientos.length > 0
            ? `<div style="margin-top: 10px;">
                ${tratamientos.map((t, i) => `<span class="treatment-badge">${i + 1}. ${escapeHTML(t.nombre)} (${Number(t.frecuencia) || 0})</span>`).join('')}
               </div>`
            : '<p class="text-muted">Sin tratamientos registrados</p>'}
    `;
}

function abrirPerfilPaciente(idPaciente, desde, hasta) {
    bootstrap.Modal.getOrCreateInstance(document.querySelector('#modalPerfilPaciente')).show();
    $('#bodyPerfilPaciente').html('<div class="text-center" style="padding: 40px;"><div class="loading"></div><p style="margin-top: 15px; color: var(--muted);">Cargando perfil...</p></div>');

    // La acción usa nombres distintos: id_paciente/desde/hasta
    const params = new URLSearchParams({
        action: 'obtener_perfil_paciente',
        id_paciente: idPaciente,
        desde,
        hasta,
    });
    const csrf = obtenerCsrfToken();
    if (csrf) params.append('csrf_token', csrf);

    fetch('Ajax/reportesA.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString(),
    })
        .then(res => res.json())
        .then(res => {
            if (!res.success) {
                $('#bodyPerfilPaciente').html(`<div class="alert alert-danger">${escapeHTML(res.error || 'Error desconocido')}</div>`);
                return;
            }
            $('#bodyPerfilPaciente').html(construirHTMLPerfilPaciente(res.datos || {}));
        })
        .catch(err => {
            console.error('Error:', err);
            $('#bodyPerfilPaciente').html('<div class="alert alert-danger">Error al cargar el perfil</div>');
        });
}

function construirHTMLPerfilPaciente(datos) {
    const paciente = datos.paciente || {};
    const stats = datos.estadisticas || {};
    const citas = datos.citas || [];
    const foto = (paciente.foto && paciente.foto.trim() !== '')
        ? paciente.foto
        : 'Vistas/img/usuarios/default/anonymous.png';

    const badgePorEstado = (estado) => {
        switch (estado) {
            case 'Completada': return 'success';
            case 'Cancelada':  return 'danger';
            default:           return 'warning';
        }
    };

    return `
        <div class="profile-header">
            <img src="${escapeHTML(foto)}" class="profile-avatar" alt="Foto Paciente" onerror="this.src='Vistas/img/usuarios/default/anonymous.png'">
            <div class="profile-info">
                <h3>${escapeHTML(paciente.nombre)} ${escapeHTML(paciente.apellido)}</h3>
                <p>Documento: ${escapeHTML(paciente.numero_documento || 'N/A')}</p>
                <p>Email: ${escapeHTML(paciente.email || 'N/A')}</p>
                <p>Teléfono: ${escapeHTML(paciente.telefono || 'N/A')}</p>
                <p>Cobertura: ${escapeHTML(paciente.cobertura || 'Sin cobertura')}</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><div class="label">Total de Citas</div><div class="value">${Number(stats.total_citas) || 0}</div></div>
            <div class="stat-card"><div class="label">Completadas</div><div class="value" style="color: var(--exito);">${Number(stats.completadas) || 0}</div></div>
            <div class="stat-card"><div class="label">Canceladas</div><div class="value" style="color: var(--error);">${Number(stats.canceladas) || 0}</div></div>
            <div class="stat-card"><div class="label">Ausentes</div><div class="value" style="color: var(--alerta);">${Number(stats.ausentes) || 0}</div></div>
            <div class="stat-card"><div class="label">Asistencia</div><div class="value" style="color: var(--acento);">${Number(stats.tasa_asistencia) || 0}%</div></div>
        </div>

        <hr>
        <h4><i class="fa fa-calendar"></i> Citas en el Período (${citas.length})</h4>
        <div style="max-height: 400px; overflow-y: auto;">
            ${citas.length > 0
                ? citas.map(c => `
                    <div class="cita-item ${(c.estado || '').toLowerCase()}">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong>${new Date(String(c.inicio).replace(/-/g, '/')).toLocaleDateString('es-AR')}</strong><br>
                                <small style="color: var(--muted);">‍⚕️ ${escapeHTML(c.doctor || 'Sin doctor')} | ${escapeHTML(c.consultorio || 'Sin consultorio')}</small>
                            </div>
                            <span class="badge badge-${badgePorEstado(c.estado)}">${escapeHTML(c.estado || '')}</span>
                        </div>
                        ${c.tratamientos ? `<small style="display: block; margin-top: 5px; color: var(--acento);">${escapeHTML(c.tratamientos)}</small>` : ''}
                    </div>
                `).join('')
                : '<p class="text-muted">Sin citas en el período</p>'}
        </div>
    `;
}

// ==================== MODAL - TRATAMIENTOS ====================

/**
 * Abre modal con tratamientos por consultorio.
 * Llamado desde el iframe de eficiencia por consultorio.
 *
 * Nota: el endpoint actual filtra por el filtro global de consultorio,
 * no por el `nombreConsultorio` que se recibe. Se mantiene la firma por
 * compatibilidad con el iframe.
 */
function abrirTratamientosConsultorio(nombreConsultorio) {
    bootstrap.Modal.getOrCreateInstance(document.querySelector('#modalTratamientos')).show();
    $('#bodyTratamientos').html('<div class="text-center" style="padding: 40px;"><div class="loading"></div><p style="margin-top: 15px; color: var(--muted);">Cargando datos...</p></div>');

    fetchJSON('obtenerTratamientosConsultorio')
        .then(res => {
            if (!res.success) {
                $('#bodyTratamientos').html(`<div class="alert alert-danger">${escapeHTML(res.error || 'Error desconocido')}</div>`);
                return;
            }
            $('#bodyTratamientos').html(construirHTMLTratamientos(res.data || []));
        })
        .catch(err => {
            console.error('Error:', err);
            $('#bodyTratamientos').html('<div class="alert alert-danger">Error al cargar tratamientos</div>');
        });
}

function construirHTMLTratamientos(consultorios) {
    if (!consultorios.length) {
        return '<div class="empty-state"><i class="fa fa-inbox"></i><p>No hay tratamientos registrados</p></div>';
    }

    let html = '<div style="max-height: 600px; overflow-y: auto;">';
    consultorios.forEach(cons => {
        html += `
            <div style="margin-bottom: 25px; border: 1px solid var(--borde); border-radius: 6px; padding: 15px; background: var(--superficie);">
                <h5 style="margin-top: 0; color: var(--acento); border-bottom: 2px solid var(--resalte); padding-bottom: 10px;">
                    ${escapeHTML(cons.nombre_consultorio)}
                </h5>
                <table class="treatments-table" style="margin-top: 10px; width: 100%;">
                    <thead>
                        <tr>
                            <th style="background:var(--tenue); padding:8px;">Tratamiento</th>
                            <th style="background:var(--tenue); padding:8px; text-align: right;">Pacientes</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${(cons.tratamientos || []).map(t => `
                            <tr>
                                <td style="padding:8px; border-bottom:1px solid var(--borde);">${escapeHTML(t.nombre)}</td>
                                <td style="padding:8px; border-bottom:1px solid var(--borde); text-align: right; font-weight: bold; color: var(--acento);">${Number(t.cantidad_pacientes) || 0}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    });
    html += '</div>';
    return html;
}

// ==================== MODAL - MEDICAMENTOS (NUEVO) ====================

/**
 * Carga el top completo de medicamentos recetados en un modal.
 * Pensado para un botón "Ver más" en la sección de medicamentos del dashboard.
 */
function abrirMedicamentosCompletos() {
    const $modal = $('#modalMedicamentos');
    if ($modal.length === 0) {
        console.warn('No existe #modalMedicamentos en la vista');
        return;
    }

    bootstrap.Modal.getOrCreateInstance($modal[0]).show();
    $('#bodyMedicamentos').html('<div class="text-center" style="padding: 40px;"><div class="loading"></div><p style="margin-top: 15px; color: var(--muted);">Cargando medicamentos...</p></div>');

    fetchJSON('obtenerMedicamentosRecetados', { limit: 100 })
        .then(res => {
            if (!res.success) {
                $('#bodyMedicamentos').html(`<div class="alert alert-danger">${escapeHTML(res.error || 'Error desconocido')}</div>`);
                return;
            }
            $('#bodyMedicamentos').html(construirHTMLMedicamentos(res.data || []));
        })
        .catch(err => {
            console.error('Error:', err);
            $('#bodyMedicamentos').html('<div class="alert alert-danger">Error al cargar medicamentos</div>');
        });
}

function construirHTMLMedicamentos(medicamentos) {
    if (!medicamentos.length) {
        return '<div class="empty-state"><i class="fa fa-inbox"></i><p>No hay medicamentos registrados en el período</p></div>';
    }

    return `
        <div style="max-height: 600px; overflow-y: auto;">
            <table class="treatments-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Medicamento</th>
                        <th>Presentación</th>
                        <th style="text-align: right;">Registros</th>
                        <th style="text-align: right;">Atenciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${medicamentos.map((m, i) => `
                        <tr>
                            <td><strong>${i + 1}</strong></td>
                            <td>${escapeHTML(m.medicamento || 'Sin nombre')}</td>
                            <td>${escapeHTML(m.presentacion || '—')}</td>
                            <td style="text-align: right;">${Number(m.total_recetas) || 0}</td>
                            <td style="text-align: right;">${Number(m.total_atenciones) || 0}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
}

function asignarEventosDeLaCaja() {
    document.querySelectorAll('[data-ranking]').forEach(boton => {
        boton.addEventListener('click', () => abrirRankingCompleto(boton.dataset.ranking));
    });
    document.getElementById('ver-medicamentos')?.addEventListener('click', abrirMedicamentosCompletos);
}
