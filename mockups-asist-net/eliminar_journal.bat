@echo off
echo === ELIMINANDO ARCHIVO JOURNAL ===
echo.
taskkill /F /IM chrome.exe 2>nul
taskkill /F /IM firefox.exe 2>nul
taskkill /F /IM msedge.exe 2>nul
timeout /t 2 >nul
del /F "C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db-journal" 2>nul
if %errorlevel%==0 (
    echo OK - Archivo journal eliminado
) else (
    echo No se encontro archivo journal o ya fue eliminado
)
echo.
echo Puedes abrir el navegador nuevamente
pause
