#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Bootstrap 1-Perintah VPS Ubuntu 22.04 / 24.04 untuk SENTRA (Docker + Caddy)
# Cocok untuk DigitalOcean Droplet (GitHub Student Pack), Azure, Oracle, VPS Lokal
# Jalankan sebagai root: sudo bash scripts/setup-vps.sh
# ==============================================================================

if [ "$(id -u)" -ne 0 ]; then
    echo "Harap jalankan sebagai root (contoh: sudo bash scripts/setup-vps.sh)"
    exit 1
fi

echo "=== [1/5] Update paket & pasang dependensi dasar ==="
apt-get update -y
apt-get install -y ca-certificates curl gnupg ufw git

echo "=== [2/5] Pasang Docker Engine & Docker Compose Plugin ==="
if ! command -v docker >/dev/null 2>&1; then
    install -m 0755 -d /etc/apt/keyrings
    curl -fsSL https://download.docker.com/linux/ubuntu/gpg | gpg --dearmor -o /etc/apt/keyrings/docker.gpg
    chmod a+r /etc/apt/keyrings/docker.gpg
    # shellcheck disable=SC1091
    source /etc/os-release
    echo \
      "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/ubuntu \
      ${VERSION_CODENAME} stable" > /etc/apt/sources.list.d/docker.list
    apt-get update -y
    apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
    systemctl enable --now docker
else
    echo "Docker sudah terpasang: $(docker --version)"
fi

echo "=== [3/5] Tambah Swap 2 GB (mencegah OOM saat build Vite/Composer) ==="
if [ ! -f /swapfile ]; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
    echo "Swap 2 GB aktif."
else
    echo "Swapfile sudah ada, dilewati."
fi

echo "=== [4/5] Konfigurasi Firewall UFW (hanya buka SSH 22, HTTP 80, HTTPS 443) ==="
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw allow 443/udp
ufw --force enable
ufw status

echo "=== [5/5] Pasang Cron Backup Database Harian (02:00 WIB / 19:00 UTC) ==="
APP_DIR="${APP_DIR:-$(pwd)}"
CRON_LINE="0 19 * * * cd ${APP_DIR} && bash scripts/backup-db.sh >> /var/log/sentra-backup.log 2>&1"
(crontab -l 2>/dev/null | grep -v "scripts/backup-db.sh"; echo "$CRON_LINE") | crontab -

echo ""
echo "Setup VPS Ubuntu untuk SENTRA selesai!"
echo "Langkah berikutnya:"
echo "  1. Pastikan .env di ${APP_DIR} sudah diisi (APP_DOMAIN, HTTP_PORT=80, HTTPS_PORT=443, DB_PASSWORD, MAIL_*, GOOGLE_*)."
echo "  2. Jalankan: docker compose up -d --build"
echo "  3. Import data / migrasi: docker compose exec app php artisan migrate --force"
