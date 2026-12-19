# Defensa de la metodología

## Explicación breve en primera persona

Elegí el desarrollo incremental porque trabajo de forma individual y la clínica parte de una agenda de papel. Cada entrega resuelve una tarea que puedo demostrar y probar. Primero necesito saber quién atiende, en qué sede y en qué horario. Después puedo registrar al paciente y reservar el turno. Esa reserva me permite probar la llegada y la consulta. Finalmente puedo vincular la medicación con una atención concreta y mostrar al paciente la respuesta de su obra social.

Uso un tablero Kanban personal para organizar el trabajo. Mantengo una sola tarea en curso y, antes de cerrarla, verifico un caso correcto, un caso de rechazo y las funciones previas que podrían verse afectadas. Así puedo explicar qué agregué en cada entrega, cómo lo probé y qué queda por validar con el personal.

## Demostración con un caso de recepción

**Problema.** Una persona reservó con un plan que dejó de estar vigente. En una agenda de papel, el dato viejo puede quedar escrito junto al turno aunque la ficha ya se haya corregido.

1. **Identificar la necesidad.** En la entrevista simulada de la página 11, recepción necesita mantener el horario al corregir la cobertura.
2. **Enunciar la regla.** El requisito RF09 de la página 54 impide registrar la llegada con una afiliación inválida. El cambio de cobertura debe conservar el turno.
3. **Mostrar el comportamiento.** En un entorno de ensayo, abrir el turno pendiente del día con la afiliación dada de baja. Comprobar el aviso y la ausencia del botón de llegada. Elegir una cobertura válida o, para reproducir el caso probado, atención particular con el acuerdo del paciente ficticio.
4. **Aportar la evidencia.** Buscar CN09 en la página 362 y en la [matriz de caja negra](caja-negra.csv). El botón se habilitó tras la corrección y el turno pasó a espera. El [recorrido automatizado](../../../tests/atencion.cjs) permite repetirlo.
5. **Explicar el límite.** La aplicación consulta la vigencia local. La comunicación con la obra social y la decisión administrativa corresponden a la clínica.

## Demostración de informes ante la mesa examinadora

Usar el [cuaderno de reportes](../reportes-indicadores.pdf) y la [descarga del día de ensayo](../analitica/dia.xlsx). La referencia de página de esta sección corresponde al cuaderno de 45 páginas.

1. **Plantear la decisión.** En la página 5 se reconstruye la agenda. Preguntar si corresponde reforzar recordatorios cuando hay una cancelación y cero ausencias.
2. **Verificar el origen.** En la página 38 se muestran las consultas sobre citas y en la 39 se sigue el dato hasta KPIs. Dividir una pérdida por ocho turnos y multiplicar por cien. El resultado combinado es 12,5 %.
3. **Explicar la regla.** La página 36 compara los valores de entrada con el mensaje exacto. Con 10 % el programa considera efectivos los avisos. Con 10,01 % recomienda reforzarlos. Mostrar B9 y C26. La recomendación se produce al generar el archivo mediante una comparación programada.
4. **Fundamentar una decisión.** Con cinco turnos sin desenlace, aplazar el juicio sobre la jornada. Separar anulaciones avisadas, ausencias reales y cambios de horario decididos por la clínica. La decisión corresponde a dirección.
5. **Mostrar el límite técnico.** La página 37 distingue la descarga del mes y la escritura del histórico. La consulta de control encontró cero resúmenes después del error 500. Solicitar como criterio de aceptación una generación correcta, la lectura de la fila y la repetición sin duplicados.

### Respuestas breves sobre el componente inteligente

**¿Aprende con el tiempo?** En esta versión agrega registros y aplica reglas deterministas. Los umbrales están programados en PHP. Cada mensaje se puede reconstruir a partir de las celdas del archivo.

**¿Por qué aparecen tres eficiencias diferentes?** La eficiencia del profesional usa 60 minutos completados sobre 630 disponibles. La ocupación incluye otros 30 en curso. La sede compara los 60 completados con los 90 que suman los minutos completados y los cancelados.

**¿Cómo probar que un dato está mal rotulado?** Contar identificadores de pacientes distintos con estado Completada. El resultado fue dos y la tarjeta mostró ocho. Al incluir a todas las personas con turno se reproduce el valor de la tarjeta.

**¿Qué significa que las pruebas hayan coincidido?** Los cálculos y los mensajes seleccionados se comportaron como estaba programado. La prueba de la definición de negocio y la del cierre mensual revelaron problemas. Para corregirlos se necesita una nueva revisión y repetir los casos.

## Preguntas que pueden surgir

**¿Por qué no elegir cascada?** La clínica puede descubrir una excepción cuando ve la primera versión de la agenda. Revisar esa función antes de construir el portal reduce la cantidad de elementos que habría que cambiar juntos.

**¿Por qué no usar Scrum completo?** Una persona puede planificar, desarrollar, probar y revisar cada incremento con el referente de la clínica. Para este alcance se puede organizar la entrega sin mantener todas las responsabilidades y reuniones de un equipo Scrum.

**¿Qué diferencia hay entre el método y el tablero?** El modelo incremental determina qué parte utilizable se entrega y cómo se integra con lo anterior. El tablero muestra si una tarea está pendiente, en desarrollo, en prueba o terminada.

**¿El sistema ya está aceptado?** Las pruebas automatizadas permiten presentar el comportamiento observado. La aceptación requiere que las personas de la clínica realicen las tareas y documenten el resultado del [piloto](aceptacion.md). Las cuatro entrevistas son guiones académicos para contrastar con la institución.

**¿Qué haría si cambia un requisito?** Actualizaría la regla, el caso de prueba y el manual. Repetiría tanto la verificación modificada como los recorridos que usan ese dato. Si cambia la vigencia de una afiliación, revisaría reserva, llegada y cobertura de medicación.
