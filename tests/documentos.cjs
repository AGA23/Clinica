'use strict';
const assert = require('node:assert/strict');
const {randomBytes} = require('node:crypto');
const {chromium} = require('playwright');

async function probar() {
    if (process.env.CLINICA_PRUEBA !== '1' || !process.env.CLAVE_DEMO) throw Error('Solo para demostración.');
    const base = 'http://127.0.0.1:' + Number(process.env.PUERTO || 3000) + '/clinica/';
    const navegador = await chromium.launch({executablePath:process.env.CHROMIUM || undefined});
    const errores = [];
    async function ingresar(usuario) {
        const p = await navegador.newPage();
        p.setDefaultTimeout(8500);
        p.on('pageerror', e => errores.push(e.message));
        await p.goto(base);
        await p.fill('[name=usuario-Ing]',usuario);
        await p.fill('[name=clave-Ing]',process.env.CLAVE_DEMO);
        await p.click('.ancho');
        await p.locator('.agenda').waitFor();
        return p;
    }
    try {
        const paciente = await ingresar('paciente');
        const medico = await ingresar('doctor');
        const recepcion = await ingresar('secretario');
        const admin = await ingresar('admin');
        const visitante = await navegador.newPage();
        await paciente.goto(base+'mi-historia-clinica');
        await medico.goto(base+'historia-clinica');
        const otra = medico.locator('details.entidad').filter({hasText:'Martín Peralta'});
        const propia = medico.locator('details.entidad').filter({hasText:'Lucía Acosta'});
        for (const tipo of ['certificado','orden','receta']) {
            const enlace = 'a[href^="generar_documento.php?tipo='+tipo+'&"]';
            const ruta = await paciente.locator(enlace).getAttribute('href');
            assert.equal(ruta,await propia.locator(enlace).getAttribute('href'));
            for (const p of [medico,paciente]) {
                const res = await p.request.get(base+ruta);
                assert.equal(res.status(),200);
                assert.equal(res.headers()['content-type'],'application/pdf');
                assert.match(res.headers()['cache-control'],/no-store/);
                assert.match(res.headers()['content-disposition'],/attachment/);
                const pdf = await res.body();
                assert.equal(pdf.subarray(0,5).toString(),'%PDF-');
                assert.equal(pdf.subarray(-12).toString().trim().slice(-5),'%%EOF');
            }
            const ajena = await otra.locator(enlace).getAttribute('href');
            assert.equal((await paciente.request.get(base+ajena)).status(),404);
            for (const p of [admin,recepcion]) assert.equal((await p.request.get(base+ruta)).status(),403);
            assert.equal((await visitante.request.get(base+ruta)).status(),401);
        }
        const dato = 'Dato de prueba '+randomBytes(5).toString('hex');
        await paciente.click('[data-abrir=antecedente]');
        await paciente.selectOption('#antecedente [name=tipo]','antecedente');
        await paciente.fill('#antecedente [name=nombre]',dato);
        await Promise.all([paciente.waitForNavigation(),paciente.click('#antecedente button.boton')]);
        const fila = paciente.locator('.antecedentes p').filter({hasText:dato});
        await fila.waitFor();
        assert.match(await fila.innerText(),/Sin verificar/);
        assert.deepEqual(errores,[]);
        console.log('Seis transcripciones PDF, doce accesos denegados y un antecedente del titular verificados.');
    } finally {
        await navegador.close();
    }
}
probar().catch(e=>{ console.error(e); process.exitCode=1; });
