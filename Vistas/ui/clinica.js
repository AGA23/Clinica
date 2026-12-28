'use strict';
const token = document.querySelector('meta[name="csrf-token"]')?.content;

function mostrar(dialogo) {
    dialogo.showModal();
    if (dialogo.id === 'reservar') actualizarReserva();
}
document.querySelectorAll('[data-abrir]').forEach(boton => {
    boton.addEventListener('click', () => mostrar(document.getElementById(boton.dataset.abrir)));
});
document.querySelectorAll('[data-cerrar]').forEach(boton => {
    boton.addEventListener('click', () => boton.closest('dialog').close());
});
document.querySelector('[data-ver]')?.addEventListener('click', function () {
    const clave = document.getElementById('clave');
    const oculta = clave.type === 'password';
    clave.type = oculta ? 'text' : 'password';
    this.setAttribute('aria-label', oculta ? 'Ocultar contraseña' : 'Mostrar contraseña');
});
const botonMenu = document.querySelector('.hamburguesa');
if (botonMenu) {
    const principal = document.getElementById('principal');
    const movil = matchMedia('(max-width: 860px)');
    function menu(abierto) {
        document.body.classList.toggle('abierto', abierto);
        botonMenu.setAttribute('aria-expanded', String(abierto));
        principal.inert = abierto;
        if (abierto) document.querySelector('.cerrar-menu').focus();
        else if (movil.matches) botonMenu.focus();
    }
    document.querySelectorAll('[data-menu]').forEach(el => el.addEventListener('click', () => menu(el === botonMenu)));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && principal.inert) menu(false);
    });
    movil.addEventListener('change', () => { if (principal.inert) menu(false); });
}
document.querySelectorAll('form[data-confirmar]').forEach(form => form.addEventListener('submit', e => {
    if (!confirm(form.dataset.confirmar)) e.preventDefault();
}));
document.querySelector('[data-fecha]')?.addEventListener('change', e => {
    if (e.target.value) location.href = new URL('calendario?fecha=' + e.target.value, document.baseURI);
});
const normal = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
function filtrar() {
    const texto = normal(document.querySelector('[data-filtro]').value.trim());
    const estado = document.querySelector('[data-estado]')?.value;
    document.querySelectorAll('[data-resumen]').forEach(boton => {
        boton.setAttribute('aria-pressed', String(boton.dataset.resumen === estado));
    });
    let total = 0;
    document.querySelectorAll('[data-fila]').forEach(fila => {
        fila.hidden = !normal(fila.textContent).includes(texto) || !!(estado && estado !== fila.dataset.valor);
        if (!fila.hidden) total++;
    });
    const vacio = document.querySelector('[data-sin-resultados]');
    if (vacio) vacio.hidden = total !== 0;
}
document.querySelectorAll('[data-filtro],[data-estado]').forEach(el => el.addEventListener('input',filtrar));

document.querySelectorAll('[data-resumen]').forEach(boton => {
    boton.addEventListener('click', () => {
        const estado = document.querySelector('[data-estado]');
        if (!estado) return;
        estado.value = estado.value === boton.dataset.resumen ? '' : boton.dataset.resumen;
        filtrar();
    });
});

document.querySelectorAll('select[name="obra"]').forEach(obra => {
    const form = obra.form.elements;
    function actualizar() {
        const activa = obra.value !== '';
        for (const opcion of form.plan.options) {
            opcion.hidden = opcion.disabled = !!opcion.value && opcion.dataset.obra !== obra.value;
            if (opcion.disabled && opcion.selected) form.plan.value = '';
        }
        for (const campo of ['afiliado','desde','hasta','plan']) form[campo].disabled = !activa;
        form.afiliado.required = activa;
    }
    obra.addEventListener('change',actualizar);
    actualizar();
});

async function pedir(datos) {
    const respuesta = await fetch('opciones',{
        method:'POST',headers:{'X-CSRF-Token':token},body:new URLSearchParams(datos)
    });
    if (!respuesta.ok) throw new Error('No se pudo consultar la agenda.');
    return respuesta.json();
}
function cargarCoberturas(select, planes, seleccion, excluir = '') {
    select.replaceChildren(new Option('Seleccioná la cobertura',''));
    if (excluir !== 'particular') select.add(new Option('Particular','particular'));
    for (const plan of planes) {
        if (String(plan.id) === excluir) continue;
        const texto = [plan.nombre,plan.nombre_plan,plan.numero_afiliado].filter(Boolean).join(' · ');
        select.add(new Option(texto,plan.id));
    }
    if (seleccion && Array.from(select.options).some(o => o.value === seleccion)) select.value = seleccion;
}

