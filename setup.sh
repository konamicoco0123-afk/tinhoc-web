#!/bin/sh
# Dùng trên Linux/Mac. Windows dùng setup.bat.
set -e
mkdir -p wordpress/wp-content/uploads
chmod 777 wordpress/wp-content/uploads      # để PHP-FPM (uid 33) ghi được; chỉ dùng cho máy phát triển
docker compose up -d
docker compose run --rm wpcli
echo "Xong. Mở http://localhost:8080"
