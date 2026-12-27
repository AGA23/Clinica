#!/usr/bin/env bash
# Copia cifrada de base e imágenes. Ejecutar en ventana de mantenimiento.
set -euo pipefail
umask 077
cd "$(dirname "$0")/.."
: "${BACKUP_DIR:?Defina un directorio privado externo al repositorio}"
: "${BACKUP_RECIPIENT:?Defina la clave pública del destinatario age}"
[[ "$BACKUP_DIR" = /* ]] || { echo 'BACKUP_DIR debe ser absoluto' >&2; exit 2; }
command -v age >/dev/null
command -v docker >/dev/null
componer() { docker compose -f docker-compose.yml -f deploy/compose.production.yaml "$@"; }
# No detener la clínica por cuenta propia. El operador debe pausar web y tareas SMTP.
[[ "${MANTENIMIENTO_CONFIRMADO:-}" == 1 ]] || { echo 'Confirmá que web y tareas de correo están detenidas.' >&2; exit 2; }
running=$(componer ps --status running --services)
if grep -Fxq web <<< "$running" || ! grep -Fxq db <<< "$running"; then
    echo 'Se requiere web detenido y db activo.' >&2; exit 2
fi
mkdir -p -m 700 "$BACKUP_DIR"
repo=$(pwd -P)
dest=$(cd "$BACKUP_DIR" && pwd -P)
[[ "$dest" != "$repo" && "$dest" != "$repo/"* ]] || { echo 'Usá almacenamiento fuera del repositorio.' >&2; exit 2; }
[[ "$(stat -c %a "$dest")" == 700 && -O "$dest" ]] || { echo "El directorio debe pertenecer al operador y tener permisos 700." >&2; exit 2; }
tmp=$(mktemp -d "$dest/.clinica.XXXXXXXX")
trap 'rm -rf -- "$tmp"' EXIT
stamp=$(date -u +%Y%m%dT%H%M%SZ)
componer exec -T db sh -ec 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb-dump -uroot --single-transaction --quick --routines --triggers --events --hex-blob --databases bd_clinica' |
    age -r "$BACKUP_RECIPIENT" -o "$tmp/base.sql.age"
componer run --rm -T --no-deps --entrypoint tar web -C /var/www/localhost/htdocs/clinica/Vistas/img -cf - . |
    age -r "$BACKUP_RECIPIENT" -o "$tmp/imagenes.tar.age"
(cd "$tmp" && sha256sum base.sql.age imagenes.tar.age > SHA256SUMS)
[[ ! -e "$dest/clinica-$stamp" ]] || { echo 'Nombre de copia repetido.' >&2; exit 1; }
mv "$tmp" "$dest/clinica-$stamp"
trap - EXIT
echo "Copia cifrada: $dest/clinica-$stamp. Falta verificar restauración y réplica externa."
