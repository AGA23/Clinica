/**
 * Vistas/js/reportes.js
 * Lógica JavaScript para el dashboard de reportes (Solo Modales e Interacciones)
 * NOTA: Los gráficos ahora se dibujan de forma aislada mediante el Iframe (Cápsula) en la vista PHP.
 */

// ==================== VARIABLES GLOBALES Y EXPOSICIÓN AL IFRAME ====================

const fechaDesde = document.querySelector('input[name="fecha_desde"]')?.value || new Date().toISOString().split('T')[0].replace(/-\d{2}$/, '-01');
const fechaHasta = document.querySelector('input[name="fecha_hasta"]')?.value || new Date().toISOString().split('T')[0];
const idConsultorio = document.querySelector('select[name="id_consultorio"]')?.value || null;


window.abrirDetallePie = abrirDetallePie;
window.abrirTratamientosConsultorio = abrirTratamientosConsultorio;


// ==================== INICIALIZACIÓN ====================
document.addEventListener("DOMContentLoaded", function() {
    asignarEventosDeLaCaja();
});

// ==================== MODALES - RANKINGS Y DETALLES ====================

/**
 * Abre modal con ranking completo (doctores o pacientes)
 * @param {string} tipo - 'doctores' o 'pacientes'
 */
function abrirRankingCompleto(tipo) {
    const modalId = tipo === 'doctores' ? '#modalRankingDoctores' : '#modalRankingPacientes';
    const bodyId = tipo === 'doctores' ? '#bodyRankingDoctores' : '#bodyRankingPacientes';
    
    
    if(tipo === 'pacientes') {
        $('#modalRankingPacientes .modal-title').html('<i class="fa fa-users"></i> Ranking Completo de Pacientes');
    }
    
    $(modalId).modal('show');
    cargarRankingCompleto(tipo, bodyId);
}

/**
 * Carga datos del ranking desde servidor
 * @param {string} tipo - 'doctores' o 'pacientes'
 * @param {string} bodyId - ID del elemento donde mostrar
 */
function cargarRankingCompleto(tipo, bodyId) {
    const action = tipo === 'doctores' ? 'obtenerRankingDoctores' : 'obtenerRankingPacientes';

    $(bodyId).html('<div class="text-center" style="padding:40px;"><div class="loading"></div><p style="margin-top: 15px; color: #999;">Cargando datos...</p></div>');

    fetch('Ajax/reportesA.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=${action}&fecha_desde=${obtenerFechaDesde()}&fecha_hasta=${obtenerFechaHasta()}&id_consultorio=${obtenerIdConsultorio()}`
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success) {
            $(bodyId).html(`<div class="alert alert-danger">${res.error || 'Error desconocido'}</div>`);
            return;
        }

        let html = '<div style="max-height: 600px; overflow-y: auto;">';

        if (tipo === 'doctores') {
            html += construirHTMLRankingDoctores(res.data);
        } else {
            html += construirHTMLRankingPacientes(res.data);
        }

        html += '</div>';
        $(bodyId).html(html);
    })
    .catch(err => {
        console.error('Error:', err);
        $(bodyId).html('<div class="alert alert-danger">Error al cargar los datos</div>');
    });
}


function abrirDetallePie(tipo) {
    $('#modalRankingPacientes').modal('show');
    
    // Cambiamos el título del modal dinámicamente
    const titulo = tipo === 'nuevos' ? 'Pacientes Nuevos en el Período' : 'Pacientes Recurrentes en el Período';
    $('#modalRankingPacientes .modal-title').html(`<i class="fa fa-pie-chart"></i> ${titulo}`);
    $('#bodyRankingPacientes').html('<div class="text-center" style="padding:40px;"><div class="loading"></div><p>Cargando pacientes...</p></div>');

    fetch('Ajax/reportesA.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=obtenerDetallePiePacientes&tipo=${tipo}&fecha_desde=${obtenerFechaDesde()}&fecha_hasta=${obtenerFechaHasta()}&id_consultorio=${obtenerIdConsultorio() || ''}`
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success) return;
        
        if (res.data.length === 0) {
            $('#bodyRankingPacientes').html('<div class="empty-state"><i class="fa fa-inbox"></i><p>No hay pacientes en esta categoría</p></div>');
            return;
        }

        let html = '<div style="max-height: 600px; overflow-y: auto;">';
        
        // Reutilizamos la misma función que ya tienes para armar el diseño de la lista
        html += construirHTMLRankingPacientes(res.data);
        
        html += '</div>';
        
        $('#bodyRankingPacientes').html(html);
    })
    .catch(err => {
        console.error('Error:', err);
        $('#bodyRankingPacientes').html('<div class="alert alert-danger">Error al cargar los datos</div>');
    });
}

