@echo off
rem Sao luu database va thu muc uploads vao backups\ (chay trong thu muc goc du an)
if not exist backups mkdir backups
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd-HHmm"') do set TS=%%i
docker compose exec -T db sh -c "mysqldump -uwpuser -ptinhoc_pass --no-tablespaces --default-character-set=utf8mb4 wordpress > /tmp/backup.sql"
docker compose cp db:/tmp/backup.sql backups\tinhoc-%TS%.sql
echo Da sao luu database: backups\tinhoc-%TS%.sql
if exist wordpress\wp-content\uploads tar -a -cf backups\uploads-%TS%.zip -C wordpress\wp-content uploads
if exist backups\uploads-%TS%.zip echo Da sao luu uploads: backups\uploads-%TS%.zip