document.querySelectorAll('[data-cambiar-cobertura]').forEach(detalle => {
    const select = detalle.querySelector('select');
    const guardar = detalle.querySelector('button');
    const mensaje = detalle.querySelector('[data-resultado]');
    let consulta = 0;
    select.addEventListener('change', () => { guardar.disabled = !select.value; });
    detalle.addEventListener('toggle', async () => {
        const n = ++consulta;
        if (!detalle.open) return;
        const {paciente,dia,actual} = detalle.dataset;
        guardar.disabled = select.disabled = true;
        select.replaceChildren(new Option('Consultando…',''));
        mensaje.textContent = '';
        try {
            const planes = await pedir({accion:'afiliaciones',paciente,fecha:dia});
            if (consulta !== n) return;
            cargarCoberturas(select,planes,'',actual);
            select.disabled = select.options.length === 1;
            mensaje.textContent = select.disabled ? 'No hay otras coberturas vigentes. Revisá las afiliaciones en la ficha.' :
                'Confirmá la elección con el paciente antes de guardar.';
        } catch {
            if (consulta !== n) return;
            select.replaceChildren(new Option('Sin conexión',''));
            mensaje.textContent = 'No se pudo consultar la ficha. Cerrá y volvé a abrir esta sección.';
        }
    });
});
const reserva = document.getElementById('form-turno');
// Mantener juntas las combinaciones de profesional y sede, incluso si se repite el médico.
const profesionales = reserva ? Array.from(reserva.elements.doctor.options) : [];
const duraciones = reserva ? Array.from(reserva.elements.duracion.options) : [];
let duracionGeneral = reserva?.elements.duracion.value;
function elegirPractica() {
    const f = reserva.elements;
    const practica = f.practica.selectedOptions[0];
    const pares = new Set(practica.dataset.pares?.split(','));
    const actual = f.doctor.selectedOptions[0];
    const opciones = profesionales.filter(o => !practica.value || pares.has(o.value+'-'+o.dataset.sede));
    f.doctor.replaceChildren(...opciones);
    if (opciones.includes(actual)) actual.selected = true;
    f.nombre_practica.value = practica.dataset.nombre || '';
    const minutos = practica.dataset.minutos;
    if (duraciones.includes(f.duracion.selectedOptions[0])) duracionGeneral = f.duracion.value;
    if (minutos) {
        f.duracion.replaceChildren(new Option(minutos+' minutos',minutos));
    } else {
        f.duracion.replaceChildren(...duraciones);
        f.duracion.value = duracionGeneral;
    }
}
let solicitud = 0;
async function actualizarReserva() {
    if (!reserva) return;
    const n = ++solicitud;
    reserva.querySelector('[data-reintentar]').hidden = true;
    const f = reserva.elements;
    const mensaje = reserva.querySelector('[data-resultado]');
    const boton = reserva.querySelector('[type=submit]');
    boton.disabled = true;
    const cobertura = f.cobertura.value || reserva.dataset.previo;
    const hora = f.hora.value;
    f.hora.replaceChildren(new Option('Consultando horarios…',''));
    f.cobertura.replaceChildren(new Option('Elegí un paciente',''));
    f.sede.value = f.doctor.selectedOptions[0].dataset.sede;
    if (!f.fecha.value) {
        f.hora.replaceChildren(new Option('Elegí una fecha',''));
        mensaje.textContent = 'Completá la fecha del turno.';
        return;
    }
    try {
        const [horarios,planes] = await Promise.all([
            pedir({accion:'horarios',practica:f.practica.value,paciente:f.paciente.value,doctor:f.doctor.value,sede:f.sede.value,fecha:f.fecha.value,duracion:f.duracion.value,id:f.id?.value||''}),
            f.paciente.value ? pedir({accion:'afiliaciones',paciente:f.paciente.value,fecha:f.fecha.value}) : []
        ]);
        if (solicitud !== n) return;
        f.hora.replaceChildren(new Option(horarios.length?'Elegí un horario':'Sin horarios disponibles',''));
        horarios.forEach(h => f.hora.add(new Option(h,h,false,h===hora)));
        if (f.paciente.value) {
            cargarCoberturas(f.cobertura,planes,cobertura || (planes.length ? '' : 'particular'));
        }
        mensaje.textContent = horarios.length ? 'Vigencia según la ficha local. Confirmá la autorización con la entidad.' : 'Probá otra fecha, profesional o duración.';
        boton.disabled = !horarios.length || !f.paciente.value;
    } catch {
        if (n!==solicitud) return;
        f.hora.replaceChildren(new Option('Consulta no disponible',''));
        mensaje.textContent = 'No se pudieron cargar las opciones. Revisá la conexión o actualizá la agenda si cambió la práctica.';
        reserva.querySelector('[data-reintentar]').hidden = false;
    }
}
if (reserva) {
    elegirPractica();
    reserva.elements.practica.addEventListener('change', () => {
        elegirPractica();
        actualizarReserva();
    });
    reserva.querySelector('[data-reintentar]').addEventListener('click',actualizarReserva);
    for (const campo of ['paciente','doctor','fecha','duracion']) reserva.elements[campo].addEventListener('change',actualizarReserva);
    let espera, consulta=0;
    reserva.querySelector('[data-buscar]')?.addEventListener('input', e => {
        const n = ++consulta;
        const texto = e.target.value.trim();
        const select = reserva.elements.paciente;
        clearTimeout(espera);
        select.replaceChildren(new Option('Ingresá al menos dos caracteres',''));
        ++solicitud;
        reserva.querySelector('[type=submit]').disabled = true;
        reserva.elements.cobertura.replaceChildren();
        if (texto.length<2) return;
        espera = setTimeout(async () => {
            try {
                const pacientes = await pedir({accion:'buscar',buscar:texto});
                if (n!==consulta) return;
                select.replaceChildren(new Option(pacientes.length?'Seleccioná el paciente':'Sin coincidencias',''));
                pacientes.forEach(p => select.add(new Option(p.nombre,p.id)));
            } catch {
                if (n===consulta) select.replaceChildren(new Option('Error al buscar. Reintentá.',''));
            }
        },250);
    });
}
const salto = document.querySelector('.salto');
if (salto) salto.href = location.pathname + location.search + '#principal';

