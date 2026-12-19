# Sistema de Gestión Clínica

Una clínica ambulatoria lleva su agenda en papel. Cuando una persona cambia de plan entre la reserva y la consulta, recepción debe revisar la cobertura, conservar el horario y avisar al profesional. El proyecto sigue ese caso desde las entrevistas hasta las pruebas y el manual.

| Documento | Para leer | Para editar |
| --- | --- | --- |
| Proyecto completo, con el manual incluido · 427 páginas | [PDF](sistema-gestion-clinica.pdf) | [Word](sistema-gestion-clinica.docx) |
| Reportes, indicadores y recomendaciones · 45 páginas | [PDF](reportes-indicadores.pdf) | [Word](reportes-indicadores.docx) |
| Manual independiente para los cuatro perfiles · 42 páginas | [PDF](manual-usuario.pdf) | [Word](manual-usuario.docx) |

Los tres índices tienen enlaces internos. Las portadas de Word dejan campos para institución, facultad o sede, carrera, autoría, tutoría, localidad y fecha. Si cambia la extensión del texto, revisá los números impresos del índice antes de entregar la versión editada.

Las cuatro entrevistas son **simulaciones académicas** basadas en las funciones de la aplicación. El escenario inicial, el organigrama, las planillas y el cronograma son propuestas a validar. Las capturas y los resultados de software corresponden a una instalación de prueba con datos ficticios. Queda pendiente la aceptación por parte de la clínica.

## Dónde encontrar cada apartado

| Páginas del proyecto completo | Contenido |
| --- | --- |
| 4–29 | Planificación, diez conductas, cuatro entrevistas y sus informes, alternativas y cronograma individual de 44 actividades. |
| 30–83 | Análisis, 42 acontecimientos con sus diagramas y diccionario, controles de acceso y casos de uso. |
| 84–170 | Diseño, arquitectura, 44 tablas, tres vistas, disparadores y estructura SQL. |
| 171–197 | Pantallas de ingreso y de las 23 rutas autenticadas, navegación, entradas, funciones, salidas y controles. |
| 198–226 | **Informes y recomendaciones.** Jornada reconstruida, indicadores, decisiones, metas, seis hojas y verificación visual de la exportación. |
| 227–240 | Implantación, resguardo, migración, controles de integridad y restauración. |
| 241–353 | Fichas de 113 métodos. Las páginas 314–353 desarrollan el controlador, las consultas y el generador de informes. |
| 354–376 | Pruebas de caja blanca y caja negra. Las páginas 364–375 se concentran en los informes. |
| 377–382 | Conclusiones, formularios en papel y bibliografía. |
| 383–421 | Manual de usuario con los procedimientos por rol. |
| 422–427 | Índice con vínculos internos. |

El documento de informes y el manual independiente reúnen materiales incluidos en el proyecto completo. Conservan la numeración de los apartados para poder citarlos en la defensa. La paginación corresponde a los PDF publicados.

## Qué demostró la prueba de reportes

El 19/12/2026 se reconstruyó una jornada de ocho turnos. Dos personas tuvieron una consulta terminada. Una cancelación y ninguna ausencia produjeron una tasa combinada de 12,5 %. La planilla sugirió reforzar recordatorios. El caso permite justificar por qué la decisión requiere verificar las causas en la agenda.

Los [27 controles de cálculo y 45 celdas diarias](analitica/) coincidieron con la implementación esperada. **La acción Generar / Actualizar devolvió HTTP 500 y no guardó el corte mensual.** La descarga del mes sí produjo un libro de seis hojas. Los problemas de interpretación, presentación y persistencia están identificados en H05 a H10. Esta edición documenta la versión ensayada y conserva el comportamiento del programa.

[Libro diario](analitica/dia.xlsx) · [Libro mensual](analitica/mes.xlsx) · [Pruebas y reproducción](analitica/) · [Manual para la defensa](anexos/defensa.md)

## Cómo justificar la metodología

[Guion breve para la defensa y demostración con una cobertura vencida](anexos/defensa.md)

El **desarrollo incremental** permite que una sola persona termine y pruebe una función antes de sumar la siguiente. El orden responde a los datos que cada tarea necesita. Para verificar una cobertura hace falta un turno y para pedir la cobertura de una medicación hace falta una atención cerrada con esa presentación. Las páginas 26 a 29 explican la elección y estiman el trabajo. Kanban personal se usa para ordenar las tareas con una sola en curso.

| Incremento | Demostración al cierre | Requisitos y casos de caja negra | Reportes, indicadores y recomendaciones · 45 páginas | [PDF](reportes-indicadores.pdf) | [Word](reportes-indicadores.docx) |
| Manual independiente |
| --- | --- | --- | --- |
| I1. Acceso y recursos | Iniciar sesión, asignar personal y obtener las franjas disponibles. | RF01–03 y CN01–03 | Págs. 3–8 |
| I2. Fichas y coberturas | Crear una ficha, mantener un plan y detectar una baja. | RF04–06 y CN04–06 | Págs. 20–23 y 26 |
| I3. Agenda | Resolver una reserva simultánea, verificar el plan y registrar la llegada. | RF07–09 y CN07–09 | Págs. 24–28 |
| I4. Atención | Iniciar, cerrar y anexar una aclaración sin sustituir la evolución. | RF10–12 y CN10–12 | Págs. 28–30 |
| I5. Medicación | Proponer una presentación, revisarla y gestionar la respuesta de la entidad para el paciente. | RF13–15 y CN13–15 | Págs. 31–35 y 37 |
| I6. Portal e informes | Solicitar una copia, cambiar recordatorios y exportar un período. | RF16–18 y CN16–18 | Págs. 5, 9–19 y 36–39 |

