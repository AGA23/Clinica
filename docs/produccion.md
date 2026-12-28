# Preparación de producción (rama definitiva)

**No desplegar con datos reales hasta completar aceptación técnica y clínica.** Con las escrituras detenidas y la restauración del respaldo verificada, aplicar como administrador las migraciones pendientes en orden (002, 004, 005 y [006](../database/006_continuidad.sql)). Seguir las [instrucciones de actualización](../README.md#actualizar-una-instalación-que-ya-tiene-la-migración-002). Confirmar la lectura de los tratamientos históricos y que se exige iniciar sesión de nuevo. Compose las aplica al crear la base. Conservar los volúmenes existentes.

## SMTP
Configurar SMTP_HOST, SMTP_USERNAME, SMTP_PASSWORD, SMTP_FROM_EMAIL, SMTP_PORT (587 por defecto) y SMTP_SECURITY (starttls o smtps). Nunca guardar secretos en Git. Ejecutar desde la raíz:

- `docker compose exec -T web php cron/enviar_recordatorios.php --comprobar-smtp`: conexión TLS y autenticación, sin envío.
- `docker compose exec -T web php cron/enviar_recordatorios.php --prueba correo-de-ensayo@example.com`: enviar únicamente un mensaje sintético al buzón indicado.
- `docker compose exec -T web php cron/enviar_recordatorios.php`: contar avisos.
- `docker compose exec -T web php cron/enviar_recordatorios.php --enviar`: entregar los avisos elegibles. Programar externamente cada cinco minutos, solo después de validar consentimiento, dominio y recepción.

Para mensajes aceptados o de resultado incierto no hay reenvío automático al mismo turno y fecha. Una interrupción deja EnCurso; consultar la bitácora con una cuenta autorizada y reconciliar con el proveedor. No resetear estados sin confirmar que el mensaje no salió. Las respuestas negativas confirmadas se pueden reintentar. Revisar EnCurso/Incierto y rechazos diariamente. SMTP aceptado no equivale a correo recibido. Configurar SPF, DKIM y DMARC; verificar rebotes y buzón de ensayo.

## Despliegue TLS y copias cifradas

Se incluyen `deploy/compose.production.yaml` (APP_HTTPS=1, límites de logs y no-new-privileges) y `deploy/Caddyfile.example` para configurar un proxy Caddy en el host. No se genera un dominio ni se instala un certificado automáticamente en un servidor que no conocemos. Configurar firewall, DNS, permisos, correo y TLS reales. Iniciar con:

```bash
docker compose -f docker-compose.yml -f deploy/compose.production.yaml up -d --build --wait
```

`deploy/backup.sh` usa age para cifrar base e imágenes mediante una clave pública, sin escribir datos en claro en el host. Requiere age, directorio privado (modo 700) fuera del repositorio y una ventana autorizada de mantenimiento: detener web y cualquier tarea de envío, mantener db en ejecución y verificar que no existan otros escritores. No detiene automáticamente servicios. Ejemplo, solo una vez cumplidas esas condiciones:

```bash
MANTENIMIENTO_CONFIRMADO=1 BACKUP_DIR=/ruta/privada BACKUP_RECIPIENT=age1CLAVE_PUBLICA bash deploy/backup.sh
```

Verificar SHA256SUMS, conservar la clave privada fuera del servidor y replicar los archivos cifrados fuera del host. Para probar recuperación, descifrar en un entorno aislado y restaurar ambos archivos en una base y volumen nuevos, no sobre producción; verificar conteos, permisos, fotos/firmas y accesos por rol. No reanudar los recordatorios hasta comprobar estados inciertos. Programar la copia y sus alertas según la ventana de mantenimiento; no se ha probado esta herramienta contra Docker real.

## Criterios de aceptación pendientes
- Proxy inverso TLS, redirección HTTP, APP_HTTPS=1, HSTS y cookies Secure; no publicar MariaDB ni confiar en cabeceras de IP de clientes. Limitar intentos en el proxy, configurar IP real solo desde proxies autorizados.
- Cifrado de disco y respaldos, almacenamiento privado fuera de la raíz web; migrar imágenes con prueba de recuperación y acceso autorizado.
- Programar el backup cifrado de base e imágenes, copia externa con retención y prueba de restauración en otra instancia. Definir RPO/RTO, alertas y responsable.
- MFA para cuentas sensibles, eliminar scripts inline heredados (CSP), cobertura completa de auditoría, registro centralizado sin información clínica, revisión OWASP y pruebas de carga.
- Composer audit --locked, actualización de imágenes y verificación de dependencias JS. Ejecutar tests/verificar.sh en entorno desechable. Validar requisitos institucionales y de protección de datos antes de uso real.

No confundir esta lista con controles ya implantados. La infraestructura concreta, el proveedor SMTP y las credenciales no forman parte de este repositorio.
