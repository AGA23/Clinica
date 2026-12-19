#!/usr/bin/env bash
# Crea su propia demostración. No recibe una base ni credenciales existentes.
set -euo pipefail
cd "$(dirname "$0")/../.."
umask 077
export PUERTO=0 CLINICA_PRUEBA=1 APP_HTTPS=0 SMTP_HOST='' SMTP_USERNAME='' SMTP_PASSWORD='' SMTP_FROM_EMAIL=''
DB_PASS=$(openssl rand -hex 24)
DB_ROOT_PASS=$(openssl rand -hex 24)
export DB_PASS DB_ROOT_PASS
proyecto="analitica-test-$(openssl rand -hex 8)"
componer(){
    docker compose --env-file /dev/null --project-name "$proyecto" -f docker-compose.yml -f tests/compose.yaml "$@"
}
cerrarEnsayo(){
    componer down --volumes --rmi local -t 4
}
trap cerrarEnsayo EXIT
opts=()
if [[ -n "${CLINICA_CA:-}" ]];then opts+=(--secret "id=ca,src=$CLINICA_CA");fi
docker build "${opts[@]}" -t "$proyecto-web" .
componer up --no-build -d --wait --wait-timeout 155
PUERTO=$(componer port web 80|awk -F: '{print $NF}')
[[ "$PUERTO" =~ ^[1-9][0-9]*$ ]]
export QA
QA=$(mktemp -d "${TMPDIR:-/tmp}/analitica.XXXXXXXX")
echo "Carpeta $QA"
web(){
    componer exec -T -e CLINICA_PRUEBA=1 web php
}
base(){
    componer exec -T db sh -ec 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb --default-character-set=utf8mb4 -uroot -BN bd_clinica'
}
componer exec -T db sh -ec 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb-dump --no-data --skip-triggers --skip-comments --skip-add-drop-table --skip-lock-tables -uroot bd_clinica' > "$QA/estructura.sql"
CLAVE_DEMO=$(web < tests/demo.php | awk '/temporal de prueba/{print $NF}')
[[ -n "$CLAVE_DEMO" ]]
export CLAVE_DEMO
base <<'SQL'
UPDATE citas SET estado='Cancelada', motivo_cancelacion='Cambio de fecha de ensayo'
WHERE id=(SELECT id FROM (SELECT id FROM citas WHERE estado='Pendiente' ORDER BY inicio DESC LIMIT 1) AS ultima);
SQL
base > "$QA/control.tsv" <<'SQL'
SELECT estado,COUNT(*) FROM citas GROUP BY estado ORDER BY estado;
SELECT COALESCE(obra_social_snapshot, 'Particular'),COUNT(*) FROM citas GROUP BY obra_social_snapshot;
SELECT COUNT(DISTINCT id_paciente) FROM citas WHERE estado='Completada';
SELECT COUNT(*) FROM reportes_mensuales;
SQL
web > "$QA/metricas.json" <<'PHP'
<?php
require getcwd().'/loader.php';
$_SESSION = ['rol'=>'Administrador'];
$datos=(new ReportesC())->obtenerDatosCompletosReporte(date('Y-m-d'),date('Y-m-d'));
echo json_encode($datos,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
PHP
node tests/qa/analitica.cjs | tee "$QA/navegador.txt"
echo "SELECT COUNT(*) FROM reportes_mensuales;" | base > "$QA/mensuales-final.tsv"
web < tests/qa/indicadores.php > "$QA/indicadores.csv"
wc -l "$QA/indicadores.csv"
