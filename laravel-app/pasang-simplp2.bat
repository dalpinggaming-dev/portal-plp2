@echo off
setlocal EnableExtensions
title Pemasang Sistem PLP-II (Laravel) - UPT PPL FKIP Unkhair
echo ============================================================
echo   PEMASANG SISTEM PLP-II  -  Akun Admin dan Peserta
echo ============================================================
echo.
echo  Syarat sebelum lanjut:
echo   1. Laragon sudah terbuka dan tombol "Start All" sudah diklik
echo      (Apache/Nginx dan MySQL berjalan).
echo   2. Skrip ini dijalankan dari Terminal Laragon
echo      (klik tombol "Terminal" di Laragon, lalu ketik nama file ini).
echo   3. Komputer terhubung ke internet.
echo.
pause

set "WWW=C:\laragon\www"
set "APP=simplp2"
set "DB=simplp2"
set "REPO=https://github.com/dalpinggaming-dev/portal-plp2.git"
set "TMPREPO=%TEMP%\portal-plp2-src"

rem ---- Cek alat yang dibutuhkan ----
for %%T in (php composer git mysql) do (
  where %%T >nul 2>nul || (
    echo [GAGAL] Perintah "%%T" tidak ditemukan. Jalankan skrip ini dari Terminal Laragon.
    pause & exit /b 1
  )
)

if exist "%WWW%\%APP%" (
  echo [GAGAL] Folder %WWW%\%APP% sudah ada. Hapus/ganti nama folder itu dulu, lalu jalankan lagi.
  pause & exit /b 1
)

set /p ADMIN_EMAIL=Masukkan EMAIL untuk akun admin:
if "%ADMIN_EMAIL%"=="" (echo [GAGAL] Email admin wajib diisi. & pause & exit /b 1)

echo.
echo [1/6] Membuat proyek Laravel (beberapa menit)...
cd /d "%WWW%" || (echo [GAGAL] Folder %WWW% tidak ada. & pause & exit /b 1)
call composer create-project laravel/laravel %APP% --no-interaction || (echo [GAGAL] composer create-project. & pause & exit /b 1)

echo.
echo [2/6] Mengunduh kode Sistem PLP-II dari GitHub...
if exist "%TMPREPO%" rmdir /s /q "%TMPREPO%"
git clone --depth 1 %REPO% "%TMPREPO%" || (echo [GAGAL] git clone. & pause & exit /b 1)

echo.
echo [3/6] Menyalin kode ke proyek...
set "SRC=%TMPREPO%\laravel-app"
for %%D in (app bootstrap config database resources routes) do (
  xcopy "%SRC%\%%D" "%WWW%\%APP%\%%D\" /E /I /Y /Q >nul || (echo [GAGAL] menyalin %%D & pause & exit /b 1)
)
copy /Y "%SRC%\.env.contoh" "%WWW%\%APP%\.env.contoh" >nul

echo.
echo [4/6] Membuat database "%DB%" di MySQL...
mysql -u root -e "CREATE DATABASE IF NOT EXISTS %DB% CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || (
  echo [GAGAL] Tidak bisa membuat database. Pastikan MySQL berjalan ^(Laragon: Start All^).
  pause & exit /b 1
)

echo.
echo [5/6] Mengatur file .env...
cd /d "%WWW%\%APP%"
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$f='.env'; $t=Get-Content $f -Raw;" ^
  "$t=$t -replace '(?m)^DB_CONNECTION=.*','DB_CONNECTION=mysql';" ^
  "$t=$t -replace '(?m)^#?\s*DB_HOST=.*','DB_HOST=127.0.0.1';" ^
  "$t=$t -replace '(?m)^#?\s*DB_PORT=.*','DB_PORT=3306';" ^
  "$t=$t -replace '(?m)^#?\s*DB_DATABASE=.*','DB_DATABASE=%DB%';" ^
  "$t=$t -replace '(?m)^#?\s*DB_USERNAME=.*','DB_USERNAME=root';" ^
  "$t=$t -replace '(?m)^#?\s*DB_PASSWORD=.*','DB_PASSWORD=';" ^
  "$t=$t -replace '(?m)^APP_NAME=.*','APP_NAME=\"Sistem PLP-II\"';" ^
  "$t=$t -replace '(?m)^APP_URL=.*','APP_URL=http://%APP%.test';" ^
  "$t=$t -replace '(?m)^APP_LOCALE=.*','APP_LOCALE=id';" ^
  "Set-Content $f $t -NoNewline" || (echo [GAGAL] mengatur .env & pause & exit /b 1)
for /f %%K in ('php -r "echo bin2hex(random_bytes(20));"') do set "TOKEN=%%K"
(
  echo.
  echo # --- Sistem PLP-II ---
  echo APP_TIMEZONE=Asia/Jayapura
  echo ADMIN_NAME="Admin UPT PPL FKIP"
  echo ADMIN_EMAIL=%ADMIN_EMAIL%
  echo ADMIN_PASSWORD=
  echo PLP_FORM_TOKEN=%TOKEN%
  echo PLP_PORTAL_URL=https://dalpinggaming-dev.github.io/portal-plp2/
  echo PLP_MAX_UPLOAD_KB=5120
  echo PLP_KIRIM_EMAIL_AKUN=false
) >> .env
php artisan config:clear >nul

echo.
echo [6/6] Membuat tabel dan akun admin...
php artisan migrate --force || (echo [GAGAL] migrasi database. & pause & exit /b 1)
echo.
echo ------------------------------------------------------------
echo  CATAT KATA SANDI ADMIN DI BAWAH INI (hanya tampil sekali):
echo ------------------------------------------------------------
php artisan db:seed --force
echo ------------------------------------------------------------

rmdir /s /q "%TMPREPO%" >nul 2>nul
echo.
echo ============================================================
echo  SELESAI!
echo  1. Di Laragon klik "Reload" (atau Menu ^> Apache/Nginx ^> Reload).
echo  2. Buka di browser:  http://%APP%.test
echo     (jika tidak terbuka, jalankan: php artisan serve
echo      lalu buka http://127.0.0.1:8000)
echo  3. Login dengan email admin: %ADMIN_EMAIL%
echo     dan kata sandi yang tampil di atas, lalu ganti kata sandi.
echo ============================================================
pause
endlocal
