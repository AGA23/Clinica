# Verificación de la interfaz y los perfiles

La revisión se ejecutó en instalaciones de ensayo con cuentas y datos ficticios. Se usaron MariaDB 11.4, PHP 8.4, Apache, Chromium y Playwright. Los comandos están en [Arquitectura y pruebas](../README.md#arquitectura-y-pruebas).

## Acceso por perfil

Se comparó la navegación con una lista independiente de rutas esperadas. Cada visita se revisó en modo claro y oscuro. Se solicitaron también las rutas ajenas al perfil y se comprobó que el servidor devolviera HTTP 403. Mi cuenta se incluye en cada perfil.

| Perfil | Vistas permitidas | Rutas denegadas | Recorrido |
| --- | ---: | ---: | --- |
| Administración | 18 | 4 | Catálogos, afiliaciones, autorización y coseguro, reprogramación, exportación Excel y entrega de copias |
| Recepción | 5 | 17 | Agenda, pacientes, catálogo y registro de llegada |
| Profesional | 4 | 18 | Inicio y cierre de atención, tratamiento, medicación, consulta de historia y anexo |
| Paciente | 7 | 15 | Reserva, cancelación, coberturas, historia propia, aislamiento de historias ajenas y solicitud de copia |
| **Total** | **34** | **54** | **Resultados esperados en todas las rutas probadas** |

Las 34 visitas incluyen pantallas compartidas entre roles. La prueba de perfiles abrió y cerró 13 diálogos de administración y verificó el foco de teclado. Los tres diálogos de reportes incluidos en la prueba generaron una solicitud cada uno.

## Pruebas y correcciones

| Prueba | Resultado observado |
| --- | --- |
| [Arquitectura](../tests/arquitectura.cjs) | 28 vistas, seis scripts de administración y 21 archivos del panel verificados. Se trasladaron las consultas directas de auditoría, preferencias y tratamientos a PHP en la capa de datos y servicios. |
| [Integración](../tests/integracion.php) | 31 comprobaciones aprobadas. Incluyen vigencia de coberturas, superposición de turnos, control de versiones, aislamiento por sede y paciente, presentaciones inactivas, historia cerrada y auditoría. Se revirtió la transacción de prueba. |
| [Apariencia](../tests/temas.cjs) | Pasó con agenda vacía y con turnos. Se verificaron los fondos celestes, filtros combinados, teclado, sincronización entre pestañas, gráficos y navegación móvil. Se desactivó el segundo gestor de color de AdminLTE. |
| [Perfiles](../tests/perfiles.cjs) | Se corrigieron un campo CSRF duplicado en tratamientos, la falta de foco en plantillas, las consultas dobles en reportes y el error de tabla vacía en exportaciones. |
| [Gestión](../tests/recorrido.cjs) | Se verificaron el alta y la edición de pacientes con cobertura, la autorización, el cambio de horario, la cancelación, el archivo XLSX, la protección CSRF y las copias. |
| [Atención](../tests/atencion.cjs) | Una presentación cargada en administración quedó disponible para el profesional. Se comprobó que se conservaran la presentación, la práctica y el anexo y que otro paciente no pudiera verlos. El paciente también reservó y canceló un turno propio. |

## Empaquetado y límites

Se construyó la imagen nueva con el paquete de certificados de confianza del entorno montado solo durante la instalación de dependencias. Apache validó su configuración. La imagen sirvió el CSS y el JavaScript de AdminLTE 4.10.5 con HTTP 200. Las rutas antiguas de AdminLTE 2 y Bootstrap 3 devolvieron HTTP 403. Se repitieron las pruebas de integración, temas, gestión y perfiles sobre esa imagen con una base de ensayo existente. El recorrido de atención se realizó con los turnos ficticios del día en otra instalación de ensayo.

Composer validó los requisitos de plataforma y no informó avisos de seguridad conocidos en las dependencias PHP bloqueadas al momento de la revisión. El manifiesto del panel comprueba integridad de archivos. La aplicación todavía utiliza jQuery en administración y conserva código histórico fuera del despliegue. La política de seguridad de contenido admite scripts en línea en las pantallas administrativas heredadas. Conviene extraer esos scripts y revisar la política antes de publicar en Internet.

La revisión cubre los flujos indicados. Quedan fuera los envíos reales de correo, los convenios externos con financiadores, las pruebas de carga sostenida, los navegadores distintos de Chromium y la validación legal y operativa de una instalación con datos de salud. Consultá el [alcance para Argentina](argentina.md).
