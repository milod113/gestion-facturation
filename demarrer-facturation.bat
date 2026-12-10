@echo off
REM Demarre G-Facturation sur le port 8001 (l'inventaire utilise le port 8000).
REM MySQL de XAMPP doit etre demarre. Le serveur redemarre tout seul s'il s'arrete.

cd /d "%~dp0"

:START
echo ========================================
echo    G-Facturation : http://127.0.0.1:8001
echo ========================================

"C:\xampp\php\php.exe" artisan serve --host=0.0.0.0 --port=8001

echo.
echo Le serveur s'est arrete. Redemarrage dans 5 secondes...
timeout /t 5 /nobreak >nul
goto START
