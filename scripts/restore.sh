#!/bin/sh
# Phục hồi database từ một file sao lưu:  sh scripts/restore.sh backups/tinhoc-20261129-0200.sql
# Cảnh báo: dữ liệu hiện tại trong database sẽ bị thay bằng dữ liệu trong file.
set -e
DB_PASS=${DB_PASS:-tinhoc_pass}
if [ -z "$1" ] || [ ! -f "$1" ]; then
  echo "Cách dùng: sh scripts/restore.sh backups/<tên-file>.sql"
  exit 1
fi
docker compose exec -T db mysql -uwpuser -p"$DB_PASS" --default-character-set=utf8mb4 wordpress < "$1"
echo "Đã phục hồi từ $1"
