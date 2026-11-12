@echo off
REM ============================================================================
REM  SIGEDI - Arranque sin el panel de Laragon (Laragon 8 pide licencia).
REM  Inicia: MySQL 8.4 (Laragon) + servidor PHP de Laravel + Cloudflare Tunnel.
REM  Deja abiertas las ventanas que se crean. Para detener todo: detener_sigedi.bat
REM ============================================================================
cd /d "%~dp0"
title SIGEDI - Arranque

set "PHP=C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
set "MYSQL_DIR=C:\laragon\bin\mysql\mysql-8.4.3-winx64"
set "MYSQL_DATA=C:\laragon\data\mysql-8.4"
set "PUERTO=8000"

if not exist "%PHP%" ( echo [ERROR] No existe %PHP% & pause & exit /b 1 )
if not exist "%MYSQL_DIR%\bin\mysqld.exe" ( echo [ERROR] No existe mysqld.exe en %MYSQL_DIR% & pause & exit /b 1 )

REM ---- 1. MySQL ---------------------------------------------------------------
tasklist /fi "imagename eq mysqld.exe" | find /i "mysqld.exe" >nul
if errorlevel 1 (
  echo [1/3] Iniciando MySQL...
  if exist "%MYSQL_DIR%\my.ini" (
    start "SIGEDI - MySQL (no cerrar)" /min "%MYSQL_DIR%\bin\mysqld.exe" --defaults-file="%MYSQL_DIR%\my.ini" --console
  ) else (
    start "SIGEDI - MySQL (no cerrar)" /min "%MYSQL_DIR%\bin\mysqld.exe" --basedir="%MYSQL_DIR%" --datadir="%MYSQL_DATA%" --port=3306 --console
  )
  timeout /t 6 /nobreak >nul
) else (
  echo [1/3] MySQL ya estaba en ejecucion.
)

REM ---- 2. Laravel (servidor PHP) ----------------------------------------------
echo [2/3] Iniciando SIGEDI en http://127.0.0.1:%PUERTO% ...
"%PHP%" artisan optimize:clear >nul 2>nul
start "SIGEDI - Laravel (no cerrar)" /min "%PHP%" artisan serve --host=127.0.0.1 --port=%PUERTO%
timeout /t 3 /nobreak >nul

REM ---- 3. Tunel HTTPS para el webhook de WhatsApp -----------------------------
set "CF=cloudflared"
where cloudflared >nul 2>nul
if not errorlevel 1 goto :cf_ok
if exist "%ProgramFiles(x86)%\cloudflared\cloudflared.exe" set "CF=%ProgramFiles(x86)%\cloudflared\cloudflared.exe"
if exist "%ProgramFiles%\cloudflared\cloudflared.exe" set "CF=%ProgramFiles%\cloudflared\cloudflared.exe"
if exist "%USERPROFILE%\Downloads\cloudflared.exe" set "CF=%USERPROFILE%\Downloads\cloudflared.exe"
if exist "%USERPROFILE%\Downloads\cloudflared-windows-amd64.exe" set "CF=%USERPROFILE%\Downloads\cloudflared-windows-amd64.exe"
if exist "%~dp0cloudflared.exe" set "CF=%~dp0cloudflared.exe"
:cf_ok
if exist storage\logs\tunel.log del /q storage\logs\tunel.log
echo [3/3] Iniciando tunel (la URL queda en storage\logs\tunel.log)...
start "SIGEDI - Tunel WhatsApp (no cerrar)" "%CF%" tunnel --url http://127.0.0.1:%PUERTO% --logfile storage\logs\tunel.log --loglevel info

echo.
echo Listo. Sistema web local: http://127.0.0.1:%PUERTO%
echo Puedes cerrar ESTA ventana; deja abiertas las de MySQL, Laravel y Tunel.
timeout /t 15
