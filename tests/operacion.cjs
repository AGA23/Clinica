'use strict';
// Usa cuentas locales de tests/demo.php, un paciente sintético nuevo y un turno futuro.
const assert = require('node:assert/strict');
const {randomBytes} = require('node:crypto');
const {chromium} = require('playwright');

const base = 'http://127.0.0.1:' + Number(process.env.PUERTO || 3000) + '/clinica/';
async function probar() {
    if (process.env.CLINICA_PRUEBA !== '1' || !process.env.CLAVE_DEMO) throw new Error('Solo para demostración.');
    const navegador = await chromium.launch({executablePath:process.env.CHROMIUM || undefined});
    const errores = [];
    const codigo = randomBytes(6).toString('hex');
    const usuario = 'demo'+codigo;
    const clave = randomBytes(20).toString('hex');
    const nueva = randomBytes(20).toString('hex');
    async function entrar(nombre, password = process.env.CLAVE_DEMO) {
        const p = await navegador.newPage({viewport:{width:1320,height:880}});
        p.setDefaultTimeout(8500);
        p.on('pageerror', e => errores.push(e.message));
        p.on('dialog', d => d.type()==='confirm' ? d.accept() : d.dismiss());
        const res = await p.goto(base);
        assert.match(res.headers()['cache-control'],/no-store/);
        assert.equal(res.headers()['x-content-type-options'],'nosniff');
        assert.equal(res.headers()['x-frame-options'],'DENY');
        assert.equal(res.headers()['referrer-policy'],'no-referrer');
        assert.match(res.headers()['content-security-policy'],/frame-ancestors 'none'/);
        const sesion = (await p.context().cookies()).find(c=>c.name==='clinica');
        assert.ok(sesion?.httpOnly && sesion.sameSite==='Lax');
        await p.fill('[name=usuario-Ing]',nombre);
        await p.fill('[name=clave-Ing]',password);
        await p.click('.ancho');
        await p.waitForSelector('main .agenda');
        const iniciada = (await p.context().cookies()).find(c=>c.name==='clinica');
        assert.ok(iniciada?.httpOnly && iniciada.sameSite==='Lax' && iniciada.value!==sesion.value);
        return p;
    }
    async function guardar(p, boton) {
        await Promise.all([p.waitForNavigation(),p.click(boton)]);
        assert.equal(await p.locator('.aviso.mal').count(),0,boton);
    }
    try {
        const admin = await entrar('admin');
        const recepcion = await entrar('secretario');
        await admin.goto(base+'pacientes');
        await admin.click('[data-abrir=editar]');
        await admin.fill('#editar [name=nombre]','Prueba');
        await admin.fill('#editar [name=apellido]','Turnos'+codigo);
        await admin.selectOption('#editar [name=tipo_documento]','Otro');
        await admin.fill('#editar [name=numero_documento]',codigo);
        await guardar(admin,'#editar button.boton');
        const ficha = admin.url();
        await recepcion.goto(ficha);
        assert.equal(await recepcion.locator('[data-abrir=portal]').count(),0);
        await admin.click('[data-abrir=portal]');
        await admin.fill('#portal [name=usuario]',usuario);
        await admin.fill('#portal [name=email]',usuario+'@example.invalid');
        await admin.fill('#portal [name=clave]',clave);
        await guardar(admin,'#portal button.boton');
        const paciente = await entrar(usuario,clave);
        const segunda = await entrar(usuario,clave);
        await paciente.goto(base+'perfil');
        for (const estado of ['1','0']) {
            assert.equal(await paciente.inputValue('[name=recordatorios]'),estado);
            await guardar(paciente,'form:has([name=recordatorios]) button');
        }
        assert.equal(await paciente.inputValue('[name=recordatorios]'),'1');
        await paciente.fill('[name=actual]',clave);
        await paciente.fill('[name=nueva]',nueva);
        await guardar(paciente,'form:has([name=nueva]) button');
        await paciente.waitForSelector('.ingreso [role=status]');
        await segunda.goto(base+'perfil');
        assert.equal(await segunda.locator('main.ingreso').count(),1);
        const portal = await entrar(usuario,nueva);
        console.log('Portal, preferencias y cierre de sesiones tras el cambio de contraseña verificados.');

        const dia = new Date(await portal.locator('#form-turno [name=fecha]').getAttribute('min')+'T12:00:00Z');
        dia.setUTCDate(dia.getUTCDate()+28);
        while ([6,0].includes(dia.getUTCDay())) dia.setUTCDate(dia.getUTCDate()+1);
        const fecha = dia.toISOString().slice(0,10);
        await recepcion.goto(ficha);
        const enlace = await recepcion.locator('a.boton[href^=calendario]').getAttribute('href');
        await recepcion.route('**/opciones', ruta => ruta.abort(), {times:1});
        await recepcion.goto(base+enlace);
        await recepcion.waitForSelector('[data-reintentar]:visible');
        assert.ok(await recepcion.locator('#form-turno [type=submit]').isDisabled());
        await recepcion.click('[data-reintentar]');
        await recepcion.waitForSelector('#form-turno option[value=particular]',{state:'attached'});
        await portal.click('[data-abrir=reservar]');
        await admin.goto(base+'calendario');
        await admin.click('[data-abrir=reservar]');
        await admin.fill('#form-turno [data-buscar]',codigo);
        const listado = admin.locator('#form-turno [name=paciente]');
        await listado.locator('option:nth-child(2)').waitFor({state:'attached'});
        await listado.selectOption({index:1});
        for (const p of [recepcion,portal,admin]) {
            const form = p.locator('#form-turno');
            const profesional = form.locator('[name=doctor] option').filter({hasText:/Clara Molina|Doctor Demo/}).first();
            await form.locator('[name=doctor]').selectOption(await profesional.getAttribute('value'));
            const cargada = p.waitForResponse(r => r.url().endsWith('/opciones') && r.request().postData()?.includes('accion=horarios')
                && r.request().postData().includes(fecha));
            await form.locator('[name=fecha]').fill(fecha);
            await cargada;
            await form.locator('[name=hora] option:nth-child(2)').waitFor({state:'attached'});
            await form.locator('[name=hora]').selectOption({index:1});
            await form.locator('[name=cobertura]').selectOption('particular');
        }
        const selector = '#form-turno [name=hora]';
        const hora = await portal.inputValue(selector);
        assert.equal(hora,await recepcion.inputValue(selector));
        const idPaciente = await portal.inputValue('#form-turno [name=paciente]');
        async function intentarReserva(p) {
            const enviada = p.waitForResponse(r => r.request().isNavigationRequest() && r.request().method()==='POST');
            await p.click('#form-turno button[type=submit]');
            const status = (await enviada).status();
            if (status===200) {
                const form = p.locator('dialog[open] #form-turno');
                await form.locator('.aviso.mal').waitFor();
                await form.locator('[name=hora] option:nth-child(2)').waitFor({state:'attached'});
                assert.equal(await form.locator('[name=fecha]').inputValue(),fecha);
                assert.equal(await form.locator('[name=paciente]').inputValue(),idPaciente);
                assert.equal(await form.locator('[name=cobertura]').inputValue(),'particular');
                assert.equal(await form.locator('[name=hora]').inputValue(),'');
                assert.equal(await form.locator('[name=hora] option[value="'+hora+'"]').count(),0);
            }
            return status;
        }
        const codigos = await Promise.all([recepcion,portal].map(intentarReserva));
        assert.deepEqual(codigos.sort(),[200,303]);
        // Administración había seleccionado al paciente con el buscador antes de la reserva.
        assert.equal(await intentarReserva(admin),200);
        assert.match(await listado.locator('option:checked').innerText(),new RegExp(codigo));
        await recepcion.goto(base+'calendario?fecha='+fecha);
        const fila = recepcion.locator('.turno').filter({hasText:'Turnos'+codigo});
        assert.equal(await fila.count(),1);
        await fila.click();
        await recepcion.click('dialog[open] .cancelacion summary');
        await recepcion.fill('dialog[open] [name=motivo]','Prueba de simultaneidad');
        await guardar(recepcion,'dialog[open] .cancelacion button');
        assert.equal(await fila.getAttribute('data-valor'),'Cancelada');
        assert.deepEqual(errores,[]);
        console.log('Reintento de red y dos reservas simultáneas verificadas. Solo se guardó un turno.');
    } finally {
        await navegador.close();
    }
}
probar().catch(e => { console.error(e); process.exitCode=1; });
