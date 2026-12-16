# Clínica · Gestión ambulatoria

Turnos, recepción, pacientes, obras sociales y seguimiento de atenciones en español de Argentina. Esta versión está preparada para **pruebas con datos ficticios**. Antes de usar datos de salud, revisar el [alcance normativo y operativo](docs/argentina.md) con dirección médica, seguridad y asesoría legal de la jurisdicción.

## Apariencia

La ilustración de la selva misionera cambia del día a la noche. El modo claro usa celestes en el fondo, los paneles y los campos. Elegí el sol para el modo claro o la luna para el modo oscuro. El selector está en el ingreso y en la barra superior de todos los perfiles. Podés usar Tab y Enter. Cuando accedés por primera vez, la interfaz toma el tema del dispositivo. Al elegir otro, el navegador guarda tu preferencia localmente, incluso después de salir, y la comparte con las demás pestañas de la misma instalación. En equipos compartidos, la elección se aplica a quienes usan el mismo perfil del navegador.

| Modo claro | Modo oscuro |
| --- | --- |
| [![Agenda en modo claro](docs/inicio.png)](docs/inicio.png) | [![Agenda en modo oscuro](docs/inicio-oscuro.png)](docs/inicio-oscuro.png) |
| [Ingreso](docs/login.png) · [Celular](docs/inicio-movil.png) · [Obras sociales](docs/obras-sociales.png) | [Ingreso](docs/login-oscuro.png) · [Celular](docs/inicio-movil-oscuro.png) · [Obras sociales](docs/obras-sociales-oscuro.png) |

[Profesionales](docs/doctores.png) · [Reportes](docs/reportes.png). Todas las capturas usan datos ficticios.

