# Modernización de Clínica

## Estado
Primera fase: bootstrap, sesión, restricciones HTTP, PHP 8.3 y corrección del cron. AdminLTE 2.4.0 sigue activo; la migración a 4.x está pendiente. No se han ejecutado pruebas con la base de datos.

## Arquitectura objetivo
Mantener inicialmente las rutas MVC y endpoints AJAX existentes. Extraer gradualmente configuración, autenticación, autorización, validación, servicios de aplicación y repositorios. Centralizar recursos de frontend con npm y lockfile. Mantener los archivos de pacientes fuera de la raíz pública y servirlos mediante autorización.

## Migración AdminLTE
1. Inventariar referencias a Bootstrap 3, AdminLTE 2, jQuery, DataTables, Select2, FullCalendar, Chart.js y SweetAlert2.
2. Crear layout independiente de AdminLTE 4/Bootstrap 5 con dependencias locales fijadas y migrar login, cabecera y cuatro menús por rol.
3. Migrar vistas por módulo, modales, formularios, eventos y tablas; mantener adaptadores hasta completar pruebas.
4. Retirar Bower y recursos antiguos únicamente cuando no existan referencias ni fallos de regresión.

## Pruebas requeridas
- Login/logout y permisos de Administrador, Doctor, Secretario y Paciente; intentos de acceso cruzado a datos clínicos.
- Crear, cancelar y finalizar turnos; bloqueos, horarios, ausencias y concurrencia.
- Historias clínicas, tratamientos, medicamentos, consultorios y obras sociales.
- PDF, QR, Excel, reportes y recordatorios con SMTP de prueba.
- Verificar denegación HTTP de config.php, .env, diagnósticos y código interno.
- Verificar instalación Composer y sintaxis PHP 8.3, extensiones y Apache rewrite.
- Usar datos sintéticos y copia de seguridad; nunca datos reales en CI.

## Pendientes de seguridad y despliegue
Rotar credenciales de ejemplo si se usaron; reemplazar el usuario root de la aplicación por uno de privilegios mínimos; limitar puertos de MariaDB y phpMyAdmin; revisar autorización por objeto, CSRF, HTML de documentos públicos y archivos adjuntos. Migrar MariaDB 10.4 mediante copia, restauración y validación en versión LTS soportada. No cambiar el volumen existente sin respaldo. La configuración y el esquema SQL no están versionados; preparar ejemplos sin secretos y migraciones reproducibles a partir del esquema autorizado.
