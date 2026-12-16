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
const reserva = document.getElementById('form-turno');
let solicitud = 0;
async function actualizarReserva() {
    if (!reserva) return;
    const n = ++solicitud;
    const f = reserva.elements;
    const mensaje = reserva.querySelector('[data-resultado]');
    const boton = reserva.querySelector('button');
    boton.disabled = true;
    const cobertura = f.cobertura.value || reserva.dataset.previo;
    const hora = f.hora.value;
    f.hora.replaceChildren(new Option('Consultando horarios…',''));
    f.cobertura.replaceChildren(new Option('Elegí un paciente',''));
    f.sede.value = f.doctor.selectedOptions[0].dataset.sede;
    if (!f.fecha.value) return;
    try {
        const [horarios,planes] = await Promise.all([
            pedir({accion:'horarios',doctor:f.doctor.value,sede:f.sede.value,fecha:f.fecha.value,duracion:f.duracion.value,id:f.id?.value||''}),
            f.paciente.value ? pedir({accion:'afiliaciones',paciente:f.paciente.value,fecha:f.fecha.value}) : []
        ]);
        if (solicitud !== n) return;
        f.hora.replaceChildren(new Option(horarios.length?'Elegí un horario':'Sin horarios disponibles',''));
        horarios.forEach(h => f.hora.add(new Option(h,h,false,h===hora)));
        if (f.paciente.value) {
            f.cobertura.replaceChildren(new Option('Seleccioná la cobertura',''),new Option('Particular','particular'));
            planes.forEach(p => f.cobertura.add(new Option([p.nombre,p.nombre_plan,p.numero_afiliado].filter(Boolean).join(' · '),p.id,false,String(p.id)===cobertura)));
            if (cobertura==='particular' || (!cobertura && !planes.length)) f.cobertura.value='particular';
        }
        mensaje.textContent = horarios.length ? 'Vigencia según la ficha local. Confirmá la autorización con la entidad.' : 'Probá otra fecha, profesional o duración.';
        boton.disabled = !horarios.length || !f.paciente.value;
    } catch {
        if (n===solicitud) mensaje.textContent='No se pudieron cargar las opciones. Revisá tu conexión y la sesión.';
    }
}
if (reserva) {
    for (const campo of ['paciente','doctor','fecha','duracion']) reserva.elements[campo].addEventListener('change',actualizarReserva);
    let espera, consulta=0;
    reserva.querySelector('[data-buscar]')?.addEventListener('input', e => {
        const n = ++consulta;
        const texto = e.target.value.trim();
        const select = reserva.elements.paciente;
        clearTimeout(espera);
        select.replaceChildren(new Option('Ingresá al menos dos caracteres',''));
        ++solicitud;
        reserva.querySelector('button').disabled = true;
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
        if (!valores.accion || valores.accion === 'reservar') break;
        if (!['accion','id','version','anterior'].every(k =>
            (form.elements.namedItem(k)?.value || '') === (valores[k] || ''))) continue;
        for (const campo of form.elements) {
            if (!Object.hasOwn(valores, campo.name) || ['hidden','password'].includes(campo.type)) continue;
            campo.value = valores[campo.name];
            if (campo.name === 'obra') campo.dispatchEvent(new Event('change'));
        }
        const detalle = form.closest('details');
        if (detalle) detalle.open = true;
        const dialogo = form.closest('dialog');
        if (dialogo) {
            form.prepend(document.querySelector('.aviso.mal').cloneNode(true));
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
