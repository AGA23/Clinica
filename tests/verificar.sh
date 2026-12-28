#!/usr/bin/env bash
# Ejecución independiente de la instalación local, incluso si hay un .env.
set -euo pipefail
cd "$(dirname "$0")/.."

for herramienta in node docker openssl curl cmp; do
    command -v "$herramienta" >/dev/null || { echo "Falta $herramienta" >&2; exit 1; }
done
docker compose version
node -e "require('playwright')"
for archivo in tests/*.cjs tests/qa/*.cjs Vistas/ui/*.js Vistas/js/doctores.js; do node --check "$archivo"; done
node tests/arquitectura.cjs

proyecto="clinica-test-$(openssl rand -hex 8)"
export PUERTO=0 APP_HTTPS=0 CLINICA_PRUEBA=1
export SMTP_HOST='' SMTP_USERNAME='' SMTP_PASSWORD='' SMTP_FROM_EMAIL=''
DB_PASS=$(openssl rand -hex 24)
DB_ROOT_PASS=$(openssl rand -hex 24)
export DB_PASS DB_ROOT_PASS
componer() {
    docker compose --env-file /dev/null --project-name "$proyecto" -f docker-compose.yml -f tests/compose.yaml "$@"
}
retirar() {
    componer down -t 5 --volumes --rmi local
}
trap retirar EXIT

compilacion=()
if [[ -n "${CLINICA_CA:-}" ]]; then
    compilacion+=(--secret "id=ca,src=$CLINICA_CA")
fi
docker build "${compilacion[@]}" -t "$proyecto-web" .
componer up --no-build -d --wait --wait-timeout 155
PUERTO=$(componer port web 80 | awk -F: '{print $NF}')
[[ "$PUERTO" =~ ^[1-9][0-9]*$ ]]
curl --retry 8 --retry-connrefused --retry-delay 1 -fsS "http://127.0.0.1:$PUERTO/clinica/" >/dev/null

# La instalación web ya está inicializada. Una segunda base desechable verifica datos preexistentes.
sqlEnsayo() {
    componer exec -T db sh -ec 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb --binary-mode --default-character-set=utf8mb4 -uroot "$@"' sh "$@"
}
sqlEnsayo -e 'CREATE DATABASE fase1_ensayo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
sqlEnsayo fase1_ensayo < "${CLINICA_FASE1:-bd_clinica_fase1.sql}"
sqlEnsayo fase1_ensayo < tests/migracion.sql
sqlEnsayo fase1_ensayo < database/002_gestion.sql
sqlEnsayo fase1_ensayo < database/004_medicamentos.sql
sqlEnsayo fase1_ensayo < database/005_recordatorios.sql
sqlEnsayo fase1_ensayo < database/006_continuidad.sql
sqlEnsayo fase1_ensayo <<'SQL'
DELIMITER $$
BEGIN NOT ATOMIC
    UPDATE tratamientos SET nombre='Nuevo nombre' WHERE nombre='Práctica previa';
    IF (SELECT COUNT(*) FROM cita_tratamiento WHERE id_cita=3 AND nombre='Práctica previa')<>1
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Se perdió el nombre histórico de la práctica.'; END IF;
    IF (SELECT COUNT(*) FROM medicamento_presentaciones mp JOIN farmacos f ON f.id=mp.id_farmaco
        WHERE mp.activo=1 AND f.activo=1 AND f.estado='aprobado' AND mp.estado='aprobado')<>1
       OR (SELECT COUNT(*) FROM catalogo_propuestas)<>0
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cambio inesperado en el catálogo previo.'; END IF;
    IF (SELECT COUNT(*) FROM usuarios)<>2 OR (SELECT COUNT(*) FROM citas)<>3
       OR (SELECT COUNT(*) FROM pacientes WHERE numero_documento='FICTICIO-1' AND recordatorios=0)<>1
       OR (SELECT COUNT(*) FROM atenciones_medicas WHERE id_cita=3 AND observaciones='Evolución de ensayo')<>1
       OR (SELECT COUNT(*) FROM paciente_cobertura WHERE numero_afiliado='00001/02' AND activa=1)<>1
       OR (SELECT COUNT(*) FROM obras_sociales WHERE cuit_normalizado='30500010912')<>1
       OR (SELECT COUNT(*) FROM citas WHERE plan_snapshot='Plan de ensayo' AND numero_afiliado_snapshot='00001/02')<>3
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Datos alterados durante la migración.'; END IF;
    IF (SELECT COUNT(*) FROM cita_ocupacion_minuto WHERE id_cita=1)<>90
       OR (SELECT COUNT(*) FROM cita_ocupacion_minuto WHERE id_cita=3)<>90
       OR EXISTS(SELECT 1 FROM cita_ocupacion_minuto WHERE id_cita=2)
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ocupación histórica incorrecta.'; END IF;
END$$
DELIMITER ;
SQL
if salida=$(sqlEnsayo fase1_ensayo < database/002_gestion.sql 2>&1); then
    echo 'La migración se ejecutó dos veces.' >&2
    exit 1
fi
[[ "$salida" == *"Migración ya iniciada"* ]] || { echo 'Fallo inesperado al repetir la migración.' >&2; exit 1; }
if salida=$(sqlEnsayo fase1_ensayo < database/004_medicamentos.sql 2>&1); then
    echo 'La migración de medicamentos se ejecutó dos veces.' >&2
    exit 1
fi
[[ "$salida" == *"Revisar la versión del esquema"* ]] || { echo 'Error inesperado al repetir 004.' >&2; exit 1; }
echo 'Migración, preservación de datos previos, ocupación y rechazo de una segunda aplicación verificados.'

web() {
    componer exec -T -e CLINICA_PRUEBA=1 web "$@"
}
web httpd -t
web composer check-platform-reqs --no-dev
web sh -ec 'find . -path ./vendor -prune -o -type f -name "*.php" -print0 | xargs -0 -n 1 php -l >/dev/null'
for archivo in tests/*.php; do web php -l < "$archivo"; done
CLAVE_DEMO=$(web php < tests/demo.php | awk '/temporal de prueba/{print $NF}')
[[ -n "$CLAVE_DEMO" ]]
export CLAVE_DEMO
web php < tests/integracion.php
web php < tests/caminos.php
web php cron/enviar_recordatorios.php
for extension in css js; do
    recurso="Vistas/ui/assets/panel/adminlte.min.$extension"
    curl -fsS "http://127.0.0.1:$PUERTO/clinica/$recurso" | cmp - "$recurso"
done
for recorrido in temas perfiles continuidad atencion recorrido operacion equipo documentos medicacion; do
    echo "Probando $recorrido"
    node "tests/$recorrido.cjs"
done
# Informe opcional. El directorio se crea fuera del sitio y no guarda el volcado SQL.
if [[ ${CLINICA_EVIDENCIA:-0} == 1 ]]; then
    export QA
    QA=$(mktemp -d "${TMPDIR:-/tmp}/clinica-qa.XXXXXXXX")
    echo "Evidencia de ensayo en $QA"
    mkdir "$QA/data" "$QA/img"
    source tests/qa/datos.sh
    node tests/qa/pantallas.cjs
fi
if componer logs --no-color web | grep -Ei 'PHP (Fatal error|Warning|Parse error|Notice|Deprecated)|Uncaught (Error|Exception)| (GET|POST) 5[0-9]{2}$'; then
    echo 'Se detectaron errores en el registro del servidor.' >&2
    exit 1
fi
echo 'Verificación completa.'
