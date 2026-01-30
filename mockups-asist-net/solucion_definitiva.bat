@echo off
echo === SOLUCION DEFINITIVA ===
echo.
echo Paso 1: Deteniendo Apache...
net stop wampapache64

echo.
echo Paso 2: Esperando 3 segundos...
timeout /t 3 >nul

echo.
echo Paso 3: Eliminando archivo journal...
del /F "C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db-journal" 2>nul
if %errorlevel%==0 (
    echo OK - Journal eliminado
) else (
    echo No habia journal
)

echo.
echo Paso 4: Iniciando Apache nuevamente...
net start wampapache64

echo.
echo === COMPLETADO ===
echo Ahora puedes abrir el navegador y usar el sistema
pause
