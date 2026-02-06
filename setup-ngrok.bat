@echo off
echo ========================================
echo   NGROK SETUP - SarprasONE
echo ========================================
echo.

REM Check if ngrok folder exists
if not exist "C:\ngrok" (
    echo [1/5] Creating ngrok folder...
    mkdir "C:\ngrok"
    echo Done!
) else (
    echo [1/5] Ngrok folder already exists
)
echo.

REM Download ngrok
echo [2/5] Downloading ngrok...
echo Please wait, this may take a few minutes...
powershell -Command "& {Invoke-WebRequest -Uri 'https://bin.equinox.io/c/bNyj1mQVY4c/ngrok-v3-stable-windows-amd64.zip' -OutFile 'C:\ngrok\ngrok.zip'}"
echo Done!
echo.

REM Extract ngrok
echo [3/5] Extracting ngrok...
powershell -Command "& {Expand-Archive -Path 'C:\ngrok\ngrok.zip' -DestinationPath 'C:\ngrok' -Force}"
echo Done!
echo.

REM Add to PATH (current session)
echo [4/5] Adding ngrok to PATH...
set PATH=%PATH%;C:\ngrok
echo Done!
echo.

REM Test ngrok
echo [5/5] Testing ngrok installation...
C:\ngrok\ngrok.exe version
echo.

echo ========================================
echo   SETUP COMPLETE!
echo ========================================
echo.
echo NEXT STEPS:
echo 1. Sign up at: https://dashboard.ngrok.com/signup
echo 2. Get your auth token from dashboard
echo 3. Run: C:\ngrok\ngrok.exe config add-authtoken YOUR_TOKEN
echo 4. Run: C:\ngrok\ngrok.exe http 80
echo.
echo Press any key to exit...
pause >nul
