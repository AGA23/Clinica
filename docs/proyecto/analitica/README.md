# Reportes, indicadores y recomendaciones

[Estudio en PDF](../reportes-indicadores.pdf) · [Versión editable](../reportes-indicadores.docx) · [Manual de usuario](../manual-usuario.pdf)

El ensayo del 19/12/2026 se realizó con datos ficticios, una profesional, un consultorio y ocho turnos de media hora en una instalación independiente de la [revisión d4832a8](https://github.com/AGA23/Clinica/tree/d4832a8864a0cd4a5c41844aa80ddf2aaf30d39a). La aplicación estaba en funcionamiento durante el corte. Se incluyen los archivos que entregó el servidor.

## Qué comprobar primero

| Pregunta | Control | Resultado |
| --- | --- | --- |
| ¿Cuántas personas tuvieron una consulta? | Contar titulares distintos con estado Completada. | Dos. La tarjeta Pacientes atendidos mostró ocho al contar también titulares con otros estados. |
| ¿Por qué sugiere reforzar recordatorios? | Revisar la tasa en KPIs B9 y el texto en C26 del [libro diario](dia.xlsx). | Una cancelación y cero ausencias sobre ocho turnos dan 12,5 % de pérdida combinada. El límite de la regla es 10 %. |
| ¿Coincide el cálculo de tiempos? | Comparar los minutos en Doctores y Dashboard. | La eficiencia profesional fue 60/630, la ocupación 90/630 y la eficiencia de sede 60/90. |
| ¿Cambió la actividad en el [libro mensual](mes.xlsx)? | Comparar las celdas B15 y B16 de KPIs. | La actividad se mantuvo. La base pasó de 630 a 19.530 minutos. |
| ¿Se guardó el mes? | Comparar el estado de la solicitud con el recuento posterior. | **No.** El botón Generar / Actualizar devolvió HTTP 500 y el histórico quedó vacío. |

## Evidencia y alcance

- [Control SQL previo](control.tsv). Primero figuran las cinco categorías de estado presentes, luego las cuatro categorías de cobertura. Los dos últimos renglones son la cantidad de titulares con cita completada y el total de filas mensuales antes de probar el formulario.
- [Métricas producidas por el controlador](metricas.json). El objeto `kpis_personalizados` contiene los valores que recibe la hoja KPIs. Los nombres corresponden al escenario de demostración.
- [Diálogos, descargas y guardado](navegador.txt) y [recuento de filas posterior](mensuales-final.tsv). Se registran siete marcos gráficos y tres diálogos abiertos. El control de los marcos no comprueba cada punto de las series.
- [27 controles de caja blanca](indicadores.csv). Incluyen los casos AG de agregación, VA sin datos, RE de recomendaciones y SE de clasificación de sede.
- [45 celdas del día](celdas.csv). La expectativa se aplica al resultado diario. La columna mensual es una lectura comparativa del mismo lugar en la segunda descarga.
- El capítulo 5.3 diferencia esos resultados de los ensayos de aceptación pendientes. Una coincidencia numérica tampoco acredita que los títulos sean correctos o que una recomendación sea pertinente.

## Cómo repetir las pruebas

Usar una copia de desarrollo, con los [requisitos generales de prueba](../../../README.md#arquitectura-y-pruebas), Python 3 y openpyxl. Desde la raíz se pueden verificar los dos libros adjuntos sin levantar servicios.

```bash
python3 tests/qa/validar_excel.py docs/proyecto/analitica
```

Para generar un conjunto nuevo, instalar Playwright y su navegador Chromium y ejecutar lo siguiente en la copia de desarrollo.

```bash
bash tests/qa/analitica.sh
```

El guion prepara un proyecto Docker Compose de nombre aleatorio, inicia la demostración y cancela la última cita pendiente. Al terminar elimina el proyecto y sus volúmenes. La carpeta indicada en la línea «Carpeta» permanece disponible para verificar los dos archivos. Aplicá a esa carpeta el mismo comando de Python, reemplazando el directorio publicado por la ruta del nuevo ensayo. La base semanal, la fecha del ensayo y la duración del mes explican diferencias entre resultados mensuales.

La salida satisfactoria del guion significa que se pudo observar el circuito y contrastar los controles incluidos. **La respuesta del guardado mensual se registra como diagnóstico.** Para considerar reparado H05 hay que verificar una respuesta funcional correcta, la persistencia de una fila por sede y período, y su actualización sin duplicados. No usar los datos de una clínica real para esta demostración.

[Entorno y consultas](../../../tests/qa/analitica.sh) · [Casos PHP](../../../tests/qa/indicadores.php) · [Prueba de navegador](../../../tests/qa/analitica.cjs) · [Comparador de libros](../../../tests/qa/validar_excel.py)
