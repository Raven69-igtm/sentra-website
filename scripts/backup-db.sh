#!/usr/bin/env bash
set -euo pipefail

# Backup otomatis database MySQL container Docker SENTRA (retensi 14 hari)
BACKUP_DIR="${BACKUP_DIR:-./backup}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"

if [ -f .env ]; then
    set -a
    # shellcheck disable=SC1091
    source .env
    set +a
fi

DB_NAME="${DB_DATABASE:-sentra}"
DB_PASS="${DB_PASSWORD:-root}"
OUT_FILE="${BACKUP_DIR}/sentra_${TIMESTAMP}.sql.gz"

echo "Menjalankan backup database '${DB_NAME}' -> ${OUT_FILE}..."
docker compose exec -T db mysqldump \
    --single-transaction \
    --routines \
    --triggers \
    --set-gtid-purged=OFF \
    --default-character-set=utf8mb4 \
    -uroot "-p${DB_PASS}" \
    "${DB_NAME}" | gzip > "${OUT_FILE}"

# Hapus backup lebih lama dari 14 hari agar disk tetap lega
find "$BACKUP_DIR" -name "sentra_*.sql.gz" -type f -mtime +14 -delete
echo "Backup selesai: ${OUT_FILE}"
