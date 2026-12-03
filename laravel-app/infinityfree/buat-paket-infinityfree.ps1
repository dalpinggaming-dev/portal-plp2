# ===================================================================
#  PEMBUAT PAKET UNGGAH INFINITYFREE - Sistem PLP-II (simplp2)
#  UPT PPL FKIP Universitas Khairun
#  Dijalankan oleh buat-paket-infinityfree.bat (jangan dijalankan langsung)
# ===================================================================
$ErrorActionPreference = 'Stop'
$App    = 'C:\laragon\www\simplp2'
$Out    = 'C:\laragon\paket-infinityfree'
$Htdocs = Join-Path $Out 'htdocs'
$Sql    = Join-Path $Out 'database-simplp2.sql'
$Utf8   = New-Object System.Text.UTF8Encoding $false

function Info($t)  { Write-Host $t -ForegroundColor Cyan }
function Ok($t)    { Write-Host "  [OK] $t" -ForegroundColor Green }
function Warn($t)  { Write-Host "  [PERHATIAN] $t" -ForegroundColor Yellow }
function Gagal($t) { Write-Host "  [GAGAL] $t" -ForegroundColor Red; Read-Host 'Tekan Enter untuk keluar'; exit 1 }

function Baca-Env($path) {
    $h = @{}
    foreach ($b in [IO.File]::ReadAllLines($path)) {
        if ($b -match '^\s*([A-Z0-9_]+)\s*=\s*(.*)$') {
            $v = $matches[2].Trim()
            if ($v.Length -ge 2 -and (($v.StartsWith('"') -and $v.EndsWith('"')) -or ($v.StartsWith("'") -and $v.EndsWith("'")))) { $v = $v.Substring(1, $v.Length - 2) }
            $h[$matches[1]] = $v
        }
    }
    return $h
}

function Set-Env([string]$teks, [string]$kunci, [string]$nilai) {
    $baris = "$kunci=$nilai"
    if ($teks -match "(?m)^#?\s*$kunci=.*$") { return [regex]::Replace($teks, "(?m)^#?\s*$kunci=.*$", [System.Text.RegularExpressions.MatchEvaluator]{ param($m) $baris }) }
    return $teks.TrimEnd() + "`r`n$baris`r`n"
}

function Kutip([string]$v) {
    if ($v -eq '') { return '' }
    if ($v -notmatch "'") { return "'" + $v + "'" }
    return '"' + ($v -replace '\\', '\\\\' -replace '"', '\"') + '"'
}

Write-Host '============================================================' -ForegroundColor Cyan
Write-Host '   PEMBUAT PAKET UNGGAH INFINITYFREE - SISTEM PLP-II' -ForegroundColor Cyan
Write-Host '============================================================' -ForegroundColor Cyan
Write-Host ' Hasil akan disimpan di: ' $Out
Write-Host ' Aplikasi di Laragon TIDAK diubah sama sekali.'
Write-Host ''

if (-not (Test-Path (Join-Path $App 'artisan'))) { Gagal "Aplikasi tidak ditemukan di $App" }
if (-not (Test-Path (Join-Path $App 'vendor\autoload.php'))) { Gagal "Folder vendor tidak ada di $App" }
$envLokal = Baca-Env (Join-Path $App '.env')

# ---------- 1. Pilihan isi database ----------
Info '[1/7] Pilih isi database untuk hosting'
Write-Host '   1 = Struktur tabel + akun ADMIN + pengaturan/konten portal'
Write-Host '       (DISARANKAN untuk uji coba - tanpa data mahasiswa, DPL, dan berkas)'
Write-Host '   2 = SEMUA data (hanya bila database Laragon berisi data CONTOH, bukan data asli)'
$pil = Read-Host '   Ketik 1 atau 2 lalu Enter [1]'
if ($pil -ne '2') { $pil = '1' }
Ok "Pilihan isi database: $pil"

