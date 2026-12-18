# Informe de pruebas del sistema de gestión clínica

**[Leer el informe en PDF](informe-pruebas.pdf) · [Descargar la versión editable en Word](informe-pruebas.docx) · [Consultar las evidencias](evidencias/)**

**Revisión del 18 de diciembre de 2026.** Se evaluó la [aplicación ef7a204](https://github.com/AGA23/Clinica/tree/ef7a204fb78f7ef6a14122d404499aaa2eaf19dd) con datos ficticios en entornos Docker independientes. En cada ejecución pasaron los 94 controles de integración, los ocho recorridos en Chromium y las verificaciones de acceso. Se recomienda avanzar a una prueba de aceptación supervisada. La puesta en producción queda pendiente.

El informe distingue la ejecución automatizada, la inspección de las capturas y la revisión de código. No se realizó una sesión de aceptación con personal de una clínica. La [guía de aplicación en Argentina](../argentina.md) describe verificaciones institucionales y legales adicionales.

## Dónde encontrar cada resultado

| Evidencia | Qué permite verificar |
| --- | --- |
| [Integración](evidencias/integracion.csv) | 94 casos identificados en el orden de [integracion.php](../../tests/integracion.php). Incluye el criterio y el resultado de A y B, también cuando se esperaba un rechazo. |
| [Acceso por perfil](evidencias/perfiles.csv) | 23 rutas con cuatro perfiles. Se obtuvieron 39 respuestas HTTP 200 y 53 respuestas HTTP 403 según la [matriz esperada](../../tests/qa/menus.cjs). |
| [Interfaces](evidencias/interfaces.csv) | 160 combinaciones por ensayo. Se incluye el acceso público y las 39 visitas permitidas en cuatro tamaños. El estado HTTP corresponde a la navegación inicial de cada visita. Luego se ajustó la ventana. |
| [Accesibilidad](evidencias/accesibilidad.csv) | Seis formularios de alta en el ensayo B. Se registraron 24 rótulos sin asociación nativa y 16 cuadros de texto sin nombre según Playwright. Los valores son indicadores diferentes. |
| [Tablas móviles](evidencias/tablas-moviles.csv) | Ancho visible, contenido y desplazamiento medido en siete áreas de Administración a 375 píxeles en el ensayo B. |
| [Restauración](evidencias/restauracion.csv) | Dos comparaciones completas de 44 tablas. Incluye motor, intercalación, filas, suma de comprobación extendida y estado del control rápido antes y después de restaurar. |
| [Relaciones](evidencias/relaciones.csv) | 60 claves foráneas, regla al modificar o eliminar la fila de destino y recuento de referencias sin destino en el origen y su copia. |
| [Índices](evidencias/indices.csv) | 144 índices ordenados por tabla, con sus columnas en el orden declarado. |
| [Disparadores](evidencias/disparadores.csv) | 70 disparadores por tabla, operación y momento de ejecución. |

Los archivos CSV se guardaron en UTF-8 y usan comas como separador. Los resultados se pueden leer en GitHub. Las matrices contienen datos de estructura y comprobaciones. Se excluyeron contraseñas, cookies, volcados completos y expedientes.

## Qué se hizo en el navegador

| Recorrido | Escenario y resultado |
| --- | --- |
| [Temas](../../tests/temas.cjs) | Se probaron fondo celeste y tema oscuro, teclado, persistencia entre pestañas, gráficos y navegación móvil. |
| [Perfiles](../../tests/perfiles.cjs) | Se recorrieron los menús, se solicitaron las rutas excluidas y se comprobó el foco y cierre de doce diálogos. Las tres consultas de reportes probadas emitieron una petición cada una. |
| [Atención](../../tests/atencion.cjs) | Se propuso y aprobó una presentación con cuentas diferentes. Una afiliación dada de baja detuvo el ingreso hasta que se corrigió la cobertura. Se verificaron atención, cierre, anexo y separación entre pacientes. |
| [Gestión](../../tests/recorrido.cjs) | Se modificaron ficha, plan, cobertura y turno. La autorización anterior no se recuperó al volver al plan. Se comprobó la descarga de Excel, la denegación de un envío sin token y el circuito de copias. |
| [Operación](../../tests/operacion.cjs) | Se cambiaron contraseña y preferencias del portal. Se repitió una consulta interrumpida y se intentaron dos reservas simultáneas del mismo horario. Se guardó una. |
| [Personal](../../tests/equipo.cjs) | Se configuró una sede y se crearon y editaron tres cuentas. La recepción solo vio los profesionales habilitados en su sede. |
| [Documentos](../../tests/documentos.cjs) | Se obtuvieron seis transcripciones PDF y se rechazaron doce accesos. El antecedente comunicado por el paciente se mantuvo sin verificar. |
| [Medicación](../../tests/medicacion.cjs) | Se rechazó una gestión con motivo y se inició otra. Dos sesiones respondieron en simultáneo. El paciente vio una única referencia válida. La reactivación del producto conservó la historia sin rehabilitar la autorización. |

## Condiciones de ejecución

Los dos ensayos usaron la instalación web definida en [docker-compose.yml](../../docker-compose.yml) y una base adicional para migración. La única variante de SQL se aplicó en esa base adicional. Se revisaron los esquemas vacíos de fase 1 y se cargaron [registros ficticios previos](../../tests/migracion.sql). Para identificar la versión de cada archivo se calculó su huella SHA-256.

| Ensayo | Inicio del registro, hora argentina | Esquema de migración | SHA-256 |
| --- | --- | --- | --- |
| A | 00:24:42 | Adjunto del proyecto | `189517530532d26eabf67f5cd3b5e9689236b789196baf2f861eb0d59cff3c52` |
| B | 00:29:24 | [Archivo del repositorio](../../bd_clinica_fase1.sql) | `ba46a67730df8656320c244b646e867f6da4ea9eb9e3cf93ff3acda327abe00d` |

La copia se hizo después de los recorridos del navegador y antes del relevamiento visual complementario. En cada ensayo, la base web se volcó e importó en un esquema nuevo de la misma instancia con un flujo en memoria. Las sumas comparan tablas de una misma ejecución. Los datos de ejemplo contienen fechas y valores aleatorios, por lo que las sumas pueden cambiar entre ejecuciones. A y B tuvieron 1.097 y 1.095 filas respectivamente. La diferencia de dos filas correspondió exclusivamente a auditoría.

El control de restauración se limitó a la base. No se probaron archivos subidos, recuperación en otra instancia, tiempo máximo de recuperación, entrega SMTP real, integración con financiadores, pruebas de carga sostenida ni una auditoría de seguridad exhaustiva. Los criterios de cierre de los cuatro hallazgos están en la página 12 del informe.

## Cómo repetir la verificación

Usá una copia de desarrollo de esta rama con los [requisitos de la batería aislada](../../README.md#verificación-aislada), además de `mktemp`, `sed` y `diff`. Los siguientes comandos se ejecutan desde la raíz del proyecto.

```bash
npm install --no-save --no-package-lock playwright@1.62.1
npx playwright install chromium
CLINICA_EVIDENCIA=1 bash tests/verificar.sh
```

Para repetir la migración A, indicá la ubicación de una copia de confianza del **esquema vacío**, previamente revisada. La carga se efectúa con la cuenta administrativa del contenedor de ensayo.

```bash
CLINICA_FASE1=/ruta/bd_clinica_fase1.sql CLINICA_EVIDENCIA=1 bash tests/verificar.sh
```

El modo opcional registra la ubicación de una carpeta temporal privada. La batería usual sigue disponible con `bash tests/verificar.sh`. Para usar un Chromium instalado, indicá su ruta con `CHROMIUM`. En el ensayo A también se consultó `composer audit --locked` de forma separada en el contenedor web. No informó avisos para las dependencias fijadas en ese momento.

- [datos.sh](../../tests/qa/datos.sh) inventaría el esquema, verifica las relaciones y compara origen y restauración. Los resultados se guardan en `data/estructura.tsv`, `data/antes.tsv`, `data/despues.tsv`, `data/relaciones*.tsv` y `data/restauracion.tsv`. Una comparación sin diferencias deja vacío `data/diferencias.txt`.
- [pantallas.cjs](../../tests/qa/pantallas.cjs) guarda capturas en `img/` y mediciones en `data/inspeccion.json`. Los rótulos, nombres accesibles y tablas con desplazamiento se registran como observaciones para revisar. La presencia de esos hallazgos no interrumpe la ejecución.
- Los archivos del informe y las matrices reflejan los ensayos documentados. Una ejecución nueva genera sus propios datos temporales y conserva intacta la documentación histórica.

## Verificación posterior de los scripts

Tras consolidar los scripts se volvió a ejecutar el modo de evidencia con la variante adjunta. Esta comprobación de reproducibilidad no se suma a los resultados A y B del informe. Pasaron otra vez los 94 controles de integración, los ocho recorridos, la restauración y las 160 mediciones. Se verificaron también los permisos de esquema de la cuenta de la aplicación, limitados a `SELECT`, `INSERT` y `UPDATE`, con `DELETE` otorgado específicamente en diez tablas.

Se observaron los mismos seis formularios con problemas de asociación de rótulos y las mismas siete áreas con desplazamiento horizontal. En cuatro tablas el ancho del contenido varió entre 4 y 7 píxeles respecto de B. La matriz conserva las medidas originales del ensayo B.
