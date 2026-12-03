# ===================================================================
#  PEMBUAT PAKET PEMBARUAN INFINITYFREE - Sistem PLP-II (simplp2)
#  Mengumpulkan HANYA file yang berubah sejak paket/pembaruan terakhir.
#  Dijalankan oleh buat-pembaruan-infinityfree.bat
# ===================================================================
$ErrorActionPreference = 'Stop'
$App    = 'C:\laragon\www\simplp2'
$Out    = 'C:\laragon\paket-infinityfree'
$Sidik  = Join-Path $Out 'sidik-file.txt'
$Utf8   = New-Object System.Text.UTF8Encoding $false

function Ok($t)    { Write-Host "  [OK] $t" -ForegroundColor Green }
function Warn($t)  { Write-Host "  [PERHATIAN] $t" -ForegroundColor Yellow }
function Gagal($t) { Write-Host "  [GAGAL] $t" -ForegroundColor Red; Read-Host 'Tekan Enter untuk keluar'; exit 1 }

Write-Host '============================================================' -ForegroundColor Cyan
Write-Host '   PAKET PEMBARUAN INFINITYFREE - SISTEM PLP-II' -ForegroundColor Cyan
Write-Host '============================================================' -ForegroundColor Cyan
Write-Host ' Jalankan SETELAH perbarui-simplp2.bat dan setelah perubahan'
Write-Host ' dicek berjalan baik di http://simplp2.test'
Write-Host ''

if (-not (Test-Path (Join-Path $App 'artisan'))) { Gagal "Aplikasi tidak ditemukan di $App" }
if (-not (Test-Path $Sidik)) { Gagal 'Catatan paket awal (sidik-file.txt) tidak ada. Jalankan buat-paket-infinityfree.bat terlebih dahulu.' }

# Sidik lama
$lama = @{}
foreach ($b in [IO.File]::ReadAllLines($Sidik)) {
    $i = $b.LastIndexOf('|'); if ($i -gt 0) { $lama[$b.Substring(0, $i)] = $b.Substring($i + 1) }
}

# Sidik sekarang
$baru = [ordered]@{}
foreach ($d in 'app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'public') {
    $p = Join-Path $App $d
    if (-not (Test-Path $p)) { continue }
    Get-ChildItem $p -Recurse -File | Where-Object { $_.FullName -notmatch '\\bootstrap\\cache\\' -and $_.FullName -notmatch '\\public\\storage\\' } | ForEach-Object {
        $baru[$_.FullName.Substring($App.Length + 1)] = (Get-FileHash $_.FullName -Algorithm SHA256).Hash
    }
}
foreach ($f in 'composer.json', 'composer.lock') {
    $p = Join-Path $App $f
    if (Test-Path $p) { $baru[$f] = (Get-FileHash $p -Algorithm SHA256).Hash }
}

$berubah = @(); $tambahan = @(); $terhapus = @()
foreach ($k in $baru.Keys) {
    if (-not $lama.ContainsKey($k)) { $tambahan += $k }
    elseif ($lama[$k] -ne $baru[$k]) { $berubah += $k }
}
foreach ($k in $lama.Keys) { if (-not $baru.Contains($k)) { $terhapus += $k } }

if (($berubah.Count + $tambahan.Count + $terhapus.Count) -eq 0) {
    Ok 'Tidak ada file yang berubah sejak paket terakhir. Hosting sudah sama dengan Laragon.'
    Read-Host 'Tekan Enter untuk menutup'; exit 0
}

$vendorBerubah = ($berubah + $tambahan) | Where-Object { $_ -like 'composer.*' }
$salin = ($berubah + $tambahan) | Where-Object { $_ -notlike 'composer.*' } | Sort-Object
$migrasi = $tambahan | Where-Object { $_ -like 'database\migrations\*' }

$nama = 'pembaruan-' + (Get-Date -Format 'yyyyMMdd-HHmm')
$Tujuan = Join-Path $Out $nama
$Isi = Join-Path $Tujuan 'htdocs'
New-Item -ItemType Directory -Path $Isi -Force | Out-Null
foreach ($rel in $salin) {
    $dst = Join-Path $Isi $rel
    New-Item -ItemType Directory -Path (Split-Path $dst) -Force | Out-Null
    Copy-Item (Join-Path $App $rel) $dst -Force
}

