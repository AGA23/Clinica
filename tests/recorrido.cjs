const {chromium}=require('playwright');
const assert=require('node:assert/strict');
(async()=>{
if (process.env.CLINICA_PRUEBA !== '1' || !process.env.CLAVE_DEMO) throw Error('Solo para una instalación de demostración.');
const b=await chromium.launch({executablePath:process.env.CHROMIUM || undefined});
const base='http://127.0.0.1:'+Number(process.env.PUERTO || 3000)+'/clinica/';
const clave=process.env.CLAVE_DEMO;
const hoy=new Date(Date.now()-10800000);
const manana=new Date(+hoy+86400000);while([0,6].includes(manana.getUTCDay()))manana.setUTCDate(manana.getUTCDate()+1);
const dia=manana.toISOString().slice(0,10);
const error=[];
async function login(user){
 const p=await b.newPage({viewport:{width:1440,height:940}});
 p.setDefaultTimeout(9000);
 p.on('pageerror',e=>error.push(e.message));
 p.on('dialog',d=>d.accept());
 await p.goto(base);
 await p.locator('[name=usuario-Ing]').fill(user);
 await p.locator('[name=clave-Ing]').fill(clave);
 await p.click('button.ancho');
 await p.waitForSelector('.lateral');
 console.log('Acceso',user);
 return p;
}
async function submit(p,f) {
 await Promise.all([p.waitForNavigation(),f.locator('button.boton').last().click()]);
 const alert=await p.locator('.aviso').first().textContent({timeout:800}).catch(()=>p.locator('body').innerText().then(t=>t.slice(0,230)));
 console.log(alert);
 if(await p.locator('.aviso.mal').count())throw new Error(alert);
}
const p=await login('admin');
const codigo=Date.now().toString().slice(-6);
const nombre='Salud del Sur '+codigo;
await p.goto(base+'obras-sociales');
await p.click('[data-abrir=obra-0]');
let f=p.locator('#obra-0 form');
await f.locator('[name=nombre]').fill(nombre);
await f.locator('[name=sigla]').fill('SDS');
await f.locator('[name=cuit]').fill('30-50001091-3');
await Promise.all([p.waitForNavigation(),f.locator('button.boton').last().click()]);
await p.waitForSelector('#obra-0[open] .aviso.mal');
assert.equal(await f.locator('[name=nombre]').inputValue(),nombre);
await f.locator('[name=cuit]').fill('');
await submit(p,f);
const obra=p.locator('details').filter({hasText:nombre});
await obra.locator('summary').click();
f=obra.locator('form.grupo');
await f.locator('[name=plan]').fill('Integral');
await submit(p,f);
await p.goto(base+'pacientes');
await p.click('[data-abrir=editar]');
f=p.locator('#editar form');
await f.locator('[name=nombre]').fill('Amalia');
await f.locator('[name=apellido]').fill('Giménez');
await f.locator('[name=numero_documento]').fill('91'+codigo);
await f.locator('select[name=obra]').selectOption({label:nombre});
await f.locator('select[name=plan]').selectOption({label:'Integral'});
await f.locator('[name=afiliado]').fill('000155-02');
await submit(p,f);
assert.match(await p.locator('main').innerText(),/000155-02/);
await p.click('[data-abrir=editar]');
f=p.locator('#editar form');
await f.locator('[name=telefono]').fill('11 55555555');
await submit(p,f);
assert.match(await p.locator('main').innerText(),/000155-02/);
await p.click('a.boton[href^=calendario]');
f=p.locator('#form-turno');
// El profesional del ejemplo tiene agenda todos los días.
const demo = f.locator('[name=doctor] option').filter({hasText:/Clara Molina|Doctor Demo/}).first();
if (await demo.count()) await f.locator('[name=doctor]').selectOption(await demo.getAttribute('value'));
await f.locator('[name=fecha]').fill(dia);
await f.locator('[name=hora] option:nth-child(2)').waitFor({state:'attached'});
await f.locator('[name=hora]').selectOption({index:1});
await f.locator('[name=cobertura]').selectOption({index:2});
await submit(p,f);
assert.match(await p.locator('.filas').innerText(),new RegExp(nombre));
await p.locator('.turno').filter({hasText:nombre}).first().click();
await p.locator('dialog[open] .verificacion:not([data-cambiar-cobertura]) summary').click();
f=p.locator('dialog[open] .verificacion:not([data-cambiar-cobertura]) form');
await f.locator('[name=estado]').selectOption({label:'Autorizada'});
await f.locator('[name=codigo]').fill('A-100');
await f.locator('[name=coseguro]').fill('1250,50');
await submit(p,f);
await p.locator('.turno').filter({hasText:nombre}).first().click();
assert.match(await p.locator('dialog[open]').innerText(),/1.250,50/);
const numeroTurno = await p.locator('dialog[open]').getAttribute('id');
const botonTurno = p.locator('[data-abrir="'+numeroTurno+'"]');
async function cambiarCobertura(cobertura) {
 const panel=p.locator('dialog[open] [data-cambiar-cobertura]');
 await panel.locator('summary').click();
 await panel.locator('select').selectOption(cobertura);
 await submit(p,panel.locator('form'));
 await botonTurno.click();
}
await cambiarCobertura('particular');
assert.match(await botonTurno.innerText(),/Particular/);
await cambiarCobertura({index:1});
assert.match(await botonTurno.innerText(),new RegExp(nombre));
assert.doesNotMatch(await p.locator('dialog[open]').innerText(),/A-100|1.250,50/);
await p.getByRole('link',{name:'Reprogramar'}).click();
f=p.locator('#form-turno');
await f.locator('[name=hora] option:nth-child(2)').waitFor({state:'attached'});
await f.locator('[name=hora]').selectOption({index:2});
await submit(p,f);
assert.match(await p.locator('.filas').innerText(),new RegExp(nombre));
await p.locator('.turno').filter({hasText:nombre}).first().click();
await p.locator('dialog[open] .cancelacion summary').click();
f=p.locator('dialog[open] .cancelacion form');
await f.locator('[name=motivo]').fill('Cambio de fecha');
await submit(p,f);
assert.match(await p.locator('.filas').innerText(),/Cancelada/);
const xlsx=await p.request.get(base+'index.php?url=exportar-reportes&action=exportar_excel&mes='+dia.slice(0,7));
console.log('Excel',xlsx.status(),xlsx.headers()['content-type']);
assert.equal((await xlsx.body()).subarray(0,2).toString(),'PK');
assert.equal(xlsx.status(),200);
const s=await login('secretario');
const d=await login('doctor');
const u=await login('paciente');
for (const [page,url,code] of [[u,'pacientes',403],[s,'historia-clinica',403],[d,'obras-sociales',403],[u,'clinica',403],[u,'Ajax/pacientesA.php',403],[p,'Vistas/modulos/paciente.php',403],[p,'database/002_gestion.sql',403]]) {
 const response=await page.request.get(base+url);
 assert.equal(response.status(),code,url);
}
assert.equal((await p.request.post(base+'obras-sociales',{form:{accion:'obra'}})).status(),403);
await u.goto(base+'mi-historia-clinica');
assert.match(await u.locator('main').innerText(),/Atención #/);
await u.goto(base+'solicitudes');
if(await u.locator('main form').count())await submit(u,u.locator('main form'));
await p.goto(base+'solicitudes');
f=p.locator('main form').first();
await f.locator('input[name=comprobante]').fill('TEST-1');
await submit(p,f);
console.log('Permisos, CSRF, historia y copias verificados.');
for(const page of [p,s,d,u]){
 await page.setViewportSize({width:375,height:812});
 for(const url of ['inicio','calendario','perfil']){
    await page.goto(base+url);
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),url);
 }
}

assert.deepEqual(error,[]);
await b.close();
console.log('Recorrido completo.');
})().catch(e=>{console.error(e);process.exit(1)});
