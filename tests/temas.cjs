'use strict';
const assert = require('node:assert/strict');
const { chromium } = require('playwright');

async function probar() {
    if (process.env.CLINICA_PRUEBA !== '1' || !process.env.CLAVE_DEMO) {
        throw new Error('Se necesita una instalación de demostración.');
    }
    const base = 'http://127.0.0.1:' + Number(process.env.PUERTO || 3000) + '/clinica/';
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM || undefined });
    try {
        const contexto = await browser.newContext({ colorScheme: 'dark' });
        const pagina = await contexto.newPage();
        const errores = [];
        pagina.on('pageerror', error => errores.push(error.message));
        pagina.setDefaultTimeout(7000);

        async function verificar(tema, tab = pagina) {
            await tab.locator('html[data-tema="' + tema + '"] [data-elegir-tema="' + tema + '"][aria-pressed=true]').waitFor();
            assert.equal(await tab.locator('.temas button[aria-pressed=true]').count(), 1);
            assert.equal(await tab.evaluate(() => getComputedStyle(document.documentElement).colorScheme),
                tema === 'oscuro' ? 'dark' : 'light');
        }

        async function verificarCeleste(selector) {
            const rgb = await pagina.locator(selector).first().evaluate(el => getComputedStyle(el).backgroundColor);
            const [r,g,b] = rgb.match(/\d+/g).map(Number);
            assert.ok(r < g && g < b && b-r >= 15, selector + ' ' + rgb);
        }
        await pagina.goto(base);
        await verificar('oscuro');
        await pagina.emulateMedia({ colorScheme: 'light' });
        await verificar('claro');
        await verificarCeleste('.ingreso');
        await verificarCeleste('[name=usuario-Ing]');
        await pagina.getByRole('button', { name: 'Modo oscuro' }).press('Enter');
        await pagina.reload();
        await verificar('oscuro');
        await pagina.fill('[name=usuario-Ing]', 'admin');
        await pagina.fill('[name=clave-Ing]', process.env.CLAVE_DEMO);
        await pagina.click('button.ancho');
        await pagina.waitForSelector('.lateral');
        await verificar('oscuro');
        const otra = await contexto.newPage();
        await otra.goto(base + 'perfil');
        await pagina.click('[data-elegir-tema=claro]');
        await verificar('claro', otra);
        await otra.close();
        await verificarCeleste('body');
        await verificarCeleste('.agenda');
        await verificarCeleste('.metricas');
        await pagina.locator('.selva .tucan').waitFor();
        const filas = pagina.locator('.turno');
        if (await filas.count()) {
            const espera = pagina.locator('[data-resumen="En Espera"]');
            const total = await filas.count();
            await espera.press('Enter');
            assert.equal(await pagina.inputValue('[data-estado]'),'En Espera');
            assert.equal(await pagina.locator('.turno:visible').count(),Number(await espera.locator('strong').innerText()));
            await pagina.fill('[data-filtro]','ZZZ-FILTRO-INEXISTENTE');
            await pagina.locator('[data-sin-resultados]').waitFor();
            await espera.click();
            assert.equal(await pagina.locator('.turno:visible').count(),0);
            await pagina.fill('[data-filtro]','');
            assert.equal(await pagina.locator('.turno:visible').count(),total);
            await pagina.selectOption('[data-estado]','En Curso');
            assert.equal(await pagina.getAttribute('[data-resumen="En Curso"]','aria-pressed'),'true');
            await pagina.click('[data-resumen=""]');
            assert.equal(await pagina.locator('.turno:visible').count(),total);
        } else {
            assert.equal(await pagina.locator('[data-resumen]:disabled').count(),4);
        }

        await pagina.goto(base + 'reportes');
        const graficos = pagina.frames().filter(f => f.parentFrame());
        assert.ok(graficos.length > 0);
        for (const tema of ['oscuro', 'claro']) {
            await pagina.click('[data-elegir-tema=' + tema + ']');
            const detalle = await pagina.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue('--detalle').trim());
            const fondo = await pagina.locator('.filter-box').evaluate(el => getComputedStyle(el).backgroundColor);
            for (const marco of graficos) {
                await marco.waitForFunction(color => Chart.defaults.color === color, detalle);
                assert.equal(await marco.evaluate(() => getComputedStyle(document.body).backgroundColor), fondo);
            }
        }

        await pagina.setViewportSize({width: 375, height: 812});
        for (const ruta of ['inicio', 'calendario', 'obras-sociales', 'pacientes', 'perfil', 'doctores', 'reportes', 'plantillas-correo']) {
            await pagina.goto(base + ruta);
            for (const tema of ['oscuro', 'claro']) {
                await pagina.click('[data-elegir-tema=' + tema + ']');
                await verificar(tema);
                assert.ok(await pagina.evaluate(() => document.documentElement.scrollWidth <= innerWidth), ruta);
            }
        }
        await pagina.click('[data-elegir-tema=oscuro]');
        await pagina.click('[aria-label="Menú"]');
        assert.ok(await pagina.locator('main').evaluate(el => el.inert));
        await pagina.keyboard.press('Escape');
        assert.ok(await pagina.locator('.hamburguesa').evaluate(el => document.activeElement === el));
        await pagina.click('[aria-label="Menú"]');
        await pagina.click('button[title="Cerrar sesión"]');
        await pagina.waitForSelector('.ingreso');
        await verificar('oscuro');
        assert.deepEqual(errores, []);
        console.log('Apariencia, teclado, persistencia, sincronización, gráficos y vista móvil verificados.');
    } finally {
        await browser.close();
    }
}

probar().catch(error => { console.error(error); process.exitCode = 1; });
