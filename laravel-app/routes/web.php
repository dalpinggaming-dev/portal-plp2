<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api\PendaftaranController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Peserta;
use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\Controllers\PortalController::class, 'beranda'])->name('portal');
Route::get('/layanan', [\App\Http\Controllers\PortalController::class, 'index'])->name('portal.layanan');
Route::get('/galeri/{i}', [\App\Http\Controllers\PortalController::class, 'galeri'])->whereNumber('i')->name('portal.galeri');
Route::get('/alur-pendaftaran', [\App\Http\Controllers\PortalController::class, 'alur'])->name('portal.alur');
Route::get('/cek-status', [\App\Http\Controllers\PortalController::class, 'cek'])->middleware('throttle:30,1')->name('portal.cek');

// Sinkronisasi otomatis dari Google Form (Apps Script), dilindungi token.
Route::post('/api/pendaftaran', [PendaftaranController::class, 'store'])
    ->middleware('throttle:60,1')->name('api.pendaftaran');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/ganti-sandi', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/ganti-sandi', [PasswordController::class, 'update'])->name('password.update');

    // ===== Peserta =====
    Route::prefix('peserta')->name('peserta.')->middleware(['role:peserta', 'password.changed'])->group(function () {
        Route::get('/', [Peserta\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profil', [Peserta\DashboardController::class, 'profil'])->name('profil');
        Route::put('/profil', [Peserta\DashboardController::class, 'updateProfil'])->name('profil.update');
        Route::get('/berkas', [Peserta\BerkasController::class, 'index'])->name('berkas');
        Route::post('/berkas', [Peserta\BerkasController::class, 'store'])->name('berkas.store');
        Route::get('/berkas/{berkas}/unduh', [Peserta\BerkasController::class, 'download'])->name('berkas.unduh');
        Route::delete('/berkas/{berkas}', [Peserta\BerkasController::class, 'destroy'])->name('berkas.hapus');
        Route::get('/sertifikat', [Peserta\DashboardController::class, 'sertifikat'])->name('sertifikat');
        Route::get('/sertifikat/unduh', [Peserta\DashboardController::class, 'unduhSertifikat'])->name('sertifikat.unduh');
        Route::post('/foto', [Peserta\DashboardController::class, 'unggahFoto'])->name('foto.unggah');
        Route::get('/foto', [Peserta\DashboardController::class, 'foto'])->name('foto');
    });

    // ===== Admin =====
    Route::prefix('admin')->name('admin.')->middleware(['role:admin', 'password.changed'])->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/konten-portal', [Admin\DashboardController::class, 'kontenPortal'])->name('konten-portal');
        Route::post('/konten-portal', [Admin\DashboardController::class, 'simpanKontenPortal'])->name('konten-portal.simpan');
        Route::get('/pemeliharaan', [Admin\PemeliharaanController::class, 'index'])->name('pemeliharaan');
        Route::post('/pemeliharaan/cache', [Admin\PemeliharaanController::class, 'bersihkanCache'])->name('pemeliharaan.cache');
        Route::post('/pemeliharaan/migrasi', [Admin\PemeliharaanController::class, 'migrasi'])->name('pemeliharaan.migrasi');
        Route::post('/pemeliharaan/log', [Admin\PemeliharaanController::class, 'kosongkanLog'])->name('pemeliharaan.log');

        Route::get('/peserta', [Admin\PesertaController::class, 'index'])->name('peserta.index');
        Route::get('/peserta/tambah', [Admin\PesertaController::class, 'create'])->name('peserta.create');
        Route::post('/peserta', [Admin\PesertaController::class, 'store'])->name('peserta.store');
        Route::get('/akun-peserta', [Admin\PesertaController::class, 'akun'])->name('peserta.akun');
        Route::post('/peserta/verifikasi-massal', [Admin\PesertaController::class, 'verifikasiMassal'])->name('peserta.verifikasi-massal');
        Route::post('/peserta/impor', [Admin\PesertaController::class, 'impor'])->name('peserta.impor');
        Route::post('/peserta/tarik-gform', [Admin\GoogleFormController::class, 'tarik'])->name('peserta.tarik-gform');
        Route::post('/peserta/gform-atur', [Admin\GoogleFormController::class, 'atur'])->name('peserta.gform-atur');
        Route::get('/peserta/{peserta}', [Admin\PesertaController::class, 'show'])->name('peserta.show');
        Route::post('/peserta/{peserta}/verifikasi', [Admin\PesertaController::class, 'verifikasi'])->name('peserta.verifikasi');
        Route::post('/peserta/{peserta}/tolak', [Admin\PesertaController::class, 'tolak'])->name('peserta.tolak');
        Route::post('/peserta/{peserta}/reset-sandi', [Admin\PesertaController::class, 'resetSandi'])->name('peserta.reset');
        Route::put('/peserta/{peserta}', [Admin\PesertaController::class, 'update'])->name('peserta.update');
        Route::put('/peserta/{peserta}/penempatan', [Admin\PesertaController::class, 'penempatan'])->name('peserta.penempatan');
        Route::delete('/peserta/{peserta}', [Admin\PesertaController::class, 'destroy'])->name('peserta.destroy');

        Route::post('/peserta/{peserta}/sertifikat', [Admin\SertifikatController::class, 'store'])->name('sertifikat.store');
        Route::get('/sertifikat/{sertifikat}/unduh', [Admin\SertifikatController::class, 'download'])->name('sertifikat.unduh');
        Route::delete('/sertifikat/{sertifikat}', [Admin\SertifikatController::class, 'destroy'])->name('sertifikat.destroy');

        Route::get('/pembagian', [Admin\PembagianController::class, 'index'])->name('pembagian.index');
        Route::post('/pembagian/rancang', [Admin\PembagianController::class, 'rancang'])->name('pembagian.rancang');
        Route::post('/pembagian/simpan', [Admin\PembagianController::class, 'simpan'])->name('pembagian.simpan');
        Route::post('/pembagian/tempatkan', [Admin\PembagianController::class, 'tempatkan'])->name('pembagian.tempatkan');
        Route::post('/pembagian/pamong', [Admin\PembagianController::class, 'pasangPamong'])->name('pembagian.pamong');
        Route::post('/pembagian/keluarkan/{peserta}', [Admin\PembagianController::class, 'keluarkan'])->name('pembagian.keluarkan');
        Route::get('/pembagian/cetak', [Admin\PembagianController::class, 'cetak'])->name('pembagian.cetak');
        Route::post('/pembagian/pengaturan', [Admin\PembagianController::class, 'simpanPengaturan'])->name('pembagian.pengaturan');
        Route::get('/dokumen', [Admin\DokumenController::class, 'index'])->name('dokumen.index');
        Route::get('/foto', [Admin\FotoController::class, 'index'])->name('foto.index');
        Route::post('/foto/massal', [Admin\FotoController::class, 'unggahMassal'])->name('foto.massal');
        Route::post('/foto/{peserta}', [Admin\FotoController::class, 'unggah'])->name('foto.unggah');
        Route::delete('/foto/{peserta}', [Admin\FotoController::class, 'hapus'])->name('foto.hapus');
        Route::get('/foto/{peserta}/lihat', [Admin\FotoController::class, 'tampil'])->name('foto.tampil');
        Route::post('/pembagian/batal', [Admin\PembagianController::class, 'batal'])->name('pembagian.batal');

        Route::get('/berkas', [Admin\BerkasController::class, 'index'])->name('berkas.index');
        Route::put('/berkas/{berkas}', [Admin\BerkasController::class, 'update'])->name('berkas.update');
        Route::get('/berkas/{berkas}/unduh', [Admin\BerkasController::class, 'download'])->name('berkas.unduh');

        Route::resource('sekolah', Admin\SekolahMitraController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['sekolah' => 'sekolah']);
        Route::get('/pembimbing-sertifikat', [Admin\SertifikatPembimbingController::class, 'index'])->name('sertifikat-pembimbing.index');
        Route::post('/pembimbing-sertifikat/massal', [Admin\SertifikatPembimbingController::class, 'massal'])->name('sertifikat-pembimbing.massal');
        Route::post('/pembimbing/{pembimbing}/sertifikat', [Admin\SertifikatPembimbingController::class, 'store'])->name('sertifikat-pembimbing.store');
        Route::get('/pembimbing-sertifikat/{sertifikat}/unduh', [Admin\SertifikatPembimbingController::class, 'download'])->name('sertifikat-pembimbing.unduh');
        Route::delete('/pembimbing-sertifikat/{sertifikat}', [Admin\SertifikatPembimbingController::class, 'destroy'])->name('sertifikat-pembimbing.destroy');

        Route::get('/rekap-biodata', [Admin\RekapController::class, 'biodata'])->name('rekap.biodata');
        Route::get('/pembimbing-template', [Admin\PembimbingController::class, 'template'])->name('pembimbing.template');
        Route::get('/pembimbing-ekspor', [Admin\PembimbingController::class, 'ekspor'])->name('pembimbing.ekspor');
        Route::post('/pembimbing-impor', [Admin\PembimbingController::class, 'impor'])->name('pembimbing.impor');
        Route::resource('pembimbing', Admin\PembimbingController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });
});
