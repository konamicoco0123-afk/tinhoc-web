#!/bin/sh
# Cài theme Neve và các plugin trong plugins.txt, rồi bật theme con của nhóm.
# Chạy lại nhiều lần được (cái nào có rồi thì bỏ qua).
set -e
cd /var/www/html
WP="wp --allow-root"
NEVE_VERSION=4.2.16

echo "== Đợi WordPress và database sẵn sàng (lần đầu mất 1-2 phút) =="
i=0
until [ -f wp-config.php ] && $WP core is-installed --skip-plugins --skip-themes >/dev/null 2>/tmp/wp-err; do
  i=$((i+1))
  if [ $((i % 5)) -eq 0 ]; then echo "   ...vẫn đợi ($i). Thông báo gần nhất: $(tail -n 1 /tmp/wp-err)"; fi
  if [ "$i" -gt 40 ]; then echo "Quá thời gian chờ. Xem log: docker compose logs db php"; exit 1; fi
  sleep 3
done

echo "== Theme Neve =="
$WP theme is-installed neve || $WP theme install neve --version="$NEVE_VERSION"
chown -R 33:33 wp-content/themes/neve

echo "== Plugin trong plugins.txt =="
grep -v '^[[:space:]]*#' /plugins.txt | grep -v '^[[:space:]]*$' > /tmp/plugins.list || true
while read -r slug ver; do
  [ -z "$slug" ] && continue
  if ! $WP plugin is-installed "$slug"; then
    if [ -n "$ver" ]; then $WP plugin install "$slug" --version="$ver"; else $WP plugin install "$slug"; fi || {
      echo "CẢNH BÁO: không tải được plugin '$slug' từ wordpress.org. Bỏ qua, xem README (mục plugin không có trên wordpress.org)."
      continue
    }
  fi
  $WP plugin activate "$slug" || true
  [ -d "wp-content/plugins/$slug" ] && chown -R 33:33 "wp-content/plugins/$slug"
done < /tmp/plugins.list

echo "== Plugin riêng trong private-plugins/ (không có trên wordpress.org) =="
for d in /private-plugins/*/; do
  [ -d "$d" ] || continue
  name=$(basename "$d")
  echo "   $name"
  rm -rf "wp-content/plugins/$name"
  cp -r "$d" "wp-content/plugins/$name"
  chown -R 33:33 "wp-content/plugins/$name"
  $WP plugin activate "$name" || true
done

echo "== Plugin của nhóm: tai-lieu-bai-hoc =="
if [ -d wp-content/plugins/tai-lieu-bai-hoc ]; then $WP plugin activate tai-lieu-bai-hoc || true; fi

echo "== Plugin của nhóm: thong-ke-truy-cap =="
if [ -d wp-content/plugins/thong-ke-truy-cap ]; then $WP plugin activate thong-ke-truy-cap || true; fi

echo "== Plugin của nhóm: tro-ly-hoc-tap =="
if [ -d wp-content/plugins/tro-ly-hoc-tap ]; then $WP plugin activate tro-ly-hoc-tap || true; fi

echo "== Bật theme con neve-tinhoc =="
$WP theme activate neve-tinhoc
$WP rewrite flush >/dev/null 2>&1 || true
$WP cache flush >/dev/null 2>&1 || true

echo "== Tránh slug courses trùng trang danh sách LearnPress =="
COURSES_PAGE_ID=$($WP post list --post_type=page --name=courses --field=ID --format=ids 2>/dev/null | head -n 1)
if [ -n "$COURSES_PAGE_ID" ]; then
  $WP post update "$COURSES_PAGE_ID" --post_name=khoa-hoc >/dev/null
  echo "   Đã đổi trang thường /courses/ sang /khoa-hoc/"
fi
$WP rewrite flush >/dev/null 2>&1 || true
echo "XONG. Mở http://localhost:8080"
