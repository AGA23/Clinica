'use strict';
const assert = require('node:assert/strict');
const {randomBytes} = require('node:crypto');
const {chromium} = require('playwright');

async function probar() {
    if (process.env.CLINICA_PRUEBA!=='1' || !process.env.CLAVE_DEMO) throw Error('Solo para demostración.');
    const base = 'http://127.0.0.1:'+Number(process.env.PUERTO || 3000)+'/clinica/';
    const navegador = await chromium.launch({executablePath:process.env.CHROMIUM || undefined});
    const errores = [];
    const codigo = randomBytes(5).toString('hex');
    async function entrar(usuario) {
        const p = await navegador.newPage({viewport:{width:1366,height:940}});
        p.on('pageerror',e=>errores.push(e.message));
        p.on('dialog',d=>d.type()==='confirm'?d.accept():d.dismiss());
        p.setDefaultTimeout(9000);
        await p.goto(base);
        await p.fill('[name=usuario-Ing]',usuario);
        await p.fill('[name=clave-Ing]',process.env.CLAVE_DEMO);
        await p.click('.ancho');
        await p.locator('.agenda').waitFor();
        return p;
    }
    async function enviar(p,boton) {
        const respuesta = p.waitForResponse(r=>r.request().isNavigationRequest() && r.request().method()==='POST');
        await Promise.all([p.waitForNavigation(),boton.click()]);
        return (await respuesta).status();
    }
    async function iniciar(medico) {
        await medico.goto(base+'historia-clinica');
        const visita = medico.locator('details.entidad').filter({hasText:'Lucía Acosta'}).filter({hasText:'Muestra de ensayo'});
        await visita.locator('summary').click();
        await visita.locator('[href^="cobertura-medicacion?atencion="]').click();
        const form = medico.locator('.nueva-gestion form');
        await form.locator('[name=medicacion]').selectOption({index:1});
        await form.locator('[name=afiliacion]').selectOption({index:1});
        await form.locator('[name=confirmado]').check();
        assert.equal(await enviar(medico,form.locator('button')),303);
        assert.match(await medico.locator('.aviso').first().innerText(),/Solicitud interna registrada/);
    }
    try {
        const admin = await entrar('admin');
        const medico = await entrar('doctor');
        const recepcion = await entrar('secretario');
        const paciente = await entrar('paciente');
        for (const p of [admin,medico,recepcion,paciente]) {
            assert.equal((await p.request.get(base+'Ajax/medicamentosA.php')).status(),403);
        }
        await admin.goto(base+'medicamentos');
        await admin.click('[data-abrir=proponer]');
        const nombre = 'Propuesta de ensayo '+codigo;
        await admin.fill('#proponer [name=generico]',nombre);
        await admin.fill('#proponer [name=descripcion]','Presentación pendiente');
        assert.equal(await enviar(admin,admin.locator('#proponer form button')),303);
        await medico.goto(base+'medicamentos?seccion=catalogo');
        assert.equal(await medico.getByText(nombre).count(),0);
        await medico.goto(base+'medicamentos?seccion=pendientes');
        const propuesta = medico.locator('details.entidad').filter({hasText:nombre});
        await propuesta.locator('summary').click();
        await propuesta.locator('[name=decision]').selectOption('Rechazada');
        assert.equal(await propuesta.locator('form').evaluate(f=>f.checkValidity()),false);
        await propuesta.locator('[name=motivo]').fill('Falta verificar la presentación');
        assert.equal(await enviar(medico,propuesta.locator('button')),303);
        await admin.goto(base+'medicamentos?seccion=historial');
        const registro = admin.locator('details.entidad').filter({hasText:nombre});
        await registro.locator('summary').click();
        assert.match(await registro.innerText(),/Falta verificar la presentación/);
        await admin.goto(base+'medicamentos?seccion=catalogo');
        assert.equal(await admin.getByText(nombre).count(),0);
        console.log('Rechazo motivado, revisión histórica y cierre del acceso anterior verificados.');

        await iniciar(medico);
        const ruta = base+'cobertura-medicacion';
        await paciente.goto(ruta);
        const fila = paciente.locator('details[data-valor=Pendiente]').filter({hasText:'Muestra de ensayo'});
        assert.equal(await fila.count(),1);
        assert.equal(await fila.locator('form').count(),0);
        await recepcion.goto(ruta);
        const pendiente = recepcion.locator('details[data-valor=Pendiente]').filter({hasText:'Muestra de ensayo'});
        await pendiente.locator('summary').click();
        await pendiente.locator('[name=resultado]').selectOption('Rechazada');
        await pendiente.locator('[name=motivo]').fill('Ensayo de rechazo');
        assert.equal(await enviar(recepcion,pendiente.locator('button')),303);
        await paciente.reload();
        const rechazo = paciente.locator('[data-valor=Rechazada]').filter({hasText:'Ensayo de rechazo'}).first();
        await rechazo.locator('summary').click();
        assert.match(await rechazo.innerText(),/Ensayo de rechazo/);
        await iniciar(medico);
        for (const p of [admin,recepcion]) {
            await p.goto(ruta);
            const fila = p.locator('details[data-valor=Pendiente]').filter({hasText:'Muestra de ensayo'});
            await fila.locator('summary').click();
            assert.match(await fila.innerText(),/DEMO-0000/);
            assert.doesNotMatch(await fila.innerText(),/Consulta ficticia de demostración/);
            await fila.locator('[name=resultado]').selectOption('Autorizada');
            assert.equal(await fila.locator('form').evaluate(f=>f.checkValidity()),false);
            await fila.locator('[name=referencia]').fill((p===admin?'ADM-':'REC-')+codigo);
        }
        const sesiones = [admin,recepcion];
        const estados = await Promise.all(sesiones.map(p=>enviar(p,p.locator('details[open] button'))));
        const ganador = estados.indexOf(303);
        assert.deepEqual([...estados].sort(),[200,303]);
        assert.match(await sesiones[estados.indexOf(200)].locator('.aviso.mal').first().innerText(),/ya resuelta/);
        await paciente.reload();
        await paciente.setViewportSize({width:375,height:812});
        await paciente.selectOption('[data-estado]','Autorizada');
        const autorizada = paciente.locator('details[data-fila]:visible').filter({hasText:'Muestra de ensayo'});
        assert.equal(await autorizada.count(),1);
        await autorizada.locator('summary').click();
        assert.ok((await autorizada.innerText()).includes((ganador===0?'ADM-':'REC-')+codigo));
        assert.equal(await paciente.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
        console.log('Solicitud, rechazo, nueva gestión, respuesta simultánea y portal móvil comprobados.');
        await admin.goto(base+'medicamentos?seccion=catalogo');
        const muestra = admin.locator('details.entidad').filter({hasText:'Muestra de ensayo'});
        await muestra.locator('summary').click();
        await muestra.locator('[name=motivo]').fill('Suspensión de prueba');
        assert.equal(await enviar(admin,muestra.locator('button')),303);
        await admin.goto(base+'medicamentos?seccion=catalogo');
        await muestra.locator('summary').click();
        assert.match(await muestra.innerText(),/Suspendida/);
        assert.equal(await enviar(admin,muestra.getByRole('button',{name:'Solicitar reactivación'})),303);
        await medico.goto(base+'medicamentos?seccion=pendientes');
        const vuelta = medico.locator('details.entidad').filter({hasText:'Muestra de ensayo'});
        await vuelta.locator('summary').click();
        await vuelta.locator('[name=decision]').selectOption('Aprobada');
        assert.equal(await enviar(medico,vuelta.locator('button')),303);
        await paciente.goto(ruta);
        const revisar = paciente.locator('[data-valor=Revisar]').filter({hasText:codigo});
        await revisar.locator('summary').click();
        assert.match(await revisar.innerText(),/Revisá la afiliación/);
        await paciente.goto(base+'mi-historia-clinica');
        assert.equal(await paciente.locator('details.entidad').filter({hasText:'Muestra de ensayo'}).count(),1);
        assert.deepEqual(errores,[]);
        console.log('Reactivación del catálogo sin reutilizar la autorización y conservación de la historia comprobadas.');
    } finally {
        await navegador.close();
    }
}
probar().catch(e=>{ console.error(e); process.exitCode=1; });
