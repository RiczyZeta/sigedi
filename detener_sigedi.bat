@echo off
REM SIGEDI - Detiene MySQL, el servidor PHP y el tunel iniciados con iniciar_sigedi.bat
taskkill /fi "windowtitle eq SIGEDI - Laravel*" /t /f >nul 2>nul
taskkill /im cloudflared.exe /f >nul 2>nul
"C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqladmin.exe" -u root shutdown 2>nul || taskkill /im mysqld.exe /f >nul 2>nul
echo SIGEDI detenido.
timeout /t 4
