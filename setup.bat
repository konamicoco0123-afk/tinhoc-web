@echo off
if not exist wordpress\wp-content\uploads mkdir wordpress\wp-content\uploads
docker compose up -d
docker compose run --rm wpcli
echo.
echo Xong. Mo trinh duyet: http://localhost:8080
