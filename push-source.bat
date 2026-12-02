@echo off
setlocal DisableDelayedExpansion
chcp 65001 >nul
cd /d "%~dp0"
if errorlevel 1 (
  echo Khong the mo thu muc du an.
  exit /b 1
)

git rev-parse --show-toplevel >nul 2>&1
if errorlevel 1 (
  echo Thu muc nay khong phai Git repository.
  exit /b 1
)

for /f "delims=" %%B in ('git branch --show-current') do set "BRANCH=%%B"
if not "%BRANCH%"=="main" (
  echo Lenh nay chi push nhanh main. Nhanh hien tai: %BRANCH%
  exit /b 1
)

git diff --cached --quiet
if errorlevel 1 (
  echo Index da co file stage san. Hay commit hoac bo stage truoc khi chay lai.
  exit /b 1
)

echo Dang kiem tra GitHub...
git fetch origin
if errorlevel 1 (
  echo Fetch that bai. Kiem tra ket noi GitHub roi thu lai.
  exit /b 1
)

git rev-parse --verify origin/main >nul 2>&1
if errorlevel 1 (
  echo Khong tim thay origin/main.
  exit /b 1
)

git merge-base --is-ancestor origin/main HEAD
if errorlevel 1 (
  echo Nhanh local chua co commit moi nhat tren GitHub.
  echo Hay dong bo main voi origin/main truoc khi push.
  exit /b 1
)

echo.
echo Chi stage: push-source.bat, README.md, CHANGELOG.md va theme neve-tinhoc.
echo Database, backups, uploads va cac file khac se khong duoc stage.
git add -- push-source.bat README.md CHANGELOG.md wordpress\wp-content\themes\neve-tinhoc
if errorlevel 1 (
  echo Khong stage duoc cac file source.
  exit /b 1
)

git diff --cached --quiet
if not errorlevel 1 (
  echo Khong co thay doi source nao de commit.
  exit /b 0
)

echo.
echo Cac file se duoc commit:
git diff --cached --name-status
echo.
git diff --cached --stat
echo.

set "COMMIT_MSG="
set /p "COMMIT_MSG=Nhap noi dung commit: "
if not defined COMMIT_MSG (
  echo Noi dung commit khong duoc de trong.
  exit /b 1
)

echo.
set "CONFIRM="
set /p "CONFIRM=Xac nhan commit va push len origin/main? (Y/N): "
if /i not "%CONFIRM%"=="Y" (
  echo Da huy. Cac file van duoc stage; dung git restore --staged de bo stage neu can.
  exit /b 1
)

git commit -m "%COMMIT_MSG%" -m "Co-authored-by: Copilot <223556219+Copilot@users.noreply.github.com>"
if errorlevel 1 (
  echo Commit that bai. Cac file van duoc stage; sua loi roi chay lai.
  exit /b 1
)

git push origin main
if errorlevel 1 (
  echo Push that bai. Commit van con tren local; sua loi roi chay lai lenh nay.
  exit /b 1
)

echo.
echo Trang thai sau khi push:
git status --short --branch
endlocal
