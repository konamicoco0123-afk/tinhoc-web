@echo off
rem Phuc hoi database: restore.bat backups\ten-file.sql  (du lieu hien tai se bi thay)
if "%~1"=="" goto huongdan
if not exist "%~1" (
  echo Khong thay file: %~1
  goto huongdan
)
docker compose cp "%~1" db:/tmp/restore.sql || goto loi
docker compose exec -T db sh -c "mysql -uwpuser -ptinhoc_pass --default-character-set=utf8mb4 wordpress < /tmp/restore.sql" || goto loi
echo Da phuc hoi tu %~1
exit /b 0

:huongdan
echo Cach dung: restore.bat backups\ten-file.sql
echo Vi du:     restore.bat backups\tinhoc-20261129-1913.sql
exit /b 1

:loi
echo LOI: phuc hoi that bai, xem thong bao o tren.
exit /b 1
