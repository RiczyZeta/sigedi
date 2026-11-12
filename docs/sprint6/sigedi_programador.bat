@echo off
REM ==========================================================================
REM  SIGEDI - Tareas programadas del Sprint 6
REM  - Respaldo diario de la base de datos (RNF05): php artisan sigedi:respaldo
REM  - Reintento de avisos de WhatsApp (HU22):      php artisan whatsapp:reintentar
REM
REM  Uso: Programador de tareas de Windows > Crear tarea basica >
REM       Diariamente, repetir cada 1 minuto > Iniciar un programa > este archivo.
REM  (Alternativa durante la practica: dejar abierta una terminal de Laragon con
REM   "php artisan schedule:work")
REM ==========================================================================

set "SIGEDI=C:\laragon\www\sigedi"
set "PHP=php"
for /d %%D in ("C:\laragon\bin\php\php-8.3*") do set "PHP=%%D\php.exe"

cd /d "%SIGEDI%"
"%PHP%" artisan schedule:run >> "%SIGEDI%\storage\logs\programador.log" 2>&1
