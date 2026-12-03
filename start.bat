@echo off
chcp 65001 >nul
cd /d "%~dp0"
set PHP_BIN=C:\xampp\php\php.exe
if not exist "%PHP_BIN%" (
    echo [ҚАТЕ] %PHP_BIN% табылмады! XAMPP орнатылғанын тексеріңіз.
    pause
    exit /b 1
)
echo ==========================================================
echo   ҰстазПортфолио сервері іске қосылуда (порт 8081)...
echo   Ашық сайт: http://localhost:8081/
echo   Тіркелу / Кіру: http://localhost:8081/auth.php
echo ==========================================================
echo.
"%PHP_BIN%" -S 0.0.0.0:8081
pause
