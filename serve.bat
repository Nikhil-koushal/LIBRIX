@echo off
set PHP_BIN=C:\Users\ASUS\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe
if not exist "%PHP_BIN%" (
    where php >nul 2>nul
    if %errorlevel% equ 0 (
        set PHP_BIN=php
    ) else (
        echo PHP not found. Please verify PHP installation.
        pause
        exit /b 1
    )
)

echo =======================================================
echo  LIBRIX - Smart Library & Learning Platform
echo  Starting PHP Built-in Server on http://localhost:8000
echo =======================================================
cd /d "%~dp0"
"%PHP_BIN%" -S 127.0.0.1:8000 -t "%~dp0"
pause
