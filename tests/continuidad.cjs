'use strict';
// Datos sintéticos de tests/demo.php, con un profesional y una sede.
const assert = require('node:assert/strict');
const {chromium} = require('playwright');

async function prueba() {
    if (process.env.CLINICA_PRUEBA !== '1' || !process.env.CLAVE_DEMO) throw Error('Solo para demostración.');
    const base = 'http://127.0.0.1:'+Number(process.env.PUERTO || 3000)+'/clinica/';
    const navegador = await chromium.launch({executablePath:process.env.CHROMIUM || undefined});
    const errores = [];
    const practica = 'Consulta extendida '+Date.now();
    async function ingresar(usuario) {
        const p = await navegador.newPage({viewport:{width:1440,height:900}});
        p.setDefaultTimeout(9000);
        p.on('pageerror', e => errores.push(e.message));
        p.on('dialog', d => d.accept());
        await p.goto(base);
        await p.fill('[name=usuario-Ing]',usuario);
        await p.fill('[name=clave-Ing]',process.env.CLAVE_DEMO);
        await p.click('button.ancho');
        await p.waitForSelector('main .agenda');
        return p;
    }
    async function enviar(p,selector) {
        await Promise.all([p.waitForNavigation(),p.click(selector)]);
        assert.equal(await p.locator('.aviso.mal:visible,.alert-danger:visible').count(),0,selector);
    }
    try {
        const [admin,recepcion,doctor,paciente] = await Promise.all(
            ['admin','secretario','doctor','paciente'].map(ingresar));
        assert.equal(await doctor.locator('.turno[data-valor=Pendiente]').count(),0);
        await doctor.goto(base+'calendario');
        assert.ok(await doctor.locator('.turno[data-valor=Pendiente]').count());
        assert.equal(await recepcion.locator('.turno[data-valor=Completada]').count(),0);
        await paciente.setViewportSize({width:390,height:840});
        await paciente.goto(base+'historial');
        await paciente.locator('.turno[data-valor=Completada]').first().waitFor();
        assert.ok(await paciente.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));

        await admin.goto(base+'reportes');
        await admin.fill('[name=fecha_desde]','2025-05-06');
        await admin.fill('[name=fecha_hasta]','2025-05-11');
        const [sede] = await admin.selectOption('[name=id_consultorio]',{index:1});
        await admin.click('.filter-box button[type=submit]');
        await admin.click('header a[href^="exportar-reportes"]');
        assert.equal(await admin.inputValue('#export-fecha-desde'),'2025-05-06');
        assert.equal(await admin.inputValue('#export-fecha-hasta'),'2025-05-11');
        assert.equal(await admin.inputValue('#export-id-consultorio'),sede);

        await admin.goto(base+'tratamientos');
        await admin.click('[data-bs-target="#modal-nuevo-tratamiento"]');
        await admin.fill('#modal-nuevo-tratamiento [name=nombre]',practica);
        await admin.fill('#modal-nuevo-tratamiento [name=duracion_minutos]','45');
        await enviar(admin,'[name=crear_tratamiento]');
        for (const tipo of ['consultorio','doctor']) {
            const sede = tipo==='consultorio';
            await admin.goto(base+(sede?'consultorios':'doctores'));
            await admin.locator('.btn-asignar-tratamientos').click();
            const modal = admin.locator('#modal-asignar-tratamientos'+(sede?'-consultorio':''));
            await modal.getByLabel(practica,{exact:true}).check();
            await modal.locator('#btn-guardar-asignacion-'+tipo).click();
            await admin.locator('.swal2-success').waitFor();
            await admin.locator('.swal2-confirm').click();
            await paciente.reload();
            const opciones = paciente.locator('[name=practica] option').filter({hasText:practica});
            assert.equal(await opciones.count(),sede?0:1);
        }
        for (const p of [recepcion,paciente]) {
            await p.goto(base+'inicio');
            await p.click('[data-abrir=reservar]');
            const f = p.locator('#form-turno');
            const opcion = f.locator('[name=practica] option').filter({hasText:practica});
            assert.equal(await f.locator('[name=duracion]').inputValue(),'30');
            await f.locator('[name=practica]').selectOption(await opcion.getAttribute('value'));
            assert.deepEqual(await f.locator('[name=duracion] option').allTextContents(),['45 minutos']);
        }
        const form = paciente.locator('#form-turno');
        const fecha = new Date(await form.locator('[name=fecha]').getAttribute('min')+'T12:00:00Z');
        fecha.setUTCDate(fecha.getUTCDate()+7);
        await form.locator('[name=fecha]').fill(fecha.toISOString().slice(0,10));
        await form.locator('[name=hora] option:nth-child(2)').waitFor({state:'attached'});
        await form.locator('[name=hora]').selectOption({index:1});
        await form.locator('[name=cobertura]').selectOption('particular');
        await enviar(paciente,'#form-turno button[type=submit]');
        const cita = await paciente.locator('.turno[data-valor=Pendiente]').getAttribute('data-abrir');
        const boton = '[data-abrir="'+cita+'"]';
        await paciente.goto(base+'historial?periodo=proximos');
        await paciente.click(boton);
        assert.ok((await paciente.locator('dialog[open]').innerText()).includes(practica));
        await paciente.click('dialog[open] a[href*=editar]');
        await paciente.locator('dialog[open] #form-turno').waitFor();
        assert.equal(await form.locator('[name=duracion]').inputValue(),'45');
        assert.equal(await form.locator('[name=practica] option').count(),1);

        const baja = admin.locator('.btn-eliminar-doctor');
        const id = await baja.getAttribute('data-id');
        const respuesta = await admin.request.post(base+'Ajax/doctoresA.php?action=eliminar',{
            headers:{'X-CSRF-Token':await admin.locator('meta[name=csrf-token]').getAttribute('content')},
            form:{id_doctor:id}
        });
        const resultado = await respuesta.json();
        assert.equal(resultado.success,false);
        assert.match(resultado.error,/turnos abiertos/);
        await baja.click();
        await admin.click('.swal2-confirm');
        await admin.locator(boton).waitFor();
        await admin.goto(base+'doctores');
        await admin.click('[data-accion=suspenderAcceso]');
        await enviar(admin,'.swal2-confirm');
        await recepcion.goto(base+'inicio');
        await recepcion.click('a[href="calendario?pendientes='+id+'"]');
        await recepcion.locator(boton).waitFor();
        await paciente.reload();
        await paciente.locator('dialog[open]').filter({hasText:'Contactá a recepción'}).waitFor();
        assert.equal(await form.count(),0);
        await admin.click('[data-accion=reactivarAcceso]');
        await enviar(admin,'.swal2-confirm');
        // Aun sin peticiones durante el bloqueo, la sesión anterior queda invalidada.
        await doctor.goto(base+'inicio');
        await doctor.locator('main.ingreso').waitFor();
        await paciente.goto(base+'historial?periodo=proximos');
        await paciente.click(boton);
        await paciente.click('dialog[open] .cancelacion summary');
        await paciente.fill('dialog[open] [name=motivo]','Fin del ensayo');
        await enviar(paciente,'dialog[open] .cancelacion button');
        assert.equal(await paciente.locator(boton).getAttribute('data-valor'),'Cancelada');
        assert.deepEqual(errores,[]);
        console.log('Agenda por rol, filtros, reserva por práctica, suspensión y reactivación verificadas.');
    } finally {
        await navegador.close();
    }
}
prueba().catch(e=>{console.error(e);process.exitCode=1;});