# ---------- 2. Data hosting ----------
Write-Host ''
Info '[2/7] Data hosting InfinityFree (lihat Client Area > akun > MySQL Databases)'
Write-Host '   Boleh dikosongkan (tekan Enter); nanti isi sendiri di file .env pada hosting.'
$url    = Read-Host '   Alamat situs, mis. https://plp2fkip.infinityfreeapp.com'
$dbhost = Read-Host '   MySQL Host Name, mis. sql123.infinityfree.com'
$dbname = Read-Host '   MySQL DB Name,   mis. if0_12345678_simplp2'
$dbuser = Read-Host '   MySQL User Name, mis. if0_12345678'
$sec    = Read-Host '   MySQL Password (sama dengan kata sandi akun hosting / vPanel)' -AsSecureString
$dbpass = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec))
$url = $url.Trim().TrimEnd('/')
if ($url -and $url -notmatch '^https?://') { $url = 'https://' + $url }

# ---------- 3. Salin file aplikasi ----------
Write-Host ''
Info '[3/7] Menyalin file aplikasi (vendor berisi ribuan file, mohon tunggu)...'
if (Test-Path $Htdocs) { Remove-Item $Htdocs -Recurse -Force }
New-Item -ItemType Directory -Path $Htdocs -Force | Out-Null
$xd = @("$App\node_modules", "$App\.git", "$App\tests", "$App\storage", "$App\public\storage", "$App\.idea", "$App\.vscode", "$App\infinityfree")
& robocopy $App $Htdocs /E /XJ /R:1 /W:1 /NFL /NDL /NJH /NJS /NP /XD $xd /XF .env .env.backup .env.production *.log .phpunit.result.cache | Out-Null
if ($LASTEXITCODE -ge 8) { Gagal "Penyalinan file gagal (kode robocopy $LASTEXITCODE)" }

# Cache bootstrap dibuang agar dibuat ulang di hosting
Get-ChildItem (Join-Path $Htdocs 'bootstrap\cache') -Filter *.php -ErrorAction SilentlyContinue | Remove-Item -Force

# Kerangka folder storage
foreach ($d in 'storage\app\private', 'storage\app\public', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs') {
    New-Item -ItemType Directory -Path (Join-Path $Htdocs $d) -Force | Out-Null
}
if ($pil -eq '2') {
    & robocopy "$App\storage\app" "$Htdocs\storage\app" /E /R:1 /W:1 /NFL /NDL /NJH /NJS /NP | Out-Null
    Ok 'Folder storage\app (foto, berkas, sertifikat) ikut disalin'
} else {
    foreach ($d in 'pengaturan', 'galeri', 'portal') {
        $src = Join-Path $App "storage\app\private\$d"
        if (Test-Path $src) { & robocopy $src (Join-Path $Htdocs "storage\app\private\$d") /E /R:1 /W:1 /NFL /NDL /NJH /NJS /NP | Out-Null }
    }
    Ok 'Hanya logo kop, galeri, dan gambar alur yang disalin (tanpa foto/berkas mahasiswa)'
}
Ok 'File aplikasi tersalin'

# ---------- 4. File .env untuk hosting ----------
Info '[4/7] Membuat file .env untuk hosting...'
$t = [IO.File]::ReadAllText((Join-Path $App '.env'))
$t = Set-Env $t 'APP_ENV' 'production'
$t = Set-Env $t 'APP_DEBUG' 'false'
$t = Set-Env $t 'LOG_LEVEL' 'error'
$t = Set-Env $t 'APP_URL' ($(if ($url) { $url } else { 'https://GANTI-ALAMAT.infinityfreeapp.com' }))
$t = Set-Env $t 'DB_CONNECTION' 'mysql'
$t = Set-Env $t 'DB_HOST' ($(if ($dbhost) { $dbhost.Trim() } else { 'GANTI_sqlXXX.infinityfree.com' }))
$t = Set-Env $t 'DB_PORT' '3306'
$t = Set-Env $t 'DB_DATABASE' ($(if ($dbname) { $dbname.Trim() } else { 'GANTI_if0_xxxxxxxx_simplp2' }))
$t = Set-Env $t 'DB_USERNAME' ($(if ($dbuser) { $dbuser.Trim() } else { 'GANTI_if0_xxxxxxxx' }))
$t = Set-Env $t 'DB_PASSWORD' ($(if ($dbpass) { Kutip $dbpass } else { 'GANTI_KATA_SANDI_VPANEL' }))
$t = Set-Env $t 'ADMIN_PASSWORD' ''
[IO.File]::WriteAllText((Join-Path $Htdocs '.env'), $t, $Utf8)
Ok 'File .env hosting dibuat (APP_KEY sama dengan Laragon agar sandi awal peserta tetap terbaca)'

