# Clínica · Gestión ambulatoria

Turnos, recepción, pacientes, obras sociales y seguimiento de atenciones en español de Argentina. Esta versión está preparada para **pruebas con datos ficticios**. Antes de usar datos de salud, revisar el [alcance normativo y operativo](docs/argentina.md) con dirección médica, seguridad y asesoría legal de la jurisdicción.

[Proyecto completo y manual de usuario en PDF y Word](docs/proyecto/) · [Reportes, indicadores y recomendaciones](docs/proyecto/reportes-indicadores.pdf) · [Libros y pruebas de informes](docs/proyecto/analitica/) · [Diagramas](docs/proyecto/diagramas/) · [Pruebas y diccionario de datos](docs/proyecto/anexos/)

## Apariencia

La ilustración de la selva misionera cambia del día a la noche. El modo claro usa celestes en el fondo, los paneles y los campos. Elegí el sol para el modo claro o la luna para el modo oscuro. El selector está en el ingreso y en la barra superior de todos los perfiles. Podés usar Tab y Enter. Cuando accedés por primera vez, la interfaz toma el tema del dispositivo. Al elegir otro, el navegador guarda tu preferencia localmente, incluso después de salir, y la comparte con las demás pestañas de la misma instalación. En equipos compartidos, la elección se aplica a quienes usan el mismo perfil del navegador.

| Modo claro | Modo oscuro |
| --- | --- |
| [![Agenda en modo claro](docs/inicio.png)](docs/inicio.png) | [![Agenda en modo oscuro](docs/inicio-oscuro.png)](docs/inicio-oscuro.png) |
| [Ingreso](docs/login.png) · [Celular](docs/inicio-movil.png) · [Obras sociales](docs/obras-sociales.png) | [Ingreso](docs/login-oscuro.png) · [Celular](docs/inicio-movil-oscuro.png) · [Obras sociales](docs/obras-sociales-oscuro.png) |

[Profesionales](docs/doctores.png) · [Reportes](docs/reportes.png). Todas las capturas usan datos ficticios.

