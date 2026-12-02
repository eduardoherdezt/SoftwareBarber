@echo off
REM Charlies Cuts Barber - Startup Helper
REM This script opens all necessary pages for quick setup

echo.
echo ========================================
echo Charlies Cuts Barber - Startup Helper
echo ========================================
echo.

REM Open QUICKSTART guide
echo [1/3] Opening QUICKSTART guide...
start "" https://github.com/charliescutsbarber/quickstart 2>nul || (
    echo Please open QUICKSTART.md in your browser
)

timeout /t 2 /nobreak

REM Open phpMyAdmin
echo [2/3] Opening phpMyAdmin...
start "" http://localhost/phpmyadmin/ 2>nul || (
    echo Please go to: http://localhost/phpmyadmin/
    echo Make sure XAMPP Apache and MySQL are running!
)

timeout /t 2 /nobreak

REM Open Website
echo [3/3] Opening your website...
start "" http://localhost/BarberSoftware/index.html 2>nul || (
    echo Please go to: http://localhost/BarberSoftware/index.html
)

echo.
echo ========================================
echo Startup Guide
echo ========================================
echo.
echo 1. Make sure XAMPP is running:
echo    - Apache should be running (green light)
echo    - MySQL should be running (green light)
echo.
echo 2. Database name: barber_shop
echo.
echo 3. Run setup script at:
echo    http://localhost/BarberSoftware/setup_db.php
echo.
echo 4. Admin login:
echo    Username: admin
echo    Password: admin123
echo.
echo 5. Full guide:
echo    Read QUICKSTART.md or README.md
echo.
echo ========================================
echo All windows should open automatically!
echo ========================================
echo.

pause
