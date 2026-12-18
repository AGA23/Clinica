'use strict';
// Expectativas independientes de la configuración de la aplicación. Perfil se prueba aparte.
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
module.exports = menus;
