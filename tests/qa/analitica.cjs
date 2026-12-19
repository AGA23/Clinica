'use strict';
// Exclusivo del entorno desechable de tests/qa/analitica.sh.
const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const { CLINICA_PRUEBA, PUERTO, CLAVE_DEMO, QA } = process.env;
async function probar(){
    if (CLINICA_PRUEBA !== '1' || !CLAVE_DEMO || !QA || !Number(PUERTO)) throw Error('Falta entorno de ensayo');
    const base='http://127.0.0.1:'+Number(PUERTO)+'/clinica/';
    const nav=await chromium.launch({executablePath:process.env.CHROMIUM || undefined});
    try {
        const p=await nav.newPage({viewport:{width:1440,height:940}});
        p.setDefaultTimeout(7500);
        await p.goto(base);
        await p.fill('[name=usuario-Ing]','admin');
        await p.fill('[name=clave-Ing]',CLAVE_DEMO);
        await p.click('button.ancho');
        await p.locator('main .agenda').waitFor();
        await p.goto(base+'exportar-reportes');
        const hoy=await p.inputValue('#export-fecha-hasta');
        const url=base+'reportes?fecha_desde='+hoy+'&fecha_hasta='+hoy;
        const toma=async n=>p.screenshot({path:QA+'/'+n+'.jpg',type:'jpeg',quality:91,animations:'disabled'});
        await p.goto(url);
        await p.waitForTimeout(800);
        await toma('tablero');
        fs.writeFileSync(QA+'/tablero.txt', await p.locator('main').innerText());
        console.log('Gráficos previstos',await p.locator('main iframe').count());
        for(const [i,n] of [[0,'graficos'],[3,'ausentismo'],[5,'esperas']]){
            await p.locator('main iframe').nth(i).evaluate(x=>x.scrollIntoView({block:'center'}));
            await p.waitForTimeout(550);
            await toma(n);
        }
        for(const [boton,n] of [['[data-ranking=doctores]','doctores'],['[data-ranking=pacientes]','pacientes'],['#ver-medicamentos','medicamentos']]){
            if(!await p.locator(boton).count()){ console.log(n,'sin control visible');continue; }
            await p.click(boton);
            await p.waitForTimeout(1050);
            await toma(n);
            const visible=await p.locator('.modal.show').count();
            console.log(n,visible?'Diálogo abierto':'Sin diálogo');
            if(visible) {
                fs.writeFileSync(QA+'/'+n+'.txt',await p.locator('.modal.show').first().innerText());
                await p.keyboard.press('Escape');
                await p.locator('.modal-backdrop').waitFor({state:'detached'});
            }
        }
        const api=base+'index.php?url=exportar-reportes&action=exportar_excel&';
        for(const [nombre,params,estado] of [
            ['dia','fecha_desde='+hoy+'&fecha_hasta='+hoy,200],
            ['mes','mes='+hoy.slice(0,7),200],
            ['inverso','fecha_desde=2025-06-02&fecha_hasta=2025-06-01',400],
            ['vacio','fecha_desde=2001-01-01&fecha_hasta=2001-01-02',404]
        ]){
            const r=await p.request.get(api+params);
            console.log(nombre,r.status());
            assert.equal(r.status(),estado);
            if(estado===200)fs.writeFileSync(QA+'/'+nombre+'.xlsx',await r.body());
        }
        await p.goto(base+'exportar-reportes');
        const [resp]=await Promise.all([p.waitForResponse(r=>r.request().method()==='POST' && r.url().includes('exportar-reportes')),p.click('[name=generar_reporte_mensual]')]);
        console.log('Guardar mensual',resp.status());
    } finally {await nav.close();}
}
probar().catch(e=>{console.error(e); process.exitCode=1;});
