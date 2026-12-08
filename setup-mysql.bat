@echo off
echo ============================================================
echo   TIKETIN - Migrasi Database & Seeder Awal (CI4)
echo ============================================================
cd /d "%~dp0"
echo [1/2] Menjalankan migrasi 15 tabel...
"C:\xampp\php\php.exe" -d extension=intl -d extension=gd -d extension=zip -d extension=sqlite3 spark migrate
if errorlevel 1 (
  echo.
  echo GAGAL migrasi! Pastikan database tiketin_db sudah dibuat di MySQL
  echo dan password pada file .env sudah sesuai dengan MySQL Anda.
  pause
  exit /b 1
)
echo.
echo [2/2] Menjalankan TiketinSeeder...
"C:\xampp\php\php.exe" -d extension=intl -d extension=gd -d extension=zip -d extension=sqlite3 spark db:seed TiketinSeeder
echo.
echo SELESAI! Jalankan run-tiketin.bat lalu buka http://localhost:8080
pause