// ✅ IMPORTANTE: Exponemos la función a la ventana principal para que el Iframe pueda encontrarla
window.abrirDetallePie = abrirDetallePie;

/**
 * Construye HTML para ranking de doctores
 */
function construirHTMLRankingDoctores(data) {
    return data.map((d, i) => `
        <div class="rank-item top${Math.min(i+1, 3)}" style="margin-bottom: 15px; cursor: pointer;" onclick="abrirPerfilDoctor(${d.id}, '${obtenerFechaDesde()}', '${obtenerFechaHasta()}')">
            <div class="rank-header">
                <span>
                    <i class="fa fa-medal" style="margin-right: 8px; color: ${i === 0 ? '#ffc107' : (i === 1 ? '#c0c0c0' : '#cd7f32')}"></i>
                    <strong>${i+1}. ${escapeHTML(d.doctor)}</strong>
                </span>
                <span class="rank-value">${parseFloat(d.eficiencia).toFixed(1)}%</span>
            </div>
            <div style="margin-top: 8px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; font-size: 12px; color: #666;">
                <div>📊 Ocupados: ${d.minutos_ocupados} min</div>
                <div>⏸️ Cancelados: ${d.minutos_cancelados} min</div>
                <div>⏱️ Disponibles: ${d.minutos_disponibles} min</div>
            </div>
        </div>
    `).join('');
}

/**
 * Construye HTML para ranking de pacientes
 */
function construirHTMLRankingPacientes(data) {
    return data.map((p, i) => `
        <div class="rank-item" style="margin-bottom: 15px; cursor: pointer;" onclick="abrirPerfilPaciente(${p.id}, '${obtenerFechaDesde()}', '${obtenerFechaHasta()}')">
            <div class="rank-header">
                <span>
                    <i class="fa fa-user-circle" style="margin-right: 8px;"></i>
                    <strong>${escapeHTML(p.nombre)} ${escapeHTML(p.apellido)}</strong>
                </span>
                <span class="rank-value">${p.total_citas} citas</span>
            </div>
            <div style="margin-top: 8px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; font-size: 12px; color: #666;">
                <div>📋 Total: ${p.total_citas}</div>
                <div>✅ Completadas: ${p.completadas}</div>
                <div>❌ Canceladas: ${p.canceladas}</div>
                <div>🚫 Ausentes: ${p.ausentes}</div>
            </div>
            <small style="color: #17a2b8; margin-top: 5px; display: block;">📱 ${escapeHTML(p.numero_documento || 'N/A')} • 🏥 ${escapeHTML(p.cobertura || 'Sin cobertura')}</small>
        </div>
    `).join('');
}

// ==================== MODALES - PERFILES ====================

/**
 * Abre modal con perfil detallado del doctor
 */
function abrirPerfilDoctor(idDoctor, desde, hasta) {
    $('#modalPerfilDoctor').modal('show');
    $('#bodyPerfilDoctor').html('<div class="text-center" style="padding: 40px;"><div class="loading"></div><p style="margin-top: 15px; color: #999;">Cargando perfil...</p></div>');
    
    fetch('Ajax/reportesA.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=obtenerPerfilDoctor&id_doctor=${idDoctor}&fecha_desde=${desde}&fecha_hasta=${hasta}`
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success) {
            $('#bodyPerfilDoctor').html(`<div class="alert alert-danger">${res.error || 'Error desconocido'}</div>`);
            return;
        }
        const html = construirHTMLPerfilDoctor(res.data);
        $('#bodyPerfilDoctor').html(html);
    })
    .catch(err => {
        console.error('Error:', err);
        $('#bodyPerfilDoctor').html('<div class="alert alert-danger">Error al cargar el perfil</div>');
    });
}

/**
 * Construye HTML del perfil del doctor
 */