# ---------- 5. .htaccess dan vendor produksi ----------
Info '[5/7] Menyiapkan .htaccess dan vendor produksi...'
$htRoot = @'
# Sistem PLP-II - arahkan semua permintaan ke folder public
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>

# Lapisan pengaman tambahan untuk file sensitif
<FilesMatch "^(\.env.*|composer\.(json|lock)|artisan|package\.json|.*\.(sql|log|md|bat|ps1))$">
    Require all denied
</FilesMatch>
Options -Indexes
'@
[IO.File]::WriteAllText((Join-Path $Htdocs '.htaccess'), $htRoot.Replace("`n", "`r`n"), $Utf8)

$htPublic = Join-Path $Htdocs 'public\.htaccess'
if (-not (Test-Path $htPublic)) {
    $isi = @'
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>
    RewriteEngine On
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
'@
    [IO.File]::WriteAllText($htPublic, $isi.Replace("`n", "`r`n"), $Utf8)
}
Ok '.htaccess dibuat'

$composer = Get-Command composer -ErrorAction SilentlyContinue
if ($composer) {
    Push-Location $Htdocs
    try {
        & composer install --no-dev --optimize-autoloader --no-interaction --no-progress 2>&1 | Out-Null
        if ($LASTEXITCODE -eq 0) { Ok 'Vendor produksi (tanpa paket pengembangan) siap - jumlah file lebih sedikit' }
        else { Warn 'composer gagal (mungkin offline); vendor lengkap dari Laragon tetap dipakai' }
    } finally { Pop-Location }
    Get-ChildItem (Join-Path $Htdocs 'bootstrap\cache') -Filter *.php -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -ne 'packages.php' -and $_.Name -ne 'services.php' } | Remove-Item -Force
} else {
    Warn 'composer tidak ditemukan; vendor lengkap dari Laragon dipakai'
}

# ---------- 6. Ekspor database ----------
Info '[6/7] Mengekspor database dari Laragon...'
$dump = Get-ChildItem 'C:\laragon\bin\mysql\*\bin\mysqldump.exe' -ErrorAction SilentlyContinue | Sort-Object FullName | Select-Object -Last 1
if (-not $dump) { Gagal 'mysqldump.exe tidak ditemukan di C:\laragon\bin\mysql. Pastikan Laragon terpasang.' }
$db = $envLokal['DB_DATABASE']; if (-not $db) { $db = 'simplp2' }
$dasar = @('-h', '127.0.0.1', '-P', $(if ($envLokal['DB_PORT']) { $envLokal['DB_PORT'] } else { '3306' }), '-u', $(if ($envLokal['DB_USERNAME']) { $envLokal['DB_USERNAME'] } else { 'root' }),
           '--default-character-set=utf8mb4', '--no-tablespaces', '--skip-triggers', '--skip-comments', '--single-transaction')
if ($envLokal['DB_PASSWORD']) { $dasar += "--password=$($envLokal['DB_PASSWORD'])" }

$tmp = Join-Path $env:TEMP ('simplp2-dump-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $tmp | Out-Null
$bagian = New-Object System.Collections.Generic.List[string]
function Dump($nama, [string[]]$arg) {
    $f = Join-Path $tmp "$nama.sql"
    & $dump.FullName @dasar @arg "--result-file=$f" 2>&1 | Out-Null
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path $f)) { return $false }
    $bagian.Add($f); return $true
}

