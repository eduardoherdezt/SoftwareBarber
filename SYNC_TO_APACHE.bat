@echo off
REM Script para sincronizar archivos de BarberSoftware a Apache htdocs
REM Usa robocopy para copiar los archivos de forma eficiente

echo.
echo ========================================
echo Sincronizando BarberSoftware a Apache...
echo ========================================
echo.

set SOURCE=C:\Software\BarberSoftware
set DEST=C:\xampp\htdocs\BarberSoftware

REM Usar robocopy para sincronizar recursivamente
robocopy "%SOURCE%" "%DEST%" /E /Y /XF "*.bat" "*.log" ".git*"

echo.
echo ========================================
echo Sincronizacion completada!
echo.
echo Puedes acceder al sitio en:
echo http://localhost/BarberSoftware/
echo.
pause
