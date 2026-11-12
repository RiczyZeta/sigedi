@echo off
REM SIGEDI - Sprint 5: publica http://sigedi.test con HTTPS para el webhook de WhatsApp (Cloudflare Tunnel).
REM Deja esta ventana ABIERTA mientras uses el asistente. La URL queda en storage\logs\tunel.log
cd /d "%~dp0"
title SIGEDI - Tunel WhatsApp (no cerrar)
if exist storage\logs\tunel.log del /q storage\logs\tunel.log
where cloudflared >nul 2>nul
if errorlevel 1 (
  echo No se encontro cloudflared. Instalalo con:  winget install --id Cloudflare.cloudflared
  pause
  exit /b 1
)
echo Iniciando tunel... (no cierres esta ventana)
cloudflared tunnel --url http://localhost:80 --http-host-header sigedi.test --logfile storage\logs\tunel.log --loglevel info
pause
