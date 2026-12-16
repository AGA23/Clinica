'use strict';
// Comprobaciones locales sin credenciales, servidor ni dependencias de terceros.
const {readFileSync, readdirSync, existsSync} = require('node:fs');
const {join} = require('node:path');
const {createHash} = require('node:crypto');
const assert = require('node:assert/strict');

const raiz = join(__dirname,'..');
const leer = archivo => readFileSync(join(raiz,archivo),'utf8');
const archivos = (dir,extension) => readdirSync(join(raiz,dir))
    .filter(n => n.endsWith(extension)).map(n => join(dir,n));
const modulos = [...leer('src/Aplicacion.php').match(/\$legacy = in_array\(\$url,\[([^\]]+)\]/)[1]
    .matchAll(/'([a-z-]+)'/g)].map(m => 'Vistas/modulos/'+m[1]+'.php');
const imagenDocker = leer('.dockerignore').split('\n');
assert.ok(modulos.length > 0);
for (const archivo of modulos) {
    assert.ok(imagenDocker.includes('!'+archivo), 'Módulo excluido del contenedor '+archivo);
    assert.doesNotMatch(leer(archivo), /\bdata-(toggle|target|dismiss|backdrop)=|\bclass="box\b/,archivo);
}
const vistas = [...archivos('Vistas/ui','.php'),'Vistas/login.php',...modulos];
const iconos = leer('Vistas/ui/assets/icons.php');
for (const archivo of vistas) {
    const codigo = leer(archivo);
    assert.doesNotMatch(codigo, /\$db->(?:lista|fila|consulta|insertar)\(|ConexionBD::|\bnew PDO\b/,archivo);
    assert.doesNotMatch(codigo, /<(?:script|link)\b[^>]*\b(?:href|src)=["'](?:https?:)?\/\//i,archivo);
    for (const [,nombre] of codigo.matchAll(/icono\(['"]([\w-]+)['"]\)/g)) {
        assert.ok(iconos.includes("'"+nombre+"' =>"),archivo+' '+nombre);
    }
}
for (const archivo of archivos('src','.php')) {
    const codigo = leer(archivo);
    assert.match(codigo,/declare\(strict_types=1\);/);
    assert.match(codigo,/namespace Clinica;/);
    assert.doesNotMatch(codigo,/\b(?:eval|unserialize|shell_exec|extract)\s*\(/,archivo);
    if (!['src/Sesion.php','src/Aplicacion.php'].includes(archivo)) {
        assert.doesNotMatch(codigo,/\$_(?:GET|POST|REQUEST|COOKIE|FILES)|VIEWS_PATH|<form\b/,archivo);
    }
}
const scripts = imagenDocker.filter(s => s.startsWith('!Vistas/js/')).map(s => s.slice(1));
for (const archivo of scripts) {
    assert.doesNotMatch(leer(archivo), /\.modal\(['"](?:show|hide)['"]\)|data-(toggle|dismiss|target)=/,archivo);
}
const cargador = leer('Vistas/ui/recursos.php');
assert.doesNotMatch(cargador,/Vistas\/(?:dist|plugins)|bower_components\/(?:bootstrap|datatables)/i);
const dependencias = require('./recursos.json');
const nombres = new Set();
for (const [paquete,datos] of Object.entries(dependencias)) {
    for (const [archivo,detalle] of Object.entries(datos.archivos)) {
        const ruta = join(raiz,'Vistas/ui/assets/panel',archivo);
        assert.equal(createHash('sha256').update(readFileSync(ruta)).digest('hex'), detalle.sha256,archivo);
        if (/\.(js|css)$/.test(archivo)) assert.ok(cargador.includes('/'+archivo+'"'), 'Recurso sin uso '+archivo);
        nombres.add(archivo);
    }
    assert.ok(nombres.has(paquete+'-LICENSE.txt'));
}
for (const [,ruta] of cargador.matchAll(/(?:src|href)="(Vistas\/[^"]+)"/g)) {
    assert.ok(existsSync(join(raiz,ruta)),ruta);
    if (ruta.includes('/panel/')) assert.ok(nombres.has(ruta.split('/').pop()),ruta);
}
assert.match(leer('Vistas/ui/assets/panel/adminlte.min.js'), /AdminLTE v4\./);
console.log(vistas.length,'vistas,',scripts.length,'scripts de administración y',nombres.size,'recursos verificados.');