function construirHTMLPerfilDoctor(data) {
    const d = data.doctor;
    const stats = data.estadisticas;
    const tratamientos = data.tratamientos_frecuentes || [];

    const fotoDoctor = (d.foto && d.foto.trim() !== '') ? d.foto : 'Vistas/img/usuarios/default/anonymous.png';

    return `
        <div class="profile-header">
            <img src="${fotoDoctor}" class="profile-avatar" alt="Foto Doctor" onerror="this.src='Vistas/img/usuarios/default/anonymous.png'">
            <div class="profile-info">
                <h3>${escapeHTML(d.nombre)} ${escapeHTML(d.apellido)}</h3>
                <p>👨‍⚕️ ${escapeHTML(d.consultorio || 'Sin consultorio')}</p>
                <p>📧 ${escapeHTML(d.email)}</p>
                <p>📋 Matrícula: ${escapeHTML(d.matricula_nacional)}</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="label">Total de Citas</div>
                <div class="value">${stats.total_citas}</div>
            </div>
            <div class="stat-card">
                <div class="label">Completadas</div>
                <div class="value" style="color: #28a745;">${stats.completadas}</div>
            </div>
            <div class="stat-card">
                <div class="label">Canceladas</div>
                <div class="value" style="color: #dc3545;">${stats.canceladas}</div>
            </div>
            <div class="stat-card">
                <div class="label">Ausentes</div>
                <div class="value" style="color: #ffc107;">${stats.ausentes}</div>
            </div>
            <div class="stat-card">
                <div class="label">Pacientes Atendidos</div>
                <div class="value">${stats.pacientes_atendidos}</div>
            </div>
            <div class="stat-card">
                <div class="label">Asistencia</div>
                <div class="value" style="color: #17a2b8;">${stats.tasa_asistencia}%</div>
            </div>
        </div>

        <hr>
        <h4><i class="fa fa-pills"></i> Tratamientos Frecuentes</h4>
        ${tratamientos.length > 0 ? `
            <div style="margin-top: 10px;">
                ${tratamientos.map((t, i) => `
                    <span class="treatment-badge">
                        ${i+1}. ${escapeHTML(t.nombre)} (${t.frecuencia})
                    </span>
                `).join('')}
            </div>
        ` : '<p class="text-muted">Sin tratamientos registrados</p>'}
    `;
}

/**
 * Abre modal con perfil detallado del paciente
 */
function abrirPerfilPaciente(idPaciente, desde, hasta) {
    $('#modalPerfilPaciente').modal('show');
    $('#bodyPerfilPaciente').html('<div class="text-center" style="padding: 40px;"><div class="loading"></div><p style="margin-top: 15px; color: #999;">Cargando perfil...</p></div>');
    
    fetch('Ajax/reportesA.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=obtener_perfil_paciente&id_paciente=${idPaciente}&desde=${desde}&hasta=${hasta}`
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success) {
            $('#bodyPerfilPaciente').html(`<div class="alert alert-danger">${res.error || 'Error desconocido'}</div>`);
            return;
        }
        const html = construirHTMLPerfilPaciente(res.datos || {});
        $('#bodyPerfilPaciente').html(html);
    })
    .catch(err => {
        console.error('Error:', err);
        $('#bodyPerfilPaciente').html('<div class="alert alert-danger">Error al cargar el perfil</div>');
    });
}

/**
 * Construye HTML del perfil del paciente
 */
function construirHTMLPerfilPaciente(datos) {
    const paciente = datos.paciente || {};
    const stats = datos.estadisticas || {};
    const citas = datos.citas || [];

    const fotoPaciente = (paciente.foto && paciente.foto.trim() !== '') ? paciente.foto : 'Vistas/img/usuarios/default/anonymous.png';

    return `
        <div class="profile-header">
            <img src="${fotoPaciente}" class="profile-avatar" alt="Foto Paciente" onerror="this.src='Vistas/img/usuarios/default/anonymous.png'">
            <div class="profile-info">
                <h3>${escapeHTML(paciente.nombre)} ${escapeHTML(paciente.apellido)}</h3>
                <p>📋 Documento: ${escapeHTML(paciente.numero_documento || 'N/A')}</p>
                <p>📧 Email: ${escapeHTML(paciente.email || 'N/A')}</p>
                <p>📱 Teléfono: ${escapeHTML(paciente.telefono || 'N/A')}</p>
                <p>🏥 Cobertura: ${escapeHTML(paciente.cobertura || 'Sin cobertura')}</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="label">Total de Citas</div>
                <div class="value">${stats.total_citas}</div>
            </div>
            <div class="stat-card">
                <div class="label">Completadas</div>
                <div class="value" style="color: #28a745;">${stats.completadas}</div>
            </div>
            <div class="stat-card">
                <div class="label">Canceladas</div>
                <div class="value" style="color: #dc3545;">${stats.canceladas}</div>
            </div>
            <div class="stat-card">
                <div class="label">Ausentes</div>
                <div class="value" style="color: #ffc107;">${stats.ausentes}</div>
            </div>
            <div class="stat-card">
                <div class="label">Asistencia</div>
                <div class="value" style="color: #17a2b8;">${stats.tasa_asistencia}%</div>
            </div>
        </div>

        <hr>
        <h4><i class="fa fa-calendar"></i> Citas en el Período (${citas.length})</h4>
        <div style="max-height: 400px; overflow-y: auto;">
            ${citas.length > 0 ? citas.map(c => `
                <div class="cita-item ${c.estado.toLowerCase()}">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong>${new Date(c.inicio.replace(/-/g, '/')).toLocaleDateString('es-AR')}</strong><br>
                            <small style="color: #666;">👨‍⚕️ ${escapeHTML(c.doctor || 'Sin doctor')} | 🏥 ${escapeHTML(c.consultorio || 'Sin consultorio')}</small>
                        </div>
                        <span class="badge badge-${c.estado === 'Completada' ? 'success' : (c.estado === 'Cancelada' ? 'danger' : 'warning')}">
                            ${c.estado}
                        </span>
                    </div>
                    ${c.tratamientos ? `<small style="display: block; margin-top: 5px; color: #17a2b8;">💊 ${escapeHTML(c.tratamientos)}</small>` : ''}
                </div>
            `).join('') : '<p class="text-muted">Sin citas en el período</p>'}
        </div>
    `;
}