if ($pil -eq '1') {
    if (-not (Dump '1-struktur' @('--no-data', $db))) { Gagal 'Ekspor struktur gagal. Pastikan MySQL Laragon berjalan (Start All).' }
    Dump '2-dasar' @('--no-create-info', $db, 'migrations', 'pengaturans') | Out-Null
    Dump '3-admin' @('--no-create-info', "--where=role='admin'", $db, 'users') | Out-Null
} else {
    $abaikan = @('sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs') | ForEach-Object { "--ignore-table=$db.$_" }
    if (-not (Dump '1-semua' (@($db) + $abaikan))) { Gagal 'Ekspor database gagal. Pastikan MySQL Laragon berjalan (Start All).' }
    foreach ($tb in 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs') { Dump "2-$tb" @('--no-data', $db, $tb) | Out-Null }
}

$sb = New-Object System.Text.StringBuilder
[void]$sb.AppendLine('-- Database Sistem PLP-II untuk hosting InfinityFree')
[void]$sb.AppendLine('-- Dibuat: ' + (Get-Date -Format 'dd-MM-yyyy HH:mm') + '  |  Isi: ' + $(if ($pil -eq '1') { 'struktur + admin + pengaturan' } else { 'semua data' }))
[void]$sb.AppendLine('-- Impor lewat phpMyAdmin hosting: pilih database > tab Import > pilih file ini > Go')
[void]$sb.AppendLine('SET NAMES utf8mb4;')
[void]$sb.AppendLine('SET FOREIGN_KEY_CHECKS=0;')
foreach ($f in $bagian) {
    $isi = [IO.File]::ReadAllText($f, [Text.Encoding]::UTF8)
    $isi = $isi -replace 'utf8mb4_0900_ai_ci', 'utf8mb4_unicode_ci'
    $isi = $isi -replace '(?m)^/\*!8\d{4} .*\*/;\s*$', ''
    $isi = $isi -replace 'DEFINER=`[^`]+`@`[^`]+`\s*', ''
    [void]$sb.AppendLine($isi)
}
[void]$sb.AppendLine('SET FOREIGN_KEY_CHECKS=1;')
[IO.File]::WriteAllText($Sql, $sb.ToString(), $Utf8)
Remove-Item $tmp -Recurse -Force
$mb = [math]::Round((Get-Item $Sql).Length / 1MB, 2)
Ok "database-simplp2.sql dibuat ($mb MB)"
if ((Get-Item $Sql).Length -gt 2MB) { Warn 'File SQL lebih dari 2 MB; bila phpMyAdmin menolak, pilih isi database 1.' }

# ---------- 7. Manifest untuk pembaruan berikutnya ----------
Info '[7/7] Mencatat sidik file untuk pembaruan berikutnya...'
$folderPantau = @('app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'public')
$baris = New-Object System.Collections.Generic.List[string]
foreach ($d in $folderPantau) {
    $p = Join-Path $App $d
    if (-not (Test-Path $p)) { continue }
    Get-ChildItem $p -Recurse -File | Where-Object { $_.FullName -notmatch '\\bootstrap\\cache\\' -and $_.FullName -notmatch '\\public\\storage\\' } | ForEach-Object {
        $rel = $_.FullName.Substring($App.Length + 1)
        $baris.Add($rel + '|' + (Get-FileHash $_.FullName -Algorithm SHA256).Hash)
    }
}
foreach ($f in 'composer.json', 'composer.lock') {
    $p = Join-Path $App $f
    if (Test-Path $p) { $baris.Add($f + '|' + (Get-FileHash $p -Algorithm SHA256).Hash) }
}
[IO.File]::WriteAllLines((Join-Path $Out 'sidik-file.txt'), $baris, $Utf8)
Ok "$($baris.Count) file tercatat"

$jml = (Get-ChildItem $Htdocs -Recurse -File).Count
$ukuran = [math]::Round(((Get-ChildItem $Htdocs -Recurse -File | Measure-Object Length -Sum).Sum) / 1MB, 1)
Write-Host ''
Write-Host '============================================================' -ForegroundColor Green
Write-Host '  PAKET SELESAI DIBUAT' -ForegroundColor Green
Write-Host '============================================================' -ForegroundColor Green
Write-Host "  Folder htdocs       : $Htdocs  ($jml file, $ukuran MB)"
Write-Host "  File database       : $Sql"
Write-Host ''
Write-Host '  Langkah berikutnya (rinci di PANDUAN-INFINITYFREE.html):'
Write-Host '   1. Unggah SELURUH ISI folder htdocs ke folder htdocs di hosting (FileZilla).'
Write-Host '   2. Impor database-simplp2.sql lewat phpMyAdmin hosting.'
Write-Host '   3. Buka alamat situs, login admin, lalu menu Pemeliharaan Sistem.'
if (-not $url -or -not $dbhost) { Warn 'Data hosting belum lengkap: edit file htdocs\.env (baris yang berawalan GANTI) sebelum diunggah.' }
Write-Host ''
Start-Process explorer.exe $Out
Read-Host 'Tekan Enter untuk menutup'