## Diagramas y datos

Los [56 láminas SVG](diagramas/) se pueden ampliar o abrir en un editor vectorial. Los códigos coinciden con las figuras del documento.

- Las láminas A01–A42 desglosan los 42 acontecimientos, tres por archivo. Los gráficos R01–R09 cubren el [circuito de informes](diagramas/R01.svg), las [recomendaciones](diagramas/R03.svg), la [utilización de tiempos](diagramas/R05.svg) y el [cierre mensual](diagramas/R07.svg), entre otros temas.
- El relevamiento incluye [organización](diagramas/01-organizacion.svg), [circuito en papel](diagramas/02-actual.svg) y [cronograma](diagramas/03-cronograma.svg).
- El análisis incluye [contexto](diagramas/04-contexto.svg), [flujo de datos general](diagramas/05-dfd-general.svg), [acceso](diagramas/06-eventos-1.svg), [fichas](diagramas/07-eventos-2.svg), [agenda](diagramas/08-eventos-3.svg), [atención](diagramas/09-eventos-4.svg), [medicamentos](diagramas/10-eventos-5.svg), [portal](diagramas/11-eventos-6.svg) y [casos de uso](diagramas/12-casos-de-uso.svg).
- Las secuencias cubren [reserva](diagramas/13-secuencia-turno.svg), [revisión del catálogo](diagramas/14-secuencia-catalogo.svg) y [cobertura individual](diagramas/15-secuencia-cobertura.svg). También se incluyen la [actividad de consulta](diagramas/16-actividad.svg) y los estados del [turno](diagramas/17-estados-turno.svg), la [presentación](diagramas/18-estados-medicacion.svg) y la [gestión](diagramas/19-estados-gestion.svg).
- El diseño técnico abarca [componentes](diagramas/20-componentes.svg), [clases](diagramas/21-clases.svg), [despliegue](diagramas/22-despliegue.svg), [navegación](diagramas/23-navegacion.svg) e [implantación](diagramas/24-implementacion.svg).
- Los grafos de caja blanca describen la [validación de un identificador](diagramas/25-control-id.svg) y el [control de una transacción](diagramas/26-control-tx.svg).
- El [modelo general de 44 tablas](diagramas/ER-00.svg) se desglosa en [personal](diagramas/ER-01.svg), [consultorios](diagramas/ER-02.svg), [afiliaciones](diagramas/ER-03.svg), [atenciones](diagramas/ER-04.svg), [medicación](diagramas/ER-05.svg) y [gestión](diagramas/ER-06.svg).

El [diccionario físico](anexos/diccionario.csv) reúne las 348 columnas de las tablas y las 41 de las tres vistas. Las [60 claves foráneas](anexos/claves-foraneas.csv) corresponden a 62 pares de columnas por las referencias compuestas. Los [archivos de migración](../../database/) y el [esquema de partida](../../bd_clinica_fase1.sql) se conservan en el repositorio. Para instalar o actualizar, seguí las [instrucciones según el estado de la base](../../README.md).

## Pruebas y límites

El 18 de diciembre de 2026 se evaluó la [revisión 3f59d71](https://github.com/AGA23/Clinica/tree/3f59d716702d8fc6485f745c106aba4b8b3d8f1c) con las comprobaciones adicionales de [caminos.php](../../tests/caminos.php). Se capturaron pasos intermedios del navegador para el manual y se consultaron los metadatos de MariaDB para los anexos.

| Material | Interpretación |
| --- | --- |
| [Caja negra](anexos/caja-negra.csv) | 18 escenarios seleccionados de los recorridos de navegador. Incluye entrada, resultado esperado, resultado observado y archivo de prueba. |
| [Caja blanca](anexos/caja-blanca.csv) | 33 casos dirigidos por el código. Las rutas se deducen de las decisiones y se contrastan con las salidas. No se midió cobertura de líneas. |
| [Ejecución](anexos/ejecucion.txt) | Salida seleccionada sin credenciales. Pasaron 94 controles de integración y ocho recorridos de navegador. En las 23 rutas por cuatro perfiles se obtuvieron 39 accesos y 53 denegaciones esperadas. |
| [Comparación de las ejecuciones](anexos/repeticion.csv) | El ensayo de migración adicional partió del SQL aportado en la primera ejecución y del SQL del repositorio en la segunda. Los dos entornos web usaron la instalación actual. Coincidieron los controles y hallazgos de las dos ejecuciones completas. |
| [Informe técnico anterior](../qa/) | Evidencia complementaria de accesibilidad, tamaños de pantalla, estructura, relaciones y restauración. |
| [Aceptación del piloto](anexos/aceptacion.md) | Formulario en blanco para que la institución evalúe los procedimientos con usuarios reales y datos de ensayo. |

Los grupos de pruebas se superponen. La comparación de las restauraciones está en las páginas 235 a 238. Las observaciones de interfaz, arquitectura e informes figuran en las páginas 225, 374 y 376. Persisten observaciones sobre accesibilidad, tablas en celulares, scripts administrativos y reglas de comparación en la base. La revisión no acredita aptitud clínica ni cumplimiento legal. Consultá el [alcance de uso en Argentina](../argentina.md).

Para repetir las comprobaciones en una copia de desarrollo con las [dependencias indicadas](../../README.md#arquitectura-y-pruebas), ejecutá desde la raíz del proyecto el siguiente comando.

```bash
CLINICA_EVIDENCIA=1 bash tests/verificar.sh
```

El script prepara y retira un entorno aislado. La opción de evidencia genera capturas y comparaciones de datos en un directorio temporal. Las capturas adicionales de formularios a mitad de los recorridos pertenecen a esta edición del manual.
