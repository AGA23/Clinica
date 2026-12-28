# Verificación de la gestión clínica

[Informe profesional en PDF](qa/informe-pruebas.pdf) · [Versión editable en Word](qa/informe-pruebas.docx) · [Matrices de evidencia y guía de reproducción](qa/README.md)

La verificación se ejecutó desde cero con Docker Compose, MariaDB 11.4, PHP 8.4, Apache, Chromium y Playwright. Se utilizaron exclusivamente cuentas y datos ficticios. Para repetirla, ejecutá `bash tests/verificar.sh` con los [requisitos de desarrollo](../README.md#verificación-aislada).

## Instalación y migración

- En la instalación nueva, Compose inicializó el esquema, aplicó la migración y configuró los permisos. Las pruebas de la aplicación usaron el usuario limitado de MariaDB.
- En bases separadas se probaron el SQL adjunto de fase 1 y la variante del repositorio. Antes de aplicar [002_gestion.sql](../database/002_gestion.sql) se cargaron [datos sintéticos](../tests/migracion.sql) con dos usuarios, un paciente con plan y tres turnos. La migración preservó las cuentas, el documento del paciente, la afiliación, las referencias al plan y la evolución de la visita completada. Se verificó el CUIT normalizado.
- Se incluyó una presentación previa en el ensayo de actualización a [004_medicamentos.sql](../database/004_medicamentos.sql). Se conservó su disponibilidad sin atribuirle una revisión nueva. Se comprobó el rechazo de una segunda aplicación de cada migración.
- [006](../database/006_continuidad.sql) conserva los tratamientos de las atenciones cerradas. En la copia de ensayo se renombró una práctica migrada y se comprobó que la vista histórica mantuviera su nombre anterior.
- Cada turno de 30 minutos pendiente o completado generó 90 registros de ocupación, uno por minuto para profesional, paciente y consultorio. La cita cancelada no reservó minutos. Una segunda ejecución se detuvo al reconocer el esquema actualizado.
- Estas comprobaciones usan volúmenes pequeños. Antes de migrar una clínica hay que ensayar la restauración, revisar definidores, comparar totales y medir los tiempos con una copia representativa protegida.

## Acceso por perfil

Se comparó la navegación con una lista independiente de rutas esperadas. Cada visita se revisó en modo claro y oscuro. Se solicitaron también las rutas ajenas al perfil y se comprobó que el servidor devolviera HTTP 403. Mi cuenta se incluye en cada perfil.

| Perfil | Vistas permitidas | Rutas denegadas | Recorrido |
| --- | ---: | ---: | --- |
| Administración | 19 | 4 | Sedes, personal, catálogos, afiliaciones, autorizaciones, coseguro, reprogramación, Excel y copias |
| Recepción | 6 | 17 | Agenda de su sede, pacientes, baja de afiliación, corrección de cobertura y llegada |
| Profesional | 6 | 17 | Inicio y cierre de atención, tratamiento, medicación, consulta de historia, anexo y documentos |
| Paciente | 8 | 15 | Reserva, cancelación, coberturas, historia propia, antecedentes, documentos, solicitud de copia y preferencias de correo |
| **Total** | **39** | **53** | **Resultados esperados en todas las rutas probadas** |

Las 39 visitas incluyen pantallas compartidas entre roles. La prueba de perfiles abrió y cerró 12 diálogos de administración y verificó el foco de teclado. Los tres diálogos de reportes incluidos en la prueba generaron una solicitud cada uno.

## Pruebas y correcciones

| Prueba | Resultado observado |
| --- | --- |
| [Arquitectura](../tests/arquitectura.cjs) | 29 vistas, cinco scripts de administración y 21 archivos del panel verificados. Se trasladaron las consultas directas de auditoría, preferencias y tratamientos a PHP en la capa de datos y servicios. |
| [Integración](../tests/integracion.php) | 115 comprobaciones aprobadas. Se cubrieron contraseñas, CUIT, fechas, afiliaciones, horarios, concurrencia, actualización por versión, historia clínica, auditoría y recordatorios. La transacción se revirtió. |
| [Apariencia](../tests/temas.cjs) | Se verificaron fondos celestes, modo oscuro, filtros, teclado, sincronización entre pestañas, gráficos y navegación móvil. |
| [Perfiles](../tests/perfiles.cjs) | Se comprobaron permisos, formularios, diálogos y solicitudes de los reportes. |
| [Continuidad](../tests/continuidad.cjs) | Inicio por función, consulta del día en el portal móvil, filtros de exportación, doble asignación, reserva de 45 minutos y bloqueo de la baja con turnos abiertos. Se comprobó el aviso a recepción y que reactivar el acceso no recupera sesiones anteriores. |
| [Gestión](../tests/recorrido.cjs) | Alta y edición de ficha, plan, autorización manual, coseguro en pesos, cambio a particular y regreso al plan sin recuperar una autorización vieja. Reprogramación, cancelación, descarga XLSX, CSRF y circuito de copias. |
| [Atención](../tests/atencion.cjs) | Se dio de baja la afiliación antes de la llegada. La agenda indicó que se debía corregir. Se pasó a particular y se verificaron la llegada, la consulta, la práctica, la presentación, el cierre y el anexo. Se comprobó el aislamiento entre pacientes y la reserva y cancelación desde el portal. |
| [Operación diaria](../tests/operacion.cjs) | Alta del portal, preferencias, cambio de contraseña, cierre de sesiones previas, rotación de la cookie y cabeceras de privacidad. Se interrumpió y reintentó una consulta. Ante dos envíos simultáneos se guardó una sola reserva y el otro formulario ofreció horarios actualizados. Se repitió con una selección anterior desde el buscador. |
| [Personal](../tests/equipo.cjs) | Alta de sede, apertura semanal y creación y edición de tres cuentas de personal. Se verificó el ingreso con las claves nuevas, la invalidación de sesiones y la limitación de recepción al profesional de su sede. Su agenda de 10 a 11 ofreció tres inicios para turnos de 30 minutos con intervalos de 15. |
| [Documentos](../tests/documentos.cjs) | El paciente titular y el profesional obtuvieron seis transcripciones PDF de consulta. Se comprobaron cabeceras y estructura básica del archivo. Se rechazaron 12 solicitudes entre otro paciente, recepción, administración y un visitante. El antecedente aportado desde el portal quedó sin verificar. |
| [Medicamentos y cobertura](../tests/medicacion.cjs) | Se probó el rechazo con motivo, la nueva solicitud después de un rechazo, dos respuestas simultáneas, la referencia que ve el paciente en el celular y el bloqueo del acceso antiguo. |

## Pruebas de atención en la rama definitiva

La prueba de integración simula la suspensión del profesional y la reprogramación con un reemplazo habilitado. Comprueba que se mantienen el turno y la práctica. Ante una autorización rechazada verifica que la llegada exige confirmación y que el rechazo sigue visible.

Se usó el mismo antecedente en dos pacientes para verificar que solo se registra la revisión del titular de la consulta. Al renombrar el tratamiento después del cierre, la historia y los informes de uso, paciente y profesional conservaron la denominación original. Las filas creadas a partir de consultas anteriores a la migración usan el nombre disponible al actualizar.

## Verificaciones de medicamentos y obras sociales

- Una propuesta pendiente no figuró en el catálogo clínico. Solo se publicó tras la revisión de un profesional distinto del solicitante. MariaDB rechazó cambios en decisiones cerradas. La suspensión impidió nuevas selecciones y conservó la evolución previa.
- Se ensayaron planes de otra entidad, baja anticipada, vencimiento, reactivación y turnos afectados. Se comprobó que una autorización anterior no vuelva a estar vigente tras una baja y reactivación.
- Se rechazaron gestiones de otra sede, de una consulta ajena, sin confirmación o con afiliación inválida. También se rechazaron una referencia obligatoria vacía, una fecha ya vencida y una segunda decisión. Las pruebas usan respuestas simuladas y datos de ensayo.

## Recordatorios

El transporte se simuló sin conexión SMTP. Las pruebas cubren el consentimiento inicial, la anticipación, la consulta sin enviar, la recuperación después de un fallo, la baja durante el lote y la cancelación antes del envío. También se comprobó que se omitan avisos ya procesados y que un cambio de fecha durante una entrega no marque el horario nuevo como avisado. Un envío que SMTP ya aceptó no se puede retirar. La entrega real y la recuperación tras un corte entre SMTP y MariaDB requieren verificación operativa.

## Empaquetado y límites

El script comprobó la sintaxis PHP y JavaScript, la configuración de Apache y las extensiones de PHP requeridas. Comparó los archivos CSS y JavaScript de AdminLTE 4.10.5 servidos por HTTP con los archivos locales. La etiqueta estable de npm coincidió con esa versión. Las pruebas también revisan los registros de Apache para detectar avisos PHP y respuestas de error del servidor.

Composer validó los requisitos de plataforma. En el entorno de desarrollo con Debian, PHP 8.4.29 y PhpSpreadsheet 5.14.0, la simulación de resolución con `roave/security-advisories` (c199c3e) fue compatible con las versiones fijadas. La consulta directa de `composer audit` a Packagist recibió HTTP 403. El flujo de GitHub Actions incluye esa comprobación. El manifiesto del panel comprueba integridad de archivos. La aplicación todavía utiliza jQuery en administración y conserva código histórico fuera del despliegue. La política de seguridad de contenido admite scripts en línea en las pantallas administrativas heredadas. Conviene extraer esos scripts y revisar la política antes de publicar en Internet.

La revisión cubre los flujos indicados. Quedan fuera los envíos reales de correo, los convenios externos con financiadores, las pruebas de carga sostenida, los navegadores distintos de Chromium y la validación legal y operativa de una instalación con datos de salud. Consultá el [alcance para Argentina](argentina.md).
