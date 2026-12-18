# Alcance en Argentina y controles antes del uso clínico

Documento de trabajo para una clínica ambulatoria. Se tomó como referencia el marco nacional. La jurisdicción, los convenios con financiadores y los procesos reales de la institución requieren validación específica. Esta versión carece de certificación legal, de seguridad y de aptitud clínica.

## Datos de salud y secreto profesional

La [Ley 25.326](https://www.argentina.gob.ar/normativa/nacional/ley-25326-64790/actualizacion) contempla los datos sensibles, la calidad de la información, el tratamiento de datos de salud, la seguridad y la confidencialidad en sus artículos 2, 4 y 7 a 10.

- La aplicación limita el acceso por rol y relación con el registro. Usa contraseñas con hash, protección CSRF, cookies HttpOnly y SameSite, límites de intentos y vencimiento de sesión por 30 minutos de inactividad u ocho horas en total. Los cambios de contraseña, estado o perfil se comprueban en la siguiente solicitud.
- Los accesos y cambios de los circuitos principales se registran en una bitácora protegida contra edición y borrado desde la cuenta de la aplicación. La cobertura de auditoría de los módulos anteriores es parcial. La bitácora local sigue bajo control del administrador de la base. Definí revisiones, alertas y resguardo independiente.
- Recepción comparte el directorio administrativo de toda la institución. Confirmá que corresponde a la organización y los contratos reales. Revisá cuentas, segregación por sede, acceso de suplentes y procedimiento de emergencia. Usá cuentas individuales, segundo factor para accesos sensibles y bajas oportunas.
- Documentá finalidades, fundamento del tratamiento, información al paciente, acceso, rectificación, plazos de conservación, encargados, transferencias internacionales, atención de incidentes y obligaciones ante la autoridad de control. La preferencia de correo alcanza únicamente a los recordatorios.

## Historia clínica y derechos del paciente

La [Ley 26.529](https://www.argentina.gob.ar/normativa/nacional/ley-26529-160432/actualizacion) regula los derechos del paciente, consentimiento informado e historia clínica. La [Ley 27.706](https://www.argentina.gob.ar/normativa/nacional/ley-27706-380710/texto) establece el programa federal de informatización y digitalización de historias clínicas.

- Se conservan evoluciones cerradas y anexos posteriores. La vista del portal muestra parte de la información asistencial. El profesional accede a sus atenciones. Acordá con dirección médica cómo garantizar la continuidad asistencial y el acceso autorizado a antecedentes completos.
- El artículo 14 prevé la entrega de una copia autenticada dentro de 48 horas de la solicitud, salvo emergencia. La aplicación registra solicitudes, muestra el vencimiento ordinario y guarda una referencia de entrega. La clínica debe verificar identidad y legitimación, atender urgencias de inmediato, reunir la documentación completa, autenticarla y entregarla por un canal seguro. Prevé también solicitudes presenciales y de representantes.
- El artículo 18 establece un plazo mínimo de diez años desde la última actuación registrada. Implementá custodia, recuperación, legibilidad y preservación a largo plazo, incluidas las copias de respaldo y las reglas locales de conservación.
- Quedan pendientes la evaluación de contenido obligatorio, consentimientos informados y revocaciones, firmas digitales, validación de matrícula e identidad, integridad verificable fuera de la base, interoperabilidad exigible y demás requisitos de la autoridad local. Mantené el sistema institucional habilitado mientras se resuelven estos puntos.

## Coberturas, documentos y facturación

- El catálogo local admite obras sociales y prepagas. Comprueba el formato y dígito verificador del CUIT cuando se carga. El número de registro es informativo. Verificá la entidad en la [Superintendencia de Servicios de Salud](https://www.argentina.gob.ar/sssalud/obras-sociales-nacionales) y en el [RNAS](https://www.sssalud.gob.ar/m/indexss_m.php?opc=rnas_inicio) cuando corresponda. Para obras provinciales y otros regímenes, consultá su propia autoridad.
- La vigencia se calcula con las fechas de la ficha. Las fechas en blanco quedan sin límite local. El personal debe consultar padrón, prestaciones, autorizaciones y aranceles según cada convenio. El resultado de la autorización y el coseguro en pesos se registran manualmente. Un rechazo queda visible y no bloquea automáticamente la atención. Definí un procedimiento para resolverlo con el financiador y el paciente.
- Esta versión no factura ni liquida prestaciones, no se conecta a ARCA ni consulta financiadores en línea. La medicación queda anotada en la evolución. Los documentos anteriores se ofrecen como transcripciones de consulta, sin validez de receta o copia autenticada. La verificación pública previa queda deshabilitada. Para prescribir, usá una plataforma habilitada según el [régimen de receta electrónica](https://www.argentina.gob.ar/receta-electronica), la Ley 27.553, su reglamentación y las condiciones jurisdiccionales aplicables.

La aprobación de una presentación es un control interno de la clínica. Verificá denominación, concentración, presentación y situación del producto en una fuente oficial de ANMAT. La aplicación no valida automáticamente matrículas, registros sanitarios, convenios, prestaciones ni padrones. La dirección médica debe determinar quién puede revisar el catálogo y comprobar sus credenciales.

La autorización de medicación es una transcripción manual de la respuesta del financiador. Antes de compartir datos, comprobá la base jurídica y los requisitos de consentimiento y confidencialidad aplicables. La casilla de confirmación registra una gestión operativa. Conservá la documentación exigible por separado. El sistema muestra la presentación y el número de afiliación a quienes tramitan la solicitud y el motivo al paciente. Evitá incluir diagnósticos o detalles clínicos en campos administrativos.

## Condiciones de despliegue y aceptación

1. Mantené el acceso local hasta configurar un proxy inverso de confianza, HTTPS obligatorio y `APP_HTTPS=1`. Comprobá HSTS y la cookie Secure. Evitá parámetros de consulta, credenciales y datos de salud en registros del proxy. Verificá que las rutas internas, archivos SQL, firmas y adjuntos privados no se sirvan directamente.
2. Cifrá almacenamiento y respaldos, aislá MariaDB, restringí la red y protegé las claves por separado. El Compose de prueba no incluye cifrado de discos, segundo factor, alta disponibilidad ni copias programadas. Probá recuperación de base e imágenes, tiempos de recuperación y el circuito de contingencia sin sistema.
3. Revisá componentes heredados de administración y dependencias. Esos módulos todavía admiten scripts en línea. Probá cambios de permisos, acceso entre pacientes, revocación, cargas de archivos, exportaciones y auditoría en un entorno autorizado. Controlá equipos compartidos e historial del navegador y protegé los informes descargados.
4. Probá el volumen esperado de turnos, concurrencia real, tiempos de búsqueda y crecimiento del almacenamiento. Ensayá desactivaciones y renovaciones de afiliación con turnos futuros. Acordá responsables de los pendientes y plazos de respuesta.
5. Obtené conformidad documentada de dirección médica, asesoría legal y seguridad sobre el flujo completo y las normas vigentes en la provincia o CABA antes de tratar datos reales.
