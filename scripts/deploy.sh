#!/usr/bin/env bash
set -euo pipefail

# Skrip deploy aman 1 perintah untuk VPS Linux + Docker Compose
# Penggunaan: bash scripts/deploy.sh [branch]
BRANCH="${1:-main}"

echo "=== [1/5] Backup database sebelum update ==="
if docker compose ps --status running db >/dev/null 2>&1; then
    bash scripts/backup-db.sh || echo "Peringatan: backup dilewati (container db belum siap)."
fi

echo "=== [2/5] Tarik pembaruan kode dari branch '${BRANCH}' ==="
git fetch origin "$BRANCH"
git checkout "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "=== [3/5] Build & jalankan ulang container Docker ==="
docker compose build --pull app ws
docker compose up -d --remove-orphans

echo "=== [4/5] Jalankan migrasi & optimasi cache Laravel ==="
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan optimize:clear
docker compose exec -T app php artisan config:cache
docker compose exec -T app php artisan route:cache
docker compose exec -T app php artisan view:cache

echo "=== [5/5] Status layanan aktif ==="
docker compose ps
echo "Deploy SENTRA selesai!"
