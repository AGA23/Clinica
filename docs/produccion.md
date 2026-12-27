# Preparación de producción (rama hardening/produccion)

**No desplegar con datos reales hasta completar aceptación técnica y clínica.** Aplicar 005_recordatorios.sql como administrador de la base después de 002 y 004, solo tras respaldo y restauración verificada. En Compose nuevo se aplica automáticamente; no reinicializar volúmenes existentes.

## SMTP
Configurar SMTP_HOST, SMTP_USERNAME, SMTP_PASSWORD, SMTP_FROM_EMAIL, SMTP_PORT (587 por defecto) y SMTP_SECURITY (starttls o smtps). Nunca guardar secretos en Git. Ejecutar desde la raíz:

- `docker compose exec -T web php cron/enviar_recordatorios.php --comprobar-smtp`: conexión TLS y autenticación, sin envío.
- `docker compose exec -T web php cron/enviar_recordatorios.php --prueba correo-de-ensayo@example.com`: enviar únicamente un mensaje sintético al buzón indicado.
- `docker compose exec -T web php cron/enviar_recordatorios.php`: contar avisos.
- `docker compose exec -T web php cron/enviar_recordatorios.php --enviar`: entregar los avisos elegibles. Programar externamente cada cinco minutos, solo después de validar consentimiento, dominio y recepción.

Para mensajes aceptados o de resultado incierto no hay reenvío automático al mismo turno y fecha. Una interrupción deja EnCurso; consultar la bitácora con una cuenta autorizada y reconciliar con el proveedor. No resetear estados sin confirmar que el mensaje no salió. Las respuestas negativas confirmadas se pueden reintentar. Revisar EnCurso/Incierto y rechazos diariamente. SMTP aceptado no equivale a correo recibido. Configurar SPF, DKIM y DMARC; verificar rebotes y buzón de ensayo.

## Criterios de aceptación pendientes
- Proxy inverso TLS, redirección HTTP, APP_HTTPS=1, HSTS y cookies Secure; no publicar MariaDB ni confiar en cabeceras de IP de clientes. Limitar intentos en el proxy, configurar IP real solo desde proxies autorizados.
- Cifrado de disco y respaldos, almacenamiento privado fuera de la raíz web; migrar imágenes con prueba de recuperación y acceso autorizado.
- Backup cifrado diario de base e imágenes, copia externa con retención y prueba de restauración en otra instancia. Definir RPO/RTO, alertas y responsable.
- MFA para cuentas sensibles, eliminar scripts inline heredados (CSP), cobertura completa de auditoría, registro centralizado sin información clínica, revisión OWASP y pruebas de carga.
- Composer audit --locked, actualización de imágenes y verificación de dependencias JS. Ejecutar tests/verificar.sh en entorno desechable. Validar requisitos institucionales y de protección de datos antes de uso real.

No confundir esta lista con controles ya implantados. La infraestructura concreta, el proveedor SMTP y las credenciales no forman parte de este repositorio.
