@echo off
REM Menjalankan Klinik Salina di komputer Windows (database SQLite lokal, tanpa Railway).
REM Prasyarat: PHP 8.2+ dan Composer sudah terpasang dan ada di PATH.
cd /d "%~dp0"

if not exist .env copy .env.example .env >nul
if not exist database\database.sqlite type nul > database\database.sqlite

if not exist vendor (
  call composer install
  if errorlevel 1 goto gagal
)

findstr /b /c:"APP_KEY=base64" .env >nul
if errorlevel 1 (
  php artisan key:generate --force
)

php artisan migrate --seed --force
php artisan db:seed --class=DemoSeeder --force
if errorlevel 1 goto gagal
php artisan salina:generate-jadwal --hari=14

echo.
echo Buka http://localhost:8000 di browser. Tekan Ctrl+C untuk berhenti.
echo Login resepsionis: nadia / password   (hanya untuk lokal)
php artisan serve
goto selesai

:gagal
echo.
echo Terjadi kesalahan. Baca pesan di atas.
pause
:selesai
