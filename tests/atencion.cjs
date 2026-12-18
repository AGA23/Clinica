'use strict';
// Uso exclusivo con tests/demo.php, el mismo día de la carga. Modifica los datos ficticios.
const assert = require('node:assert/strict');
const { chromium } = require('playwright');

async function probar() {
    if (process.env.CLINICA_PRUEBA !== '1' || !process.env.CLAVE_DEMO) throw Error('Solo para demostración.');
    const base = 'http://127.0.0.1:' + Number(process.env.PUERTO || 3000) + '/clinica/';
    const b = await chromium.launch({ executablePath: process.env.CHROMIUM || undefined });
    const errores = [];
    const sufijo = Date.now().toString().slice(-7);
    async function ingresar(user) {
        const p = await b.newPage({viewport:{width:1440,height:900}});
        p.setDefaultTimeout(7000);
        p.on('pageerror', e => errores.push(e.message));
        p.on('dialog', d => d.type()==='confirm' ? d.accept() : d.dismiss());
        await p.goto(base);
        await p.fill('[name=usuario-Ing]',user);
        await p.fill('[name=clave-Ing]',process.env.CLAVE_DEMO);
        await p.click('button.ancho');
        await p.waitForSelector('main .agenda');
        return p;
    }
    async function enviar(p,selector) {
        await Promise.all([p.waitForNavigation(),p.click(selector)]);
        assert.equal(await p.locator('.aviso.mal,.alert-danger,.alert-warning').count(),0,selector);
    }
    try {
        const admin = await ingresar('admin');
        const recepcion = await ingresar('secretario');
        const profesional = await ingresar('doctor');
        const paciente = await ingresar('paciente');
        const pendiente = recepcion.locator('.turno[data-valor=Pendiente]')
            .filter({hasText:/Andrés Ferreyra|Manuel Ríos/}).first();
        assert.ok(await pendiente.count(),'Se requieren turnos pendientes de la demostración de hoy.');
        assert.match(await paciente.locator('.cuenta').innerText(),/Lucía Acosta/);
        const turno = await pendiente.getAttribute('data-abrir');

        await admin.goto(base+'tratamientos');
        await admin.click('header [data-bs-target]');
        const practica = 'Práctica de prueba '+sufijo;
        await admin.fill('#modal-nuevo-tratamiento [name=nombre]',practica);
        await enviar(admin,'[name=crear_tratamiento]');
        await admin.fill('.dt-search input',practica);
        await admin.locator('tbody tr').filter({hasText:practica}).waitFor();

        await admin.goto(base+'medicamentos');
        await admin.click('[data-abrir=proponer]');
        const producto = 'Ejemplo ficticio '+sufijo;
        await admin.fill('#proponer [name=generico]',producto);
        await admin.fill('#proponer [name=descripcion]','Presentación ficticia');
        await enviar(admin,'#proponer form button');
        const propuesta = admin.locator('details.entidad').filter({hasText:producto});
        await propuesta.locator('summary').click();
        assert.equal(await propuesta.locator('[name=decision]').count(),0);
        await profesional.goto(base+'medicamentos?seccion=pendientes');
        const revisar = profesional.locator('details.entidad').filter({hasText:producto});
        await revisar.locator('summary').click();
        await revisar.locator('[name=decision]').selectOption('Aprobada');
        await enviar(profesional,'details[open] form button');
        await profesional.goto(base+'inicio');
        console.log('Alta administrativa y aprobación independiente del catálogo verificadas.');

        await pendiente.click();
        const cambio = recepcion.locator('dialog[open] [data-cambiar-cobertura]');
        const cobertura = await cambio.getAttribute('data-actual');
        assert.notEqual(cobertura,'particular');
        await cambio.locator('summary').click();
        await cambio.locator('a[href^="pacientes"]').click();
        await enviar(recepcion,'form:has([value=baja]) button');
        await recepcion.goto(base+'inicio');
        await pendiente.click();
        await recepcion.locator('dialog[open] [role=alert]').filter({hasText:'no está vigente'}).waitFor();
        assert.equal(await recepcion.locator('dialog[open] [value=recibir]').count(),0);
        await cambio.locator('summary').click();
        await cambio.locator('select').selectOption('particular');
        await enviar(recepcion,'dialog[open] [data-cambiar-cobertura] button');
        await pendiente.click();
        assert.equal(await cambio.getAttribute('data-actual'),'particular');
        console.log('Baja de afiliación y corrección antes de la llegada verificadas.');
        await enviar(recepcion,'dialog[open] form:has([value=recibir]) button');
        await profesional.reload();
        await profesional.click('[data-abrir="'+turno+'"]');
        await enviar(profesional,'dialog[open] form:has([value=iniciar]) button');
        await profesional.click('[data-abrir="'+turno+'"]');
        const ficha = profesional.locator('dialog[open]');
        await ficha.locator('[name=evolucion]').fill('Atención ficticia '+sufijo);
        await ficha.locator('[name=tratamiento]').selectOption({label:practica});
        await ficha.locator('[name=presentacion]').selectOption({label:producto+' · Presentación ficticia'});
        assert.ok(await ficha.locator('[name=medicamento]').isDisabled());
        await enviar(profesional,'dialog[open] form:has([value=finalizar]) button');
        await profesional.goto(base+'historia-clinica');
        const visita = profesional.locator('details.entidad').filter({hasText:producto});
        await visita.locator('summary').click();
        assert.ok((await visita.innerText()).includes(practica));
        await visita.locator('[name=nota]').fill('Anexo ficticio '+sufijo);
        await enviar(profesional,'details[open] form button');
        assert.ok((await profesional.locator('main').textContent()).includes('Anexo ficticio '+sufijo));
        await paciente.goto(base+'mi-historia-clinica');
        assert.ok(!(await paciente.locator('main').textContent()).includes(sufijo));
        console.log('Recepción, atención, cierre, anexo y aislamiento entre pacientes verificados.');

        await paciente.goto(base+'inicio');
        await paciente.click('[data-abrir=reservar]');
        const f = paciente.locator('#form-turno');
        const fecha = await f.locator('[name=fecha]').getAttribute('min');
        const dia = new Date(fecha+'T12:00:00Z');
        dia.setUTCDate(dia.getUTCDate()+1);
        await f.locator('[name=fecha]').fill(dia.toISOString().slice(0,10));
        await f.locator('[name=hora] option:nth-child(2)').waitFor({state:'attached'});
        await f.locator('[name=hora]').selectOption({index:1});
        await f.locator('[name=cobertura]').selectOption('particular');
        await enviar(paciente,'#form-turno button[type=submit]');
        const nuevo = paciente.locator('.turno[data-valor=Pendiente]').filter({hasText:'Particular'}).first();
        await nuevo.click();
        await paciente.click('dialog[open] .cancelacion summary');
        await paciente.fill('dialog[open] [name=motivo]','Demostración '+sufijo);
        await enviar(paciente,'dialog[open] .cancelacion button');
        await paciente.locator('.turno[data-valor=Cancelada]').first().waitFor();
        console.log('Autogestión del paciente verificada.');
        assert.deepEqual(errores,[]);
    } finally {
        await b.close();
    }
}
probar().catch(e => { console.error(e); process.exitCode = 1; });