// Volver al formulario que falló solo si se sigue editando la misma versión.
const reintento = document.querySelector('[data-reintento]');
let restaurado = false;
if (reintento) {
    const valores = JSON.parse(reintento.dataset.reintento);
    for (const form of document.querySelectorAll('form[method="post"]')) {
        if (!valores.accion) break;
        if (!['accion','id','version','anterior'].every(k =>
            (form.elements.namedItem(k)?.value || '') === (valores[k] || ''))) continue;
        if (form === reserva) {
            const f = form.elements;
            if (valores.practica && Array.from(f.practica.options).some(o => o.value === valores.practica)) {
                f.practica.value = valores.practica;
                elegirPractica();
            }
            const profesional = Array.from(f.doctor.options).find(o =>
                o.value === valores.doctor && o.dataset.sede === valores.sede);
            if (!profesional || f.paciente.value !== valores.paciente) continue;
            profesional.selected = true;
            if (valores.fecha >= f.fecha.min) f.fecha.value = valores.fecha;
            if (Array.from(f.duracion.options).some(o => o.value === valores.duracion)) {
                f.duracion.value = valores.duracion;
            }
            // Volver a consultar la vigencia y los horarios. La hora requiere una elección nueva.
            form.dataset.previo = valores.cobertura || '';
        } else {
            for (const campo of form.elements) {
                if (!Object.hasOwn(valores, campo.name) || ['hidden','password'].includes(campo.type)) continue;
                campo.value = valores[campo.name];
                if (campo.name === 'obra') campo.dispatchEvent(new Event('change'));
            }
        }
        const detalle = form.closest('details');
        if (detalle) detalle.open = true;
        const dialogo = form.closest('dialog');
        if (dialogo) {
            const alerta = document.querySelector('.aviso.mal').cloneNode(true);
            alerta.classList.add('todo');
            form.prepend(alerta);
            mostrar(dialogo);
        } else form.scrollIntoView({block:'center'});
        restaurado = true;
        break;
    }
}
if (!restaurado && !reintento) document.querySelectorAll('dialog[data-auto]').forEach(mostrar);

// El catálogo y el registro manual son mutuamente excluyentes.
document.querySelectorAll('select[name="presentacion"]').forEach(catalogo => {
    const manual = catalogo.form.elements.medicamento;
    function actualizarOrigen() {
        manual.disabled = !!catalogo.value;
        catalogo.disabled = !catalogo.value && !!manual.value.trim();
    }
    catalogo.addEventListener('change',actualizarOrigen);
    manual.addEventListener('input',actualizarOrigen);
    actualizarOrigen();
});

document.querySelectorAll('select[name=decision],select[name=resultado]').forEach(select => {
    const campos = select.form.elements;
    function requisitos() {
        campos.motivo.required = ['Rechazada','Cancelada'].includes(select.value);
        if (campos.referencia) {
            campos.referencia.required = ['Autorizada','No requiere'].includes(select.value);
            campos.hasta.disabled = select.value !== 'Autorizada';
        }
    }
    select.addEventListener('change',requisitos);
    requisitos();
});
