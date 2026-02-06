@echo off
echo ========================================
echo   STARTING NGROK TUNNEL
echo   SarprasONE - XAMPP Port 80
echo ========================================
echo.

REM Check if ngrok exists
if not exist "C:\ngrok\ngrok.exe" (
    echo ERROR: ngrok not found!
    echo Please run setup-ngrok.bat first
    echo.
    pause
    exit /b 1
)

REM Check if XAMPP Apache is running
echo Checking XAMPP Apache status...
netstat -ano | findstr :80 >nul
if %errorlevel% neq 0 (
    echo.
    echo WARNING: Port 80 is not in use!
    echo Please make sure XAMPP Apache is running.
    echo.
    echo Press any key to continue anyway, or Ctrl+C to cancel...
    pause >nul
)

echo.
echo Starting ngrok tunnel on port 80...
echo.
echo ========================================
echo   COPY THE HTTPS URL THAT APPEARS BELOW
echo ========================================
echo.
echo Example: https://xxxx-xxxx.ngrok-free.app
echo.
echo Then open that URL on your mobile:
echo https://xxxx-xxxx.ngrok-free.app/SarprasONE/Aplikasi/public/admin/returns.php
echo.
echo Press Ctrl+C to stop ngrok
echo.

C:\ngrok\ngrok.exe http 80