En la agenda del equipo, elegí **En espera**, **En atención** o **Completados** para filtrar sin borrar la búsqueda. Volvé a elegir el indicador o pulsá **Turnos del día** para quitar el filtro de estado. Los indicadores corresponden al día completo. El gráfico de coberturas excluye ausencias y cancelaciones. Cada estado tiene una etiqueta de texto. Tomamos como referencias de diseño la [agenda de Cliniko](https://www.cliniko.com/features/appointments/) y la [guía de color del NHS](https://service-manual.nhs.uk/design-system/styles/colour).

Si ya aplicaste la migración 002 en esta rama, la nueva interfaz y los cambios en la atención usan ese mismo esquema. Para actualizar el servicio web de Compose, conservá el archivo de entorno y los volúmenes y ejecutá `docker compose up -d --build --no-deps web` desde la instalación correspondiente.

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

En **Tratamientos**, las asignaciones al profesional y al consultorio aparecen identificadas al cerrar la atención. Se muestran primero las del profesional y después las de la sede. Las demás prácticas activas siguen disponibles. En **Medicamentos** podés cargar un fármaco y sus presentaciones. El profesional puede elegir una presentación activa y aprobada en el catálogo local o registrar un nombre manual. Se conserva la referencia a la presentación en el registro clínico. Esta función no emite recetas.

## Actualizar una base de fase 1

**No importes el esquema inicial sobre datos existentes.** El cambio de versión del motor, los permisos y la migración son operaciones separadas. Compose ejecuta los archivos de inicialización una sola vez al crear el volumen. Cambiar las claves del archivo de entorno tampoco cambia las cuentas ya creadas en MariaDB.

1. Detené las escrituras, incluidos los trabajos de correo. Conservá una copia cifrada del código anterior, configuración, imágenes y base completa, con eventos, rutinas, triggers y sus definidores. Ensayá la restauración en un entorno aislado. Registrá los totales de pacientes, usuarios, afiliaciones, citas y atenciones.
2. Restaurá la copia en **MariaDB 11.4**, en un volumen independiente. Evitá montar un volumen antiguo directamente con la versión nueva del motor. Revisá cotejamientos, zona horaria, definidores, duplicados y diferencias con el esquema de fase 1.
3. Aplicá **solo** [database/002_gestion.sql](database/002_gestion.sql) una vez a esa base. Usá una cuenta de migración con privilegios para tablas, rutinas y triggers que seguirá disponible como definidor. Por ejemplo, con credenciales solicitadas en la terminal y el cliente MariaDB local, ejecutá `mariadb -u operador -p bd_clinica < database/002_gestion.sql`. Evitá `--force`.
4. La migración verifica CUIT y afiliaciones activas repetidas, duración y superposición de turnos. Reconstruye la ocupación por minuto de profesional, paciente y consultorio. Reservá espacio adicional para las tablas temporales e índices. Ante cualquier error, detené el proceso. El DDL hace confirmaciones implícitas. Restaurá la copia antes de repetir.
5. Usá una cuenta independiente de privilegios limitados para la web. [003_permisos.sql](database/003_permisos.sql) es exclusivo de la instalación nueva dedicada de Compose. **Revoca todos los privilegios de la cuenta clinica@%** antes de otorgar los necesarios. En un servidor compartido prepará permisos específicos con el DBA.
6. Compará totales, revisá citas históricas, datos faltantes de vigencia, afiliaciones, permisos y acceso con cada rol. Probá dos reservas simultáneas y la recuperación ante fallas. Recién después de la aceptación de la clínica, repetí el procedimiento sobre una copia actualizada durante una ventana de mantenimiento. Para volver atrás, detené la web, recuperá la versión y respaldo anteriores y conciliá cualquier movimiento posterior.

Para una instalación manual vacía, el orden es [bd_clinica_fase1.sql](bd_clinica_fase1.sql) y después [002_gestion.sql](database/002_gestion.sql). Usá UTF-8 de cuatro bytes, InnoDB, PHP 8.4 y las extensiones del [Dockerfile](Dockerfile). El servicio web espera la ruta `/clinica/`, Apache con mod_rewrite y las restricciones de [.htaccess](.htaccess). No expongas el árbol del proyecto con un servidor que ignore estas reglas.

## Roles y funcionamiento

| Perfil | Alcance |
| --- | --- |
| Administración | Configuración, cuentas, agenda general, catálogo de coberturas, fichas, informes, auditoría y seguimiento de solicitudes. |
| Recepción | Agenda del consultorio asignado, directorio de pacientes y afiliaciones compartido por la clínica. Sin acceso a evoluciones. |
| Profesional | Agenda propia, antecedentes durante la atención, evoluciones y anexos propios. |
| Paciente | Sus turnos, coberturas, antecedentes informados, evoluciones cerradas, solicitud de copia y preferencia de correo. |

La agenda usa la hora de Buenos Aires. El portal ofrece turnos nuevos de 30 minutos. Recepción puede definir otras duraciones. Las ausencias se registran manualmente. Las afiliaciones se renuevan dando de baja la anterior y agregando otra. Revisá los turnos pendientes después de cada cambio. Los datos de la cobertura de un turno se conservan. Reprogramar obliga a verificar nuevamente la autorización.

Los recordatorios están desactivados por defecto. El paciente puede aceptarlos o revocarlos en **Mi cuenta**. `docker compose exec -T web php cron/enviar_recordatorios.php` solo cuenta pendientes. Para envío real, configurá las variables SMTP, STARTTLS en puerto 587, una plantilla sin datos clínicos y un programador externo con el argumento `--enviar`. Verificá destinatarios, fallas y posibles duplicados ante interrupciones. El servicio web no programa el envío.

## Arquitectura y pruebas

El controlador frontal despacha los módulos nuevos hacia [src](src). La validación, la sesión y las operaciones de agenda, personas, coberturas e historia están separadas de [las vistas](Vistas/ui). Las escrituras usan transacciones, controles de versión para cambios concurrentes y restricciones en MariaDB. Los catálogos y reportes conservan componentes MVC anteriores, con acceso restringido a administración. La aplicación limita las rutas AJAX antiguas y deja de publicar documentos por UUID.

El panel administrativo utiliza [AdminLTE 4.10.5](https://github.com/ColorlibHQ/AdminLTE/releases/tag/v4.10.5), Bootstrap 5.3.9 y DataTables 2.3.8 con Responsive 3.0.8. El CSS de AdminLTE incluye Bootstrap. La aplicación coordina el tema a través de `tema.js`. Los recursos se sirven localmente. [El inventario](tests/recursos.json) registra los paquetes publicados en npm, la integridad del paquete y el SHA-256 de cada archivo distribuido. Se omiten las referencias a mapas de fuentes y se normalizan los saltos de línea de las licencias. La imagen de Docker excluye las vistas antiguas y las bibliotecas de AdminLTE 2 y Bootstrap 3. Apache bloquea esos recursos en instalaciones sobre el árbol de fuentes.

Usá `node tests/arquitectura.cjs` para comprobar la separación de las vistas y servicios, las rutas de recursos, los atributos de Bootstrap y las sumas del panel. Esta prueba funciona sin servidor. Para comprobar las dependencias PHP, ejecutá `docker compose exec -T web composer audit --locked`. Si una red institucional utiliza una autoridad certificadora propia, Docker BuildKit admite el secreto de compilación opcional `ca` con el paquete de certificados de confianza.

Ejecutá las siguientes comprobaciones **solo en una base de pruebas**.

```bash
docker compose exec -T -e CLINICA_PRUEBA=1 web php < tests/integracion.php
docker compose exec -T web php cron/enviar_recordatorios.php
```

El primer comando revierte los registros creados. Los contadores de autoincremento pueden avanzar. Para probar la interfaz con Node.js y Chromium, partí del ejemplo de cuatro perfiles. Este recorrido **deja datos ficticios** en la base. Ingresá la clave de demostración cuando la solicite la terminal.

```bash
npm install --no-save --no-package-lock playwright
npx playwright install chromium
read -rs -p "Clave de demostración " CLAVE_DEMO
CLINICA_PRUEBA=1 CLAVE_DEMO="$CLAVE_DEMO" PUERTO=3000 node tests/recorrido.cjs
CLINICA_PRUEBA=1 CLAVE_DEMO="$CLAVE_DEMO" PUERTO=3000 node tests/temas.cjs
CLINICA_PRUEBA=1 CLAVE_DEMO="$CLAVE_DEMO" PUERTO=3000 node tests/perfiles.cjs
CLINICA_PRUEBA=1 CLAVE_DEMO="$CLAVE_DEMO" PUERTO=3000 node tests/atencion.cjs
unset CLAVE_DEMO
```

El recorrido cubre controles de formulario, alta de entidad, plan y paciente, reserva, autorización, reprogramación, cancelación, descarga de Excel, acceso por rol, CSRF, solicitudes de copia y ancho móvil. La prueba de temas verifica los filtros, el teclado, los gráficos y la persistencia entre pestañas y sesiones. La de perfiles revisa las rutas visibles y prohibidas de cada rol, formularios y diálogos. Ejecutá la de atención el mismo día que cargaste la demostración. Consume un turno pendiente del ejemplo, carga un tratamiento y una presentación ficticios, registra la llegada, cierra la atención y agrega un anexo. También verifica que otro paciente no vea la atención y que pueda reservar y cancelar su propio turno.

El [registro de pruebas](docs/verificacion.md) detalla los resultados y límites de esta revisión. Las fuentes Manrope y Source Serif 4, Phosphor Icons y Chart.js se sirven localmente con sus licencias en [assets](Vistas/ui/assets).
