@echo off
REM ================================================
REM AUTO SETUP DATABASE VIA LARAGON
REM SarprasONE Database Import Script
REM ================================================

echo.
echo ================================================
echo  SARPRASONE - AUTO DATABASE SETUP
echo  Setup database otomatis via Laragon MySQL
echo ================================================
echo.

REM Detect Laragon MySQL path
set LARAGON_MYSQL="C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe"
set LARAGON_MYSQL2="C:\laragon\bin\mysql\mysql-5.7.33-winx64\bin\mysql.exe"
set SQL_FILE="%~dp0FULL_SETUP_LARAGON.sql"

echo [1/4] Checking Laragon MySQL...

if exist %LARAGON_MYSQL% (
    set MYSQL_EXE=%LARAGON_MYSQL%
    echo  MySQL found: %LARAGON_MYSQL%
) else if exist %LARAGON_MYSQL2% (
    set MYSQL_EXE=%LARAGON_MYSQL2%
    echo  MySQL found: %LARAGON_MYSQL2%
) else (
    echo.
    echo [ERROR] MySQL tidak ditemukan di Laragon!
    echo.
    echo Silakan:
    echo 1. Pastikan Laragon sudah terinstall
    echo 2. Atau lakukan setup manual via phpMyAdmin
    echo.
    pause
    exit /b 1
)

echo.
echo [2/4] Checking SQL file...

if not exist %SQL_FILE% (
    echo [ERROR] File FULL_SETUP_LARAGON.sql tidak ditemukan!
    echo Path: %SQL_FILE%
    pause
    exit /b 1
)

echo  SQL file found!

echo.
echo [3/4] Importing database...
echo  This may take a few seconds...
echo.

REM Import the SQL file
%MYSQL_EXE% -u root -p < %SQL_FILE%

if %ERRORLEVEL% EQU 0 (
    echo.
    echo [4/4] Verification...
    echo.
    
    REM Verify database creation
    %MYSQL_EXE% -u root -p -e "USE sarpras_db; SELECT COUNT(*) as Users FROM users; SELECT COUNT(*) as Equipment FROM equipment;"
    
    echo.
    echo ================================================
    echo  DATABASE SETUP BERHASIL!
    echo ================================================
    echo.
    echo Default Login Credentials:
    echo  Username: admin
    echo  Password: admin123
    echo.
    echo Silakan buka:
    echo  http://localhost/SarprasONE/Aplikasi/public/login.php
    echo.
    echo ================================================
    echo.
) else (
    echo.
    echo [ERROR] Import gagal!
    echo Silakan cek error message di atas
    echo atau lakukan import manual via phpMyAdmin
    echo.
)

pause
