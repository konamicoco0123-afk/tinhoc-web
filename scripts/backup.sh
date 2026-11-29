#!/bin/sh
# Sao lưu database (và thư mục uploads) vào backups/. Chạy trong thư mục gốc của dự án.
# Dùng với cron trên Ubuntu, ví dụ sao lưu lúc 2 giờ sáng mỗi ngày:
#   0 2 * * * cd /duong/dan/tinhoc-web && sh scripts/backup.sh >> backups/backup.log 2>&1
set -e
GIU_LAI=${GIU_LAI:-7}                 # số bản sao lưu giữ lại
DB_PASS=${DB_PASS:-tinhoc_pass}
TS=$(date +%Y%m%d-%H%M)
mkdir -p backups

docker compose exec -T db mysqldump -uwpuser -p"$DB_PASS" --no-tablespaces --default-character-set=utf8mb4 wordpress > "backups/tinhoc-$TS.sql"
echo "$(date '+%F %T') Đã sao lưu database: backups/tinhoc-$TS.sql"

if [ -d wordpress/wp-content/uploads ]; then
  tar -czf "backups/uploads-$TS.tar.gz" -C wordpress/wp-content uploads
  echo "$(date '+%F %T') Đã sao lưu uploads: backups/uploads-$TS.tar.gz"
fi

# xóa bản cũ, chỉ giữ GIU_LAI bản mới nhất mỗi loại
for mau in 'tinhoc-*.sql' 'uploads-*.tar.gz'; do
  ls -1t backups/$mau 2>/dev/null | tail -n +$((GIU_LAI + 1)) | while read -r f; do rm -f -- "$f"; done
done
