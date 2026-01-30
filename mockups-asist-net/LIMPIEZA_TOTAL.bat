@echo off
echo ==========================================
echo    LIMPIEZA TOTAL DE BASE DE DATOS
echo ==========================================
echo.

echo [1/4] Cerrando navegadores...
taskkill /F /IM chrome.exe 2>nul
taskkill /F /IM firefox.exe 2>nul
taskkill /F /IM msedge.exe 2>nul
timeout /t 2 >nul

echo.
echo [2/4] Deteniendo Apache...
net stop wampapache64 2>nul
if %errorlevel%==0 (
    echo     OK - Apache detenido
) else (
    echo     ADVERTENCIA - Apache no estaba corriendo o necesitas permisos de administrador
)

echo.
echo [3/4] Limpiando archivos de bloqueo...
del /F "C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db-journal" 2>nul
del /F "C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db-wal" 2>nul
del /F "C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db-shm" 2>nul
echo     OK - Archivos de bloqueo eliminados

timeout /t 2 >nul

echo.
echo [4/4] Iniciando Apache...
net start wampapache64 2>nul
if %errorlevel%==0 (
    echo     OK - Apache iniciado
) else (
    echo     ADVERTENCIA - Inicia Apache manualmente desde WAMP
)

echo.
echo ==========================================
echo          PROCESO COMPLETADO
echo ==========================================
echo.
echo Ahora puedes:
echo 1. Abrir el navegador
echo 2. Ir a admin-usuarios.html
echo 3. Registrar biometria
echo.
pause
