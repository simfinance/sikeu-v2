#!/usr/bin/env bash

set -Eeuo pipefail

APP_ROOT="$(cd "$(dirname "\${BASH_SOURCE[0]}")/.." && pwd)"
WEB_USER="\${WEB_USER:-www-data}"
WEB_GROUP="\${WEB_GROUP:-$WEB_USER}"

if [[ "$(id -u)" -ne 0 ]]; then
    echo "Jalankan script ini dengan sudo agar owner dan permission dapat diperbaiki."
    echo "Contoh: sudo WEB_USER=www-data WEB_GROUP=www-data bash scripts/prepare-runtime-directories.sh"
    exit 1
fi

if ! id "$WEB_USER" >/dev/null 2>&1; then
    echo "User web server '$WEB_USER' tidak ditemukan."
    echo "Tentukan user yang benar melalui WEB_USER dan WEB_GROUP."
    exit 1
fi

install -d -o "$WEB_USER" -g "$WEB_GROUP" -m 0775 \
    "$APP_ROOT/bootstrap/cache" \
    "$APP_ROOT/storage/framework/cache" \
    "$APP_ROOT/storage/framework/sessions" \
    "$APP_ROOT/storage/framework/views" \
    "$APP_ROOT/storage/logs"

chown -R "$WEB_USER:$WEB_GROUP" \
    "$APP_ROOT/bootstrap/cache" \
    "$APP_ROOT/storage"

find "$APP_ROOT/bootstrap/cache" "$APP_ROOT/storage" -type d -exec chmod 0775 {} \;
find "$APP_ROOT/bootstrap/cache" "$APP_ROOT/storage" -type f -exec chmod 0664 {} \;

echo "Direktori runtime Laravel sudah disiapkan untuk $WEB_USER:$WEB_GROUP."