En la agenda del equipo, elegí **En espera**, **En atención** o **Completados** para filtrar sin borrar la búsqueda. Volvé a elegir el indicador o pulsá **Turnos del día** para quitar el filtro de estado. Los indicadores corresponden al día completo. El gráfico de coberturas excluye ausencias y cancelaciones. Cada estado tiene una etiqueta de texto. Tomamos como referencias de diseño la [agenda de Cliniko](https://www.cliniko.com/features/appointments/) y la [guía de color del NHS](https://service-manual.nhs.uk/design-system/styles/colour).

## Actualizar una instalación que ya tiene la migración 002

**Esta versión requiere las migraciones 004, 005 y 006, en ese orden.** Los volúmenes existentes de Compose no ejecutan los archivos de inicialización de nuevo. Antes de actualizar, detené las escrituras y los recordatorios, prepará un respaldo cifrado y verificá que puedas restaurarlo en un entorno separado.

1. En una copia verificá el historial de migraciones y la presencia de `autorizaciones` (002), `catalogo_propuestas` (004), `recordatorio_entregas` (005) y `practica_cerrada` (006). Aplicá solo los pasos pendientes de [004](database/004_medicamentos.sql), [005](database/005_recordatorios.sql) y [006](database/006_continuidad.sql), una vez cada uno. Si ya aplicaste 005, ejecutá únicamente `mariadb --default-character-set=utf8mb4 -u operador -p bd_clinica < database/006_continuidad.sql` con la cuenta de migración.
2. Revisá el catálogo, las atenciones cerradas y el historial de avisos. La migración 006 conserva el nombre disponible al migrar y marca su origen como `migracion`. Si hubo cambios previos, el nombre original puede ser irrecuperable. Verificá la lectura de las prácticas cerradas, las nuevas columnas de citas y usuarios y la vista `cita_tratamiento`. La cuenta web requiere permisos para gestionar propuestas, presentaciones y avisos. Retirá los permisos de borrado sobre `farmacos` y `medicamento_presentaciones`. El archivo 003 es exclusivo de instalaciones nuevas dedicadas. Al actualizar, las sesiones anteriores requieren un nuevo ingreso.
3. Si falla algún paso, restaurá el respaldo antes de repetir. El DDL puede confirmar cambios parciales. Una vez validada la actualización, repetí el procedimiento en la instalación que corresponda, conservá el entorno y los volúmenes y reconstruí el servicio con `docker compose up -d --build --no-deps web`. Verificá el acceso con cada rol.

## Probar en una instalación nueva

Usar Docker con Compose v2, Git, Bash y OpenSSL. Los comandos se ejecutan desde la raíz de esta versión, en una carpeta y un proyecto Compose **sin volúmenes existentes**. Si ya tenés una instalación, leé primero la sección de actualización.

```bash
if [ ! -e .env ]; then
    (umask 077 && printf 'DB_PASS=%s\nDB_ROOT_PASS=%s\n' "$(openssl rand -hex 32)" "$(openssl rand -hex 32)" > .env)
fi
chmod 644 bd_clinica_fase1.sql database/*.sql
docker compose up --build -d --wait
docker compose exec -T -e CLINICA_PRUEBA=1 web php < tests/demo.php
```

Abrí [http://127.0.0.1:3000/clinica/](http://127.0.0.1:3000/clinica/). La última orden muestra una clave aleatoria para `admin`, `secretario`, `doctor` y `paciente`. El ejemplo carga ocho turnos ficticios de hoy, con distintos estados para explorar los perfiles. Usá otra fecha para reservar. El script se niega a poblar una base con datos de gestión. Evitá el antiguo `seed_demo.sql`, que usa credenciales fijas.

**Para empezar con la agenda vacía**, omití el comando de demostración y ejecutá `docker compose exec web php bin/admin.php miadmin`. El programa solicita la contraseña por terminal y crea el primer administrador. Conservá los secretos fuera del repositorio. Consultá [.env.example](.env.example) para cambiar el puerto o configurar HTTPS y SMTP.

1. En **Consultorios**, creá una sede y editá sus horarios de apertura. Cada consultorio admite una atención simultánea.
2. En **Profesionales**, creá una cuenta, asignale al menos un consultorio y configurá sus horarios con el botón de reloj. En **Recepción**, asigná cada cuenta a su sede.
3. Cargá obras sociales y prepagas con sus planes. Comprobá el convenio y el padrón correspondiente fuera del sistema. **Particular** está disponible sin crear una entidad.
4. En **Pacientes**, registrá la ficha y las afiliaciones. El acceso al portal es opcional. Administración debe verificar la identidad antes de habilitarlo.
5. Reservá un turno desde la ficha o la agenda. Desde el detalle, recepción registra la verificación de cobertura y la llegada. El profesional inicia la atención, carga la evolución y la cierra. Para aclaraciones posteriores, agregá un anexo.

En **Tratamientos**, las asignaciones al profesional y al consultorio aparecen identificadas al cerrar la atención. Se muestran primero las del profesional y después las de la sede. Las demás prácticas activas siguen disponibles. El profesional puede registrar una presentación habilitada o un nombre manual en la evolución. El texto libre queda fuera del catálogo y del circuito de autorizaciones de medicación. Esta función no emite recetas.

## Actualizar una base de fase 1

**No importes el esquema inicial sobre datos existentes.** El cambio de versión del motor, los permisos y la migración son operaciones separadas. Compose ejecuta los archivos de inicialización una sola vez al crear el volumen. Cambiar las claves del archivo de entorno tampoco cambia las cuentas ya creadas en MariaDB.

1. Detené las escrituras, incluidos los trabajos de correo. Conservá una copia cifrada del código anterior, configuración, imágenes y base completa, con eventos, rutinas, triggers y sus definidores. Ensayá la restauración en un entorno aislado. Registrá los totales de pacientes, usuarios, afiliaciones, citas y atenciones.
2. Restaurá la copia en **MariaDB 11.4**, en un volumen independiente. Evitá montar un volumen antiguo directamente con la versión nueva del motor. Revisá cotejamientos, zona horaria, definidores, duplicados y diferencias con el esquema de fase 1.
3. Aplicá [002](database/002_gestion.sql), [004](database/004_medicamentos.sql), [005](database/005_recordatorios.sql) y [006](database/006_continuidad.sql), en ese orden, una vez cada uno. Usá una cuenta de migración con privilegios para tablas, rutinas y triggers que seguirá disponible como definidor. Por ejemplo, con credenciales solicitadas en la terminal y el cliente MariaDB local, ejecutá `mariadb -u operador -p bd_clinica < database/002_gestion.sql`. Evitá `--force`.
4. La migración verifica CUIT y afiliaciones activas repetidas, duración y superposición de turnos. Reconstruye la ocupación por minuto de profesional, paciente y consultorio. Reservá espacio adicional para las tablas temporales e índices. Ante cualquier error, detené el proceso. El DDL hace confirmaciones implícitas. Restaurá la copia antes de repetir.
5. Usá una cuenta independiente de privilegios limitados para la web. [003_permisos.sql](database/003_permisos.sql) es exclusivo de la instalación nueva dedicada de Compose. **Revoca todos los privilegios de la cuenta clinica@%** antes de otorgar los necesarios. En un servidor compartido prepará permisos específicos con el DBA.
6. Compará totales, revisá citas históricas, datos faltantes de vigencia, afiliaciones, permisos y acceso con cada rol. Probá dos reservas simultáneas y la recuperación ante fallas. Recién después de la aceptación de la clínica, repetí el procedimiento sobre una copia actualizada durante una ventana de mantenimiento. Para volver atrás, detené la web, recuperá la versión y respaldo anteriores y conciliá cualquier movimiento posterior.

Para una instalación manual vacía, el orden es [bd_clinica_fase1.sql](bd_clinica_fase1.sql), [002_gestion.sql](database/002_gestion.sql) y [004_medicamentos.sql](database/004_medicamentos.sql). Usá UTF-8 de cuatro bytes, InnoDB, PHP 8.4 y las extensiones del [Dockerfile](Dockerfile). El servicio web espera la ruta `/clinica/`, Apache con mod_rewrite y las restricciones de [.htaccess](.htaccess). No expongas el árbol del proyecto con un servidor que ignore estas reglas.

## Roles y funcionamiento

| Perfil | Alcance |
| --- | --- |
| Administración | Configuración, cuentas, agenda general, catálogo de coberturas, fichas, informes, auditoría, propuestas de catálogo y registro de respuestas de financiadores. |
| Recepción | Agenda del consultorio asignado, gestiones de medicación de su sede, directorio de pacientes y afiliaciones compartido por la clínica. Sin acceso a evoluciones. |
| Profesional | Agenda propia, antecedentes durante la atención, evoluciones y anexos propios, revisión de presentaciones y pedidos de cobertura de sus atenciones. |
| Paciente | Sus turnos, coberturas, antecedentes informados, evoluciones cerradas, solicitud de copia, respuestas de cobertura de medicación y preferencia de correo. |

La agenda usa la hora de Buenos Aires. El portal ofrece consultas generales de 30 minutos. Recepción puede definir otras duraciones para consultas generales. Para reservar una práctica, asignala tanto al profesional como al consultorio. El sistema valida esa combinación al guardar, toma la duración del catálogo y reserva al menos 15 minutos. La reprogramación conserva la práctica. Al cerrar, el profesional indica qué hizo efectivamente. El nombre queda registrado aunque se renombre la práctica después. La disponibilidad cruza los horarios del profesional, del consultorio y del paciente, incluso si el paciente tiene otro turno en otra sede. Ante una falla de conexión usá **Reintentar consulta**. Si otra persona ocupó el horario mientras completabas el formulario, revisá los datos recuperados y elegí una nueva hora. Las ausencias se registran manualmente.

En **Inicio**, recepción gestiona turnos abiertos y los profesionales ven pacientes en espera o en atención. **Agenda** permite revisar el día completo. El paciente encuentra sus turnos de hoy, próximos y anteriores en **Mis turnos**. Puede informar antecedentes y el profesional puede verificar cada uno durante el cierre. Quedan registrados el autor y la fecha.

En **Profesionales**, la baja exige resolver los turnos abiertos. Para revocar el acceso inmediatamente, usá **Suspender acceso**. Administración y recepción ven los turnos afectados al entrar. Reprogramá las reservas pendientes con otro profesional habilitado o contactá al paciente. Una atención iniciada conserva su autor. Coordiná su resolución con dirección médica. La reactivación requiere un nuevo ingreso. Completá los datos de contacto de la sede para que el portal pueda mostrarlos.

Si una autorización figura como rechazada, recepción debe corregir la cobertura, registrar una nueva respuesta o confirmar expresamente la llegada con el rechazo pendiente. Esta última decisión se audita y conserva el rechazo.

Las afiliaciones se renuevan dando de baja la anterior y agregando otra. Para corregir un turno pendiente o en espera, abrí **Cambiar cobertura del turno** y elegí una afiliación vigente o atención particular. Se conservan horario, profesional y llegada. La agenda señala los turnos que requieren revisar la cobertura antes de registrar la llegada. Cambiar de plan o reprogramar conserva las verificaciones anteriores en el historial y exige volver a verificar la autorización con la entidad.

En **Obras sociales** se muestran hasta diez próximas fechas con turnos que necesitan corregir la cobertura, según la sede del usuario. Al desactivar un plan o entidad, las verificaciones de turnos abiertos afectados vuelven a pendiente. Si la afiliación actual sigue vigente, esperá al inicio de su reemplazo para darla de baja.

### Medicamentos y financiadores

1. En **Medicamentos → Nueva presentación**, administración o el profesional cargan el nombre genérico, la presentación y, si corresponde, la clasificación de uso crónico y la fuente. Queda pendiente. Una segunda cuenta de perfil profesional debe revisarla en **Por revisar**. Si la cargó administración puede revisarla el único profesional de la clínica. El rechazo exige un motivo. En **Revisiones** quedan autor, decisión, fecha y revisor.
2. Desde **Catálogo** se puede suspender una presentación indicando el motivo. Reactivarla requiere otra revisión independiente. Las presentaciones anteriores a la migración conservan su estado y se identifican como registros previos. Revisalas antes de habilitar el uso real del sistema. La suspensión no modifica las historias cerradas.
3. En **Mis atenciones**, el profesional abre una atención cerrada y elige **Solicitar cobertura de medicación**. Selecciona la línea de catálogo y una afiliación vigente del mismo paciente. Confirma la gestión con el paciente y la envía a recepción. La solicitud es interna.
4. Administración o recepción de la sede consultan al financiador por el canal del convenio. En **Cobertura de medicación** registran la respuesta. Autorizada y No requiere exigen una referencia. Solo Autorizada admite una fecha de vencimiento. Para rechazo o cancelación hace falta un motivo que se mostrará al paciente. El resultado queda cerrado. Para reiterar una gestión rechazada, cancelada o vencida, el profesional inicia otra solicitud.
5. El paciente y su profesional consultan la respuesta en **Cobertura de medicación**. La revisión del catálogo, la autorización del turno y la de cada medicamento son independientes. Si se suspende la presentación o se desactiva la cobertura, la respuesta previa requiere revisión aunque después se reactiven.

Los recordatorios están desactivados por defecto. El paciente puede aceptarlos o revocarlos en **Mi cuenta**. `docker compose exec -T web php cron/enviar_recordatorios.php` cuenta hasta 100 pendientes por lote. Para envío real, configurá las variables SMTP, STARTTLS o SMTPS con puerto configurable, una plantilla sin datos clínicos y un programador externo con el argumento `--enviar`. El proceso vuelve a comprobar el turno y el consentimiento antes de cada entrega. La migración 005 registra los intentos persistentes. Registra los avisos confirmados y omite turnos modificados mientras recorre el lote. Revisá los fallos antes de reintentar. Una interrupción o un resultado SMTP incierto exige conciliación manual; el mismo turno y fecha no se reenvía automáticamente.

## Arquitectura y pruebas

El controlador frontal despacha los módulos nuevos hacia [src](src). La validación, la sesión y las operaciones de agenda, personas, coberturas e historia están separadas de [las vistas](Vistas/ui). Las escrituras usan transacciones, controles de versión para cambios concurrentes y restricciones en MariaDB. Algunos módulos de personal, tratamientos y reportes conservan componentes MVC anteriores, con acceso restringido a administración. La aplicación limita las rutas AJAX antiguas y deja de publicar documentos por UUID.

El panel administrativo utiliza [AdminLTE 4.10.5](https://github.com/ColorlibHQ/AdminLTE/releases/tag/v4.10.5), Bootstrap 5.3.9 y DataTables 2.3.8 con Responsive 3.0.8. El CSS de AdminLTE incluye Bootstrap. La aplicación coordina el tema a través de `tema.js`. Los recursos se sirven localmente. [El inventario](tests/recursos.json) registra los paquetes publicados en npm, la integridad del paquete y el SHA-256 de cada archivo distribuido. Se omiten las referencias a mapas de fuentes y se normalizan los saltos de línea de las licencias. La imagen de Docker excluye las vistas antiguas y las bibliotecas de AdminLTE 2 y Bootstrap 3. Apache bloquea esos recursos en instalaciones sobre el árbol de fuentes.

Usá `node tests/arquitectura.cjs` para comprobar la separación de las vistas y servicios, las rutas de recursos, los atributos de Bootstrap y las sumas del panel. Esta prueba funciona sin servidor. Para comprobar las dependencias PHP, ejecutá `docker compose exec -T web composer audit --locked`. Si una red institucional utiliza una autoridad certificadora propia, Docker BuildKit admite el secreto de compilación opcional `ca` con el paquete de certificados de confianza.

### Verificación aislada

El [informe de pruebas en PDF y Word](docs/qa/) incluye la revisión de interfaces, arquitectura y base de datos. Para obtener también las capturas y la verificación de restauración en un directorio temporal, usá `CLINICA_EVIDENCIA=1 bash tests/verificar.sh`.

Desde la raíz del repositorio, usá Bash, Docker con Compose v2 y BuildKit, Node.js, npm, OpenSSL, curl, cmp y awk. Para instalar Playwright y Chromium en el entorno de desarrollo y ejecutar la batería completa, corré lo siguiente.

```bash
npm install --no-save --no-package-lock playwright
npx playwright install chromium
bash tests/verificar.sh
```

Si ya tenés Playwright y un ejecutable compatible, podés usar `CHROMIUM=/usr/bin/chromium bash tests/verificar.sh`. La variable opcional `CLINICA_CA` indica la ruta al paquete de certificados para la compilación.

[El script](tests/verificar.sh) crea un proyecto de Compose con nombre, puerto local y contraseñas temporales. Omite el archivo `.env`, desactiva SMTP y prepara una [base en memoria](tests/compose.yaml) con el SQL de fase 1, la migración y los permisos. Genera pacientes y personal de ensayo. Revisa la arquitectura, la sintaxis, las extensiones PHP y los recursos de AdminLTE. Ejecuta las pruebas de integración, los [33 casos de caja blanca](tests/caminos.php) y nueve recorridos en Chromium, incluido el de [continuidad de atención](tests/continuidad.cjs). Al salir, retira los contenedores, la red, la imagen web y los volúmenes de ese proyecto.

El script ensaya además la migración en una segunda base temporal con datos ficticios previos. Usa por defecto el esquema del repositorio. Para comprobar otra copia del esquema vacío de fase 1, usá `CLINICA_FASE1=/ruta/bd_clinica_fase1.sql bash tests/verificar.sh`. Indicá únicamente un SQL de confianza, revisado y sin datos de pacientes. Se importa con permisos de administración dentro del contenedor de prueba.

Para una prueba puntual, usá únicamente una instalación de demostración descartable. Las pruebas del navegador modifican sus datos. Atención necesita turnos pendientes del día y documentos necesita las transcripciones de [la demostración actual](tests/demo.php). La prueba de integración requiere una base sin avisos pendientes. Revierte sus escrituras dentro de la transacción, aunque los contadores de autoincremento pueden avanzar.

```bash
docker compose exec -T -e CLINICA_PRUEBA=1 web php < tests/integracion.php
docker compose exec -T web php cron/enviar_recordatorios.php
read -rs -p "Clave de demostración " CLAVE_DEMO
CLINICA_PRUEBA=1 CLAVE_DEMO="$CLAVE_DEMO" PUERTO=3000 node tests/perfiles.cjs
unset CLAVE_DEMO
```

El [registro de pruebas](docs/verificacion.md) detalla los resultados y límites de esta revisión. Las fuentes Manrope y Source Serif 4, Phosphor Icons y Chart.js se sirven localmente con sus licencias en [assets](Vistas/ui/assets).

## Preparación de producción

Consultá [docs/produccion.md](docs/produccion.md) antes de desplegar esta rama. Las instalaciones existentes requieren las migraciones pendientes hasta la 006 tras un respaldo verificado. No usar datos reales hasta completar las pruebas y los controles pendientes.
