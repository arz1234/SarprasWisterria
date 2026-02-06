@echo off
echo ============================================
echo FIX ALL EQUIPMENT UNITS - SarprasONE
echo ============================================
echo.

REM Path ke MySQL di Laragon
set MYSQL_PATH=C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe
set DB_NAME=sarpras_db
set SQL_FILE=FIX_ALL_UNITS.sql

echo Checking MySQL...
if not exist "%MYSQL_PATH%" (
    echo ERROR: MySQL not found at %MYSQL_PATH%
    echo Please update MYSQL_PATH in this script
    pause
    exit /b 1
)

echo.
echo Running SQL fix script...
echo Database: %DB_NAME%
echo SQL File: %SQL_FILE%
echo.

"%MYSQL_PATH%" -u root %DB_NAME% < "%SQL_FILE%"

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ============================================
    echo SUCCESS! All units have been fixed!
    echo ============================================
    echo.
    echo Next steps:
    echo 1. Open browser and go to: http://localhost/SarprasONE/Aplikasi/public/user/browse.php
    echo 2. Hard refresh: Ctrl + F5
    echo 3. Click "Pinjam Langsung" on any equipment
    echo 4. Check Debug Info panel - should show all available units!
    echo.
) else (
    echo.
    echo ============================================
    echo ERROR: Failed to execute SQL script
    echo ============================================
    echo Please run the SQL manually via phpMyAdmin
    echo.
)

pause
