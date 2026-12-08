@echo off
echo ============================================================
echo   TIKETIN - CodeIgniter 4 Development Server
echo   URL: http://localhost:8080
echo ============================================================
cd /d "%~dp0"
"C:\xampp\php\php.exe" -d extension=intl -d extension=gd -d extension=zip -d extension=sqlite3 spark serve --host=127.0.0.1 --port=8080
pause
