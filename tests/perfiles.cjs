'use strict';
const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const compartidas = ['inicio','calendario'];
const recepcion = ['pacientes','obras-sociales'];
const gestion = ['reportes','doctores','consultorios','secretarios','tratamientos','medicamentos',
    'admins','auditoria','clinica','plantillas-correo','plantillas-documentos','exportar-reportes'];
const menus = {
    admin: [...compartidas,...recepcion,'solicitudes',...gestion],
    secretario: [...compartidas,...recepcion],
    doctor: [...compartidas,'historia-clinica','medicamentos'],
    paciente: [...compartidas,'historial','mi-historia-clinica','coberturas','solicitudes']
};
for (const rutas of Object.values(menus)) rutas.push('cobertura-medicacion');
const base = 'http://127.0.0.1:' + Number(process.env.PUERTO || 3000) + '/clinica/';

async function probarModal(p, boton) {
    await boton.click();
    const modal = p.locator('.modal.show');
    await modal.waitFor();
    await p.waitForFunction(() => document.activeElement?.closest('.modal.show'));
    await p.keyboard.press('Escape');
    await p.locator('.modal-backdrop').waitFor({state:'detached'});
    await modal.waitFor({state:'hidden'});
}

async function probar() {
    if (process.env.CLINICA_PRUEBA !== '1' || !process.env.CLAVE_DEMO) throw Error('Usar la base de demostración.');
    const navegador = await chromium.launch({ executablePath: process.env.CHROMIUM || undefined });
    const errores = [];
    let vistas = 0, denegadas = 0, dialogos = 0;
    try {
        for (const [user, rutas] of Object.entries(menus)) {
            const p = await navegador.newPage({viewport:{width:1440,height:940}});
            p.setDefaultTimeout(6000);
            let ruta = 'acceso';
            p.on('pageerror', e => errores.push([user,ruta,e.message]));
            p.on('response', r => {
                if (r.status() >= 400 && !r.url().startsWith('data:')) errores.push([user,ruta,r.status(),new URL(r.url()).pathname]);
            });
            p.on('dialog', async d => { errores.push([user,ruta,d.type()]); await d.dismiss(); });
            await p.goto(base);
            await p.fill('[name=usuario-Ing]', user);
            await p.fill('[name=clave-Ing]', process.env.CLAVE_DEMO);
            await p.click('button.ancho');
            await p.waitForSelector('.lateral nav');
            assert.deepEqual(await p.locator('.lateral nav a').evaluateAll(links => links.map(a => a.getAttribute('href'))), rutas);
            for (const prohibida of new Set(Object.values(menus).flat())) {
                if (rutas.includes(prohibida)) continue;
                const r = await p.request.get(base + prohibida, {maxRedirects:0});
                assert.equal(r.status(),403,user+' '+prohibida);
                denegadas++;
            }
            for (ruta of [...rutas,'perfil']) {
                if (process.env.DETALLE) console.log(user,ruta);
                const res = await p.goto(base+ruta,{timeout:15000});
                assert.equal(res.status(),200,ruta);
                assert.ok(res.headers()['content-security-policy']?.includes("frame-ancestors 'none'"));
                await p.evaluate(() => document.fonts.ready);
                const problemas = await p.evaluate(() => {
                    const faltan = [];
                    if (document.querySelectorAll('main h1').length !== 1) faltan.push('título');
                    for (const el of document.querySelectorAll('[data-abrir],[data-bs-target]')) {
                        const id = el.dataset.abrir || el.dataset.bsTarget.slice(1);
                        if (!document.getElementById(id)) faltan.push('destino '+id);
                    }
                    for (const f of document.forms) {
                        if (f.method === 'post' && !f.elements.csrf_token?.value) faltan.push('token POST');
                    }
                    if (document.querySelector('svg.ico:empty')) faltan.push('ícono sin dibujo');
                    if (document.querySelector('[data-toggle],[data-target],[data-dismiss]')) faltan.push('atributos antiguos');
                    if (document.querySelector('.heredado') && (!window.bootstrap?.Modal?.VERSION.startsWith('5.') ||
                        !window.adminlte || !window.DataTable?.version.startsWith('2.'))) faltan.push('bibliotecas del panel');
                    if (document.querySelector('.dt-responsive') && !document.querySelector('.dt-container')) faltan.push('tabla sin inicializar');
                    return faltan;
                });
                if (problemas.length) errores.push([user,ruta,...problemas]);
                const alta = p.locator('header [data-bs-toggle=modal]');
                if (await alta.count()) {
                    await probarModal(p, alta);
                    dialogos++;
                }
                if (ruta === 'reportes') {
                    for (const selector of ['[data-ranking=doctores]','[data-ranking=pacientes]','#ver-medicamentos']) {
                        const peticiones = [];
                        const registrar = req => { if (req.url().endsWith('Ajax/reportesA.php')) peticiones.push(req); };
                        p.on('request',registrar);
                        await probarModal(p,p.locator(selector));
                        p.off('request',registrar);
                        assert.equal(peticiones.length,1,selector);
                        const datos = await (await peticiones[0].response()).json();
                        assert.equal(datos.success,true, selector);
                        dialogos++;
                    }
                }
                if (ruta === 'doctores') {
                    for (const boton of ['.btn-editar-doctor','.btn-gestionar-horarios','.btn-asignar-tratamientos']) {
                        await probarModal(p, p.locator(boton).first());
                        dialogos++;
                    }
                }
                for (const [width,tema] of [[375,'oscuro'],[1440,'claro']]) {
                    await p.setViewportSize({width,height:900});
                    await p.click('[data-elegir-tema='+tema+']');
                    const correcto = await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth);
                    if (!correcto) errores.push([user,ruta,width,'desborde']);
                }
                vistas++;
            }
            console.log(user, rutas.length+1, 'pantallas');
            await p.click('button[title="Cerrar sesión"]');
            await p.waitForSelector('.ingreso');
            assert.equal(await p.locator('.lateral').count(),0);
            await p.close();
        }
        console.log({vistas,denegadas,dialogos});
        assert.deepEqual(errores,[]);
    } finally {
        await navegador.close();
    }
}
probar().catch(e => { console.error(e); process.exitCode = 1; });
