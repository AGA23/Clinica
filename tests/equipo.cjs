'use strict';
// Ciclo completo de una nueva sede y tres cuentas de personal sintéticas.
const assert = require('node:assert/strict');
const {randomBytes} = require('node:crypto');
const {chromium} = require('playwright');

async function probar() {
    if (process.env.CLINICA_PRUEBA !== '1' || !process.env.CLAVE_DEMO) throw Error('Solo para demostración.');
    const base = 'http://127.0.0.1:' + Number(process.env.PUERTO || 3000) + '/clinica/';
    const navegador = await chromium.launch({executablePath:process.env.CHROMIUM || undefined});
    const errores = [];
    const codigo = randomBytes(5).toString('hex');
    const sede = 'Sede de prueba '+codigo;
    async function entrar(usuario, clave) {
        const p = await navegador.newPage({viewport:{width:1500,height:970}});
        p.setDefaultTimeout(8500);
        p.on('pageerror', e => errores.push(e.message));
        await p.goto(base);
        await p.fill('[name=usuario-Ing]',usuario);
        await p.fill('[name=clave-Ing]',clave);
        await p.click('.ancho');
        await p.locator('main .agenda').waitFor();
        return p;
    }
    async function guardar(p) {
        await Promise.all([p.waitForNavigation(),p.click('.modal.show button[type=submit]')]);
        const error = p.locator('.alert-danger,.alert-warning,.aviso.mal');
        assert.equal(await error.count(),0,(await error.allTextContents()).join(' '));
    }
    async function fila(p, texto) {
        await p.fill('.dt-search input',texto);
        const r = p.locator('tbody tr').filter({hasText:texto});
        await r.waitFor();
        assert.equal(await r.count(),1);
        return r;
    }
    try {
        const admin = await entrar('admin',process.env.CLAVE_DEMO);
        await admin.goto(base+'consultorios');
        await admin.click('[data-bs-target="#modal-nuevo-consultorio"]');
        await admin.fill('#modal-nuevo-consultorio [name=nombre]',sede);
        await admin.fill('#modal-nuevo-consultorio [name=direccion]','Domicilio de ensayo');
        await guardar(admin);
        const centro = await fila(admin,sede);
        await centro.locator('.btn-editar').click();
        await admin.waitForFunction(nombre => document.querySelector('#nombre_consultorio_editar').value===nombre,sede);
        await admin.check('[name="horario[1][activo]"]');
        await admin.fill('[name="horario[1][apertura]"]','09:00');
        await admin.fill('[name="horario[1][cierre]"]','12:00');
        await guardar(admin);
        console.log('Sede nueva y apertura del lunes guardadas.');

        const tratamiento = 'Práctica de ensayo '+codigo+' <literal>';
        await admin.goto(base+'tratamientos');
        await admin.click('[data-bs-target="#modal-nuevo-tratamiento"]');
        await admin.fill('#modal-nuevo-tratamiento [name=nombre]',tratamiento);
        await admin.fill('#modal-nuevo-tratamiento [name=duracion_minutos]','45');
        await guardar(admin);
        const practica = await fila(admin,tratamiento);
        assert.match(await practica.innerText(),/45/);
        await practica.locator('.btn-editar-tratamiento').click();
        await admin.waitForFunction(()=>document.querySelector('#duracion_editar').value==='45');
        assert.equal(await admin.locator('#activo_editar').inputValue(),'1');
        await guardar(admin);
        await admin.goto(base+'consultorios');
        await fila(admin,sede);
        {
            const boton = centro.locator('.btn-asignar-tratamientos');
            const sedeId = await boton.getAttribute('data-id');
            await boton.click();
            const modal = admin.locator('#modal-asignar-tratamientos-consultorio');
            const checkbox = modal.getByLabel(tratamiento,{exact:true});
            await checkbox.check();
            const tratamientoId = await checkbox.getAttribute('value');
            await modal.locator('#btn-guardar-asignacion-consultorio').click();
            await admin.locator('.swal2-success').waitFor();
            await admin.locator('.swal2-confirm').click();
            await boton.click();
            await checkbox.waitFor();
            assert.ok(await checkbox.isChecked());
            const token = await admin.locator('meta[name=csrf-token]').getAttribute('content');
            const endpoint = base+'Ajax/consultoriosA.php?action=guardarTratamientosAsignados';
            const post = (ids,original)=>admin.request.post(endpoint,{headers:{'X-CSRF-Token':token},form:{id_consultorio:sedeId,ids_tratamientos:ids,asignacion_original:original}});
            assert.equal((await post('{malformado',JSON.stringify([tratamientoId]))).status(),400);
            assert.equal((await (await post(JSON.stringify([2147483647]),JSON.stringify([tratamientoId]))).json()).success,false);
            assert.equal((await (await post('[]','[]')).json()).success,false);
            assert.equal((await post('{}','[]')).status(),400);
            assert.equal((await post('[false]','[]')).status(),400);
            assert.equal((await admin.request.post(endpoint,{form:{id_consultorio:sedeId}})).status(),403);
            await modal.getByRole('button',{name:'Cancelar',exact:true}).last().click();
            await boton.click();
            await checkbox.waitFor();
            assert.ok(await checkbox.isChecked());
            await checkbox.uncheck();
            await modal.locator('#btn-guardar-asignacion-consultorio').click();
            await admin.locator('.swal2-success').waitFor();
            await admin.locator('.swal2-confirm').click();
            await boton.click();
            await checkbox.waitFor();
            assert.equal(await checkbox.isChecked(),false);
            console.log('Alta, validación, concurrencia y baja de tratamientos por sede verificadas.');
        }
        let doctorCreado;
        const personal = {};
        for (const [ruta,modal,prefijo] of [
            ['admins','#modal-nuevo-admin','adm'],
            ['secretarios','#modalCrearSecretario','rec'],
            ['doctores','#modal-nuevo-doctor','doc']
        ]) {
            const usuario = prefijo+codigo;
            const clave = ' '+randomBytes(12).toString('hex')+' ';
            await admin.goto(base+ruta);
            await admin.click('[data-bs-target="'+modal+'"]');
            const form = admin.locator(modal);
            await form.locator('[name=nombre]').fill('Ensayo');
            await form.locator('[name=apellido]').fill('Pereyra');
            await form.locator('[name=usuario]').fill(usuario);
            await form.locator('[name=clave]').fill(clave);
            if (prefijo==='rec') await form.locator('[name=consultorio]').selectOption({label:sede});
            if (prefijo==='doc') {
                await form.locator('[name=email]').fill(usuario+'@example.invalid');
                await form.locator('.select2-selection').click();
                await admin.locator('.select2-results__option').filter({hasText:sede}).click();
            }
            await guardar(admin);
            const cuenta = await fila(admin,usuario);
            personal[prefijo] = await entrar(usuario,clave);
            assert.match(await personal[prefijo].locator('.cuenta').innerText(),/Ensayo Pereyra/);
            assert.equal((await personal[prefijo].request.get(base+'admins')).status(),prefijo==='adm'?200:403);
            const editar = {adm:'.btn-editar-admin',rec:'.btnEditarSecretario',doc:'.btn-editar-doctor'}[prefijo];
            await cuenta.locator(editar).click();
            await admin.waitForFunction(u => document.querySelector('.modal.show [name^=usuario]')?.value===u,usuario);
            const nueva = ' '+randomBytes(12).toString('hex')+' ';
            const formulario = admin.locator('.modal.show');
            await formulario.locator('[name^=nombre]').fill('Equipo');
            await formulario.locator('[type=password]').fill(nueva);
            await guardar(admin);
            await personal[prefijo].goto(base+'perfil');
            assert.equal(await personal[prefijo].locator('main.ingreso').count(),1);
            await personal[prefijo].close();
            personal[prefijo] = await entrar(usuario,nueva);
            assert.match(await personal[prefijo].locator('.cuenta').innerText(),/Equipo Pereyra/);
            await fila(admin,usuario);
            console.log('Alta, edición, cambio de clave y permisos comprobados en '+ruta+'.');
            if (prefijo==='doc') {
                await cuenta.locator('.btn-gestionar-horarios').click();
                const lunes = admin.locator('#tabla-horarios-doctor tr').filter({has:admin.locator('[data-dia="1"]')});
                await lunes.locator('.check-trabaja').check();
                assert.equal(await lunes.locator('[name=inicio]').getAttribute('min'),'09:00');
                assert.equal(await lunes.locator('[name=fin]').getAttribute('max'),'12:00');
                assert.ok(await admin.locator('.check-trabaja[data-dia="2"]').isDisabled());
                await lunes.locator('[name=inicio]').fill('10:00');
                await lunes.locator('[name=fin]').fill('11:00');
                await admin.click('#btn-guardar-horarios-doctor');
                await admin.locator('.swal2-success').waitFor();
                await admin.locator('.swal2-confirm').click();
                const boton = cuenta.locator('.btn-asignar-tratamientos');
                const doctorId = await boton.getAttribute('data-id');
                doctorCreado = doctorId;
                await boton.click();
                const modal = admin.locator('#modal-asignar-tratamientos');
                const checkbox = modal.getByLabel(tratamiento,{exact:true});
                await checkbox.check();
                const tratamientoId = await checkbox.getAttribute('value');
                await modal.locator('#btn-guardar-asignacion-doctor').click();
                await admin.locator('.swal2-success').waitFor();
                await admin.locator('.swal2-confirm').click();
                await boton.click();
                await checkbox.waitFor();
                assert.ok(await checkbox.isChecked());
                const token = await admin.locator('meta[name=csrf-token]').getAttribute('content');
                const endpoint = base+'Ajax/doctoresA.php?action=guardarTratamientosAsignados';
                const post = (ids,original)=>admin.request.post(endpoint,{headers:{'X-CSRF-Token':token},form:{id_doctor:doctorId,ids_tratamientos:ids,asignacion_original:original}});
                assert.equal((await post('{malformado',JSON.stringify([tratamientoId]))).status(),400);
                assert.equal((await (await post(JSON.stringify([2147483647]),JSON.stringify([tratamientoId]))).json()).success,false);
                assert.equal((await (await post('[]','[]')).json()).success,false);
                await modal.getByRole('button',{name:'Cerrar',exact:true}).last().click();
                await boton.click();
                await checkbox.waitFor();
                assert.ok(await checkbox.isChecked());
                await checkbox.uncheck();
                await modal.locator('#btn-guardar-asignacion-doctor').click();
                await admin.locator('.swal2-success').waitFor();
                await admin.locator('.swal2-confirm').click();
                await boton.click();
                await checkbox.waitFor();
                assert.equal(await checkbox.isChecked(),false);
                await modal.getByRole('button',{name:'Cerrar',exact:true}).last().click();
                console.log('Asignación, reapertura, rechazo de datos inválidos y desasignación de tratamientos verificadas.');
            }
        }
        const recepcion = personal.rec;
        await recepcion.reload();
        await recepcion.click('[data-abrir=reservar]');
        const form = recepcion.locator('#form-turno');
        const profesionales = form.locator('[name=doctor] option');
        assert.equal(await profesionales.count(),1);
        assert.ok((await profesionales.first().textContent()).includes(sede));
        const fecha = new Date(await form.locator('[name=fecha]').getAttribute('min')+'T12:00:00Z');
        fecha.setUTCDate(fecha.getUTCDate()+14);
        while (fecha.getUTCDay()!==1) fecha.setUTCDate(fecha.getUTCDate()+1);
        await form.locator('[name=fecha]').fill(fecha.toISOString().slice(0,10));
        await form.locator('[name=hora] option[value="10:00"]').waitFor({state:'attached'});
        assert.deepEqual(await form.locator('[name=hora] option').evaluateAll(opts=>opts.map(o=>o.value)),['','10:00','10:15','10:30']);
        const baja = await admin.request.post(base+'Ajax/doctoresA.php?action=eliminar', {
            headers:{'X-CSRF-Token':await admin.locator('meta[name=csrf-token]').getAttribute('content')},
            form:{id_doctor:doctorCreado}
        });
        assert.equal((await baja.json()).success,true);
        await personal.doc.goto(base+'perfil');
        assert.equal(await personal.doc.locator('main.ingreso').count(),1);
        assert.deepEqual(errores,[]);
        console.log('Asignación por sede y disponibilidad del nuevo profesional verificadas.');
    } finally {
        await navegador.close();
    }
}
probar().catch(e => { console.error(e); process.exitCode=1; });
