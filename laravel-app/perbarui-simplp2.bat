@echo off
setlocal EnableExtensions
title Pembaruan Sistem PLP-II
echo ============================================================
echo   PEMBARUAN SISTEM PLP-II  (mengambil kode terbaru GitHub)
echo ============================================================
echo  Data peserta, akun, dan berkas TIDAK terhapus.
echo  Pastikan Laragon sudah "Start All" dan komputer online.
echo.
pause

set "APPDIR=C:\laragon\www\simplp2"
set "REPO=https://github.com/dalpinggaming-dev/portal-plp2.git"
set "TMPREPO=%TEMP%\portal-plp2-update"

if not exist "%APPDIR%\artisan" (
  echo [GAGAL] Aplikasi tidak ditemukan di %APPDIR%.
  pause & exit /b 1
)
where git >nul 2>nul || (echo [GAGAL] git tidak ditemukan. Jalankan dari Terminal Laragon. & pause & exit /b 1)

echo [1/3] Mengunduh kode terbaru...
if exist "%TMPREPO%" rmdir /s /q "%TMPREPO%"
git clone --depth 1 %REPO% "%TMPREPO%" || (echo [GAGAL] git clone. & pause & exit /b 1)

echo [2/3] Menyalin pembaruan...
set "SRC=%TMPREPO%\laravel-app"
for %%D in (app bootstrap config database resources routes) do (
  xcopy "%SRC%\%%D" "%APPDIR%\%%D\" /E /I /Y /Q >nul || (echo [GAGAL] menyalin %%D & pause & exit /b 1)
)
copy /Y "%SRC%\pasang-simplp2.bat" "C:\laragon\www\pasang-simplp2.bat" >nul 2>nul
copy /Y "%SRC%\perbarui-simplp2.bat" "C:\laragon\www\perbarui-simplp2.bat.baru" >nul 2>nul
xcopy "%SRC%\infinityfree" "C:\laragon\infinityfree\" /E /I /Y /Q >nul 2>nul

echo [3/3] Memperbarui database dan cache...
cd /d "%APPDIR%"
php artisan migrate --force || (echo [GAGAL] migrasi database. & pause & exit /b 1)
php artisan optimize:clear

rmdir /s /q "%TMPREPO%" >nul 2>nul
echo.
echo ============================================================
echo  SELESAI. Muat ulang (F5) halaman Sistem PLP-II di browser.
echo ============================================================
pause
endlocal
