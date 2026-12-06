@echo off
REM Windows Command Prompt: membuat proyek Laravel + memasang backend Klinik Salina.
REM Pemakaian:  setup.bat [nama-folder]    (default: salina-clinic)
setlocal
set "DIR=%~1"
if "%DIR%"=="" set "DIR=salina-clinic"
set "HERE=%~dp0"

if exist "%DIR%" (
  echo Folder "%DIR%" sudah ada. Pilih nama lain.
  exit /b 1
)

call composer create-project laravel/laravel "%DIR%" --prefer-dist --no-interaction || goto :gagal
cd "%DIR%" || goto :gagal

call php artisan install:api --no-interaction || goto :gagal

xcopy "%HERE%app" "app\" /E /I /Y /Q >nul || goto :gagal
xcopy "%HERE%config" "config\" /E /I /Y /Q >nul || goto :gagal
xcopy "%HERE%database" "database\" /E /I /Y /Q >nul || goto :gagal
xcopy "%HERE%routes" "routes\" /E /I /Y /Q >nul || goto :gagal
xcopy "%HERE%tests" "tests\" /E /I /Y /Q >nul || goto :gagal

powershell -NoProfile -Command "$t = Get-Content .env; foreach ($kv in 'APP_TIMEZONE=Asia/Jakarta','APP_LOCALE=id','APP_FAKER_LOCALE=id_ID') { $k = $kv.Split('=')[0]; if ($t -match ('^' + $k + '=')) { $t = $t -replace ('^' + $k + '=.*'), $kv } else { $t += $kv } }; Set-Content .env $t -Encoding ASCII" || goto :gagal

call php artisan migrate:fresh --seed --force || goto :gagal
call php artisan test || goto :gagal

echo.
echo Selesai. Jalankan server:
echo   cd %DIR% ^&^& php artisan serve
echo Akun demo: nadia / password (resepsionis), admin / password (admin).
exit /b 0

:gagal
echo.
echo Gagal pada langkah di atas. Periksa pesan error.
exit /b 1
