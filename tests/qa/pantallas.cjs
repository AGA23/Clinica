'use strict';
const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const menus = require('./menus.cjs');

const dir = process.env.QA;
const puerto = Number(process.env.PUERTO);
const base = 'http://127.0.0.1:' + puerto + '/clinica/';
const ventanas = [[1440,900,'claro'], [768,1024,'claro'], [375,812,'oscuro'], [320,760,'oscuro']];
const informe = {results:[], errores:[], dialogos:[], tablas:[], revisiones:[]};

function guardar() {
    fs.writeFileSync(dir + '/data/inspeccion.json', JSON.stringify(informe, null, 2));
}

function capturar(p, id) {
    return p.screenshot({path:dir + '/img/' + id + '.jpg', type:'jpeg', quality:88, animations:'disabled'});
}

// Se evalúa en la página. El desborde global y el de las tablas se miden por separado.
async function medirPagina() {
    await document.fonts.ready;
    await Promise.all([...document.images].map(img => img.decode().catch(() => {})));
    await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    const visible = x => x.getClientRects().length && getComputedStyle(x).visibility !== 'hidden'
        && x.getBoundingClientRect().width > 0;
    const selector = 'main input:not([type=hidden]),main select,main textarea,main button,main a[href]';
    const controles = [...document.querySelectorAll(selector)].filter(visible);
    const truncados = controles.filter(x => ['BUTTON','A'].includes(x.tagName) &&
        x.clientWidth > 0 && x.scrollWidth > x.clientWidth + 3);
    return {
        titulo:document.querySelector('main h1')?.textContent.trim(),
        tema:document.documentElement.dataset.tema,
        ancho:innerWidth,
        desborde:document.documentElement.scrollWidth - innerWidth,
        controles:controles.length,
        truncados:truncados.map(x => x.innerText.slice(0,50)).slice(0,8),
        imagenesRotas:[...document.images].filter(x => visible(x) && x.complete && !x.naturalWidth).length
    };
}

function medirTablas(main) {
    return [...main.querySelectorAll('*')].filter(x =>
        x.clientWidth && x.scrollWidth > x.clientWidth + 3 && x.querySelector('table') &&
        ['auto','scroll'].includes(getComputedStyle(x).overflowX)
    ).map(x => {
        const visible = x.clientWidth, contenido = x.scrollWidth, inicial = x.scrollLeft;
        x.scrollLeft = contenido;
        const desplazado = x.scrollLeft;
        x.scrollLeft = inicial;
        return {visible,contenido,desplazado};
    });
}

async function revisarAlta(p, ruta) {
    const alta = p.locator('header [data-bs-toggle=modal]');
    if (!(await alta.count())) return;
    await alta.click();
    const modal = p.locator('.modal.show');
    await modal.waitFor();
    await p.waitForFunction(() => document.activeElement?.closest('.modal.show'));
    const sinNombre = await modal.getByRole('textbox', {name:'',exact:true})
        .evaluateAll(xs => xs.map(x => x.name || x.id || x.tagName));
    const rotulos = await modal.locator('label:visible').evaluateAll(xs => ({
        total:xs.length, sinAsociar:xs.filter(x => !x.control).length
    }));
    informe.dialogos.push({ruta,rotulos,sinNombre});
    await capturar(p, 'alta_' + ruta);
    await p.keyboard.press('Escape');
    await modal.waitFor({state:'hidden'});
    await p.locator('.modal-backdrop').waitFor({state:'detached'});
}

async function inspeccion(p, perfil, ruta, status) {
    for (const [width,height,tema] of ventanas) {
        await p.setViewportSize({width,height});
        if (await p.locator('html').getAttribute('data-tema') !== tema) {
            await p.locator('[data-elegir-tema=' + tema + ']').first().click();
        }
        const id = perfil + '_' + ruta + '_' + width;
        const info = await p.evaluate(medirPagina);
        informe.results.push({id,perfil,ruta,status,...info});
        assert.equal(info.ancho, width, id);
        assert.equal(info.tema, tema, id);
        assert.equal(info.desborde, 0, id);
        assert.equal(info.imagenesRotas, 0, id);
        if ([1440,375].includes(width)) await capturar(p, id);
        if (width === 375 && perfil === 'admin') {
            const areas = await p.locator('main').evaluate(medirTablas);
            if (areas.length) informe.tablas.push({ruta,areas});
        }
        if (width === 1440 && ['medicamentos','obras-sociales','cobertura-medicacion'].includes(ruta)) {
            const sinNombre = await p.locator('main').getByRole('button',{name:'',exact:true}).count();
            informe.revisiones.push({perfil,ruta,sinNombre});
        }
        if (width === 1440 && perfil === 'admin') await revisarAlta(p, ruta);
    }
    guardar();
}

async function probar() {
    if (process.env.CLINICA_PRUEBA !== '1' || !process.env.CLAVE_DEMO || !dir || !puerto) {
        throw Error('Usar tests/verificar.sh con CLINICA_EVIDENCIA=1.');
    }
    const navegador = await chromium.launch({executablePath:process.env.CHROMIUM || undefined});
    const escritorio = {width:1440,height:900};
    try {
        for (const [perfil,rutas] of Object.entries(menus)) {
            const p = await navegador.newPage({viewport:escritorio});
            p.setDefaultTimeout(10000);
            p.on('pageerror', e => informe.errores.push([perfil,new URL(p.url()).pathname,e.message]));
            p.on('response', r => {
                if (r.status() >= 400) informe.errores.push([perfil,new URL(r.url()).pathname,r.status()]);
            });
            const login = await p.goto(base);
            assert.equal(login.status(), 200);
            if (perfil === 'admin') await inspeccion(p, 'publico', 'ingreso', login.status());
            await p.setViewportSize(escritorio);
            await p.fill('[name=usuario-Ing]', perfil);
            await p.fill('[name=clave-Ing]', process.env.CLAVE_DEMO);
            await p.click('.ancho');
            await p.locator('.agenda').waitFor();
            for (const ruta of [...rutas,'perfil']) {
                await p.setViewportSize(escritorio);
                const res = await p.goto(base + ruta);
                assert.equal(res.status(), 200, ruta);
                await inspeccion(p, perfil, ruta, res.status());
            }
            await p.close();
            console.log('Inspección visual', perfil, rutas.length + 1);
        }
        assert.deepEqual(informe.errores, []);
        const vistas = 1 + Object.values(menus).reduce((n,rutas) => n + rutas.length + 1, 0);
        assert.equal(informe.results.length, ventanas.length * vistas);
        // Las etiquetas y el desplazamiento interno requieren interpretación.
        console.log(informe.results.length,'mediciones y',informe.dialogos.length,'formularios registrados.');
    } finally {
        guardar();
        await navegador.close();
    }
}
probar().catch(e => { console.error(e); process.exitCode = 1; });
