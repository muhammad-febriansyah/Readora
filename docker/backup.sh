#!/usr/bin/env bash
# Back up the database and the uploaded files (covers, avatars, images, summary audio).
# Run from the project folder on the server, for example nightly from cron:
#   0 2 * * * /var/www/readora/docker/backup.sh >> /var/log/readora-backup.log 2>&1
set -euo pipefail

cd "$(dirname "$0")/.."

BACKUP_DIR="${BACKUP_DIR:-/var/backups/readora}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date +%Y%m%d-%H%M%S)"

umask 077
mkdir -p "$BACKUP_DIR"

# Write to a temporary name first, so a failed run never leaves a backup that looks complete.
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot --single-transaction --quick --routines --no-tablespaces "$MYSQL_DATABASE"' \
    | gzip > "$BACKUP_DIR/db-$STAMP.sql.gz.part"
mv "$BACKUP_DIR/db-$STAMP.sql.gz.part" "$BACKUP_DIR/db-$STAMP.sql.gz"

# storage/app holds every uploaded and generated file; caches and logs are left out.
docker compose exec -T app tar -czf - -C /var/www/html/storage app > "$BACKUP_DIR/storage-$STAMP.tar.gz.part"
mv "$BACKUP_DIR/storage-$STAMP.tar.gz.part" "$BACKUP_DIR/storage-$STAMP.tar.gz"

find "$BACKUP_DIR" -name '*.gz' -mtime +"$KEEP_DAYS" -delete
find "$BACKUP_DIR" -name '*.part' -delete

echo "$(date '+%F %T') backup done: $(du -h "$BACKUP_DIR/db-$STAMP.sql.gz" | cut -f1) database, $(du -h "$BACKUP_DIR/storage-$STAMP.tar.gz" | cut -f1) files"