// ==================== MODAL - TRATAMIENTOS ====================

/**
 * Abre modal con tratamientos por consultorio
 * Es llamado desde el Iframe de los gráficos
 */
function abrirTratamientosConsultorio(nombreConsultorio) {
    $('#modalTratamientos').modal('show');
    $('#bodyTratamientos').html('<div class="text-center" style="padding: 40px;"><div class="loading"></div><p style="margin-top: 15px; color: #999;">Cargando datos...</p></div>');
    
    fetch('Ajax/reportesA.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=obtenerTratamientosConsultorio&fecha_desde=${obtenerFechaDesde()}&fecha_hasta=${obtenerFechaHasta()}&consultorio=${encodeURIComponent(nombreConsultorio)}&id_consultorio=${obtenerIdConsultorio()}`
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success) {
            $('#bodyTratamientos').html(`<div class="alert alert-danger">${res.error || 'Error desconocido'}</div>`);
            return;
        }

        const html = construirHTMLTratamientos(res.data || []);
        $('#bodyTratamientos').html(html);
    })
    .catch(err => {
        console.error('Error:', err);
        $('#bodyTratamientos').html('<div class="alert alert-danger">Error al cargar tratamientos</div>');
    });
}

/**
 * Construye HTML de tratamientos por consultorio
 */
function construirHTMLTratamientos(consultorios) {
    let html = '<div style="max-height: 600px; overflow-y: auto;">';

    if (consultorios.length === 0) {
        html += '<div class="empty-state"><i class="fa fa-inbox"></i><p>No hay tratamientos registrados</p></div>';
    } else {
        consultorios.forEach(cons => {
            html += `
                <div style="margin-bottom: 25px; border: 1px solid #ddd; border-radius: 6px; padding: 15px; background: white;">
                    <h5 style="margin-top: 0; color: #17a2b8; border-bottom: 2px solid #17a2b8; padding-bottom: 10px;">
                        🏥 ${escapeHTML(cons.nombre_consultorio)}
                    </h5>
                    <table class="treatments-table" style="margin-top: 10px; width: 100%;">
                        <thead>
                            <tr>
                                <th style="background:#f5f5f5; padding:8px;">Tratamiento</th>
                                <th style="background:#f5f5f5; padding:8px; text-align: right;">Pacientes</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${cons.tratamientos.map(t => `
                                <tr>
                                    <td style="padding:8px; border-bottom:1px solid #eee;">💊 ${escapeHTML(t.nombre)}</td>
                                    <td style="padding:8px; border-bottom:1px solid #eee; text-align: right; font-weight: bold; color: #17a2b8;">${t.cantidad_pacientes}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
        });
    }

    html += '</div>';
    return html;
}

// ==================== EVENT LISTENERS ====================

/**
 * Asigna eventos a las cajas de ranking en la vista previa
 */
function asignarEventosDeLaCaja() {
    const boxRanking = document.getElementById('boxRanking');
    const boxPacientes = document.getElementById('boxPacientes');

    if (boxRanking) {
        boxRanking.addEventListener('click', function() {
            abrirRankingCompleto('doctores');
        });
    }

    if (boxPacientes) {
        boxPacientes.addEventListener('click', function() {
            abrirRankingCompleto('pacientes');
        });
    }
}

// ==================== UTILIDADES ====================

/**
 * Obtiene la fecha desde del formulario
 */
function obtenerFechaDesde() {
    return document.querySelector('input[name="fecha_desde"]')?.value || '';
}

/**
 * Obtiene la fecha hasta del formulario
 */
function obtenerFechaHasta() {
    return document.querySelector('input[name="fecha_hasta"]')?.value || '';
}

/**
 * Obtiene el ID del consultorio del selector
 */
function obtenerIdConsultorio() {
    return document.querySelector('select[name="id_consultorio"]')?.value || '';
}

/**
 * Escapa caracteres especiales en HTML
 */
function escapeHTML(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}