# Daftar file
$L = New-Object System.Collections.Generic.List[string]
$L.Add('DAFTAR FILE PEMBARUAN SISTEM PLP-II  -  ' + (Get-Date -Format 'dd-MM-yyyy HH:mm'))
$L.Add('============================================================')
$L.Add('CARA MENGUNGGAH:')
$L.Add(' 1. Buka FileZilla, sambungkan ke hosting, masuk folder htdocs.')
$L.Add(' 2. Seret SELURUH ISI folder "htdocs" di dalam folder ini ke htdocs hosting.')
$L.Add('    Bila FileZilla bertanya file sudah ada: pilih "Timpa" (Overwrite) + "Selalu".')
$L.Add(' 3. Buka situs > login admin > Pemeliharaan Sistem > Bersihkan Cache Sekarang.')
if ($migrasi) { $L.Add(' 4. Masih di Pemeliharaan Sistem: cadangkan database lalu klik "Jalankan Pembaruan Database".') }
$L.Add('')
$fBaru = @($tambahan | Where-Object { $_ -notlike 'composer.*' } | Sort-Object)
$fUbah = @($berubah | Where-Object { $_ -notlike 'composer.*' } | Sort-Object)
$L.Add("FILE BARU ($($fBaru.Count)):")
foreach ($r in $fBaru) { $L.Add('  + htdocs\' + $r) }
$L.Add('')
$L.Add("FILE DIUBAH ($($fUbah.Count)):")
foreach ($r in $fUbah) { $L.Add('  * htdocs\' + $r) }
if ($terhapus) {
    $L.Add('')
    $L.Add("FILE YANG SUDAH TIDAK DIPAKAI ($($terhapus.Count)) - hapus di hosting (klik kanan > Delete di FileZilla):")
    foreach ($r in ($terhapus | Sort-Object)) { $L.Add('  - htdocs\' + $r) }
}
if ($migrasi) {
    $L.Add('')
    $L.Add('PEMBARUAN DATABASE (wajib dijalankan dari menu Pemeliharaan Sistem):')
    foreach ($r in $migrasi) { $L.Add('  # ' + (Split-Path $r -Leaf)) }
}
if ($vendorBerubah) {
    $L.Add('')
    $L.Add('PERHATIAN: composer.json/composer.lock berubah (paket pustaka bertambah/berubah).')
    $L.Add('  Folder vendor di hosting perlu diganti. Jalankan buat-paket-infinityfree.bat lalu')
    $L.Add('  unggah ulang folder htdocs\vendor saja (database di hosting tidak perlu diimpor ulang).')
}
[IO.File]::WriteAllLines((Join-Path $Tujuan 'DAFTAR-FILE.txt'), $L, $Utf8)

# Perbarui sidik
$out = New-Object System.Collections.Generic.List[string]
foreach ($k in $baru.Keys) { $out.Add($k + '|' + $baru[$k]) }
[IO.File]::WriteAllLines($Sidik, $out, $Utf8)

Write-Host ''
Ok "Paket pembaruan dibuat: $Tujuan"
Write-Host "     File baru: $(@($tambahan).Count)   diubah: $(@($berubah).Count)   tidak dipakai: $(@($terhapus).Count)"
if ($migrasi) { Warn 'Ada pembaruan database: setelah unggah, jalankan dari menu Pemeliharaan Sistem.' }
if ($vendorBerubah) { Warn 'composer berubah: folder vendor di hosting perlu diganti (lihat DAFTAR-FILE.txt).' }
Write-Host ''
Write-Host '  Catatan: paket ini sudah dicatat sebagai "terkirim". Unggah folder pembaruan'
Write-Host '  secara berurutan (dari yang terlama) bila Anda membuat beberapa sekaligus.'
Start-Process notepad.exe (Join-Path $Tujuan 'DAFTAR-FILE.txt')
Start-Process explorer.exe $Tujuan
Read-Host 'Tekan Enter untuk menutup'
