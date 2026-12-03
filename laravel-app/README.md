# Sistem PLP-II — Akun Admin & Peserta (Laravel + MySQL)

Aplikasi pendamping Portal PLP-II UPT PPL FKIP Universitas Khairun.

## Alur akun
1. Mahasiswa mendaftar melalui **Formulir Pendaftaran PLP-II (Google Form)**.
2. Jawaban otomatis masuk ke sistem (Apps Script) dengan status **Menunggu Verifikasi**.
   Alternatif: admin mengimpor CSV jawaban Form di menu **Peserta → Impor CSV**.
3. Admin membuka detail peserta, klik **Verifikasi & Buat Akun** → sistem membuat akun
   (email + kata sandi awal acak) dan menampilkannya **sekali** untuk disampaikan ke peserta.
4. Peserta masuk dengan **email + kata sandi awal**, lalu **wajib mengganti kata sandi**.

## Fitur
| Admin | Peserta |
|---|---|
| Dasbor rekap pendaftar, berkas, keterisian sekolah | Status verifikasi & penempatan (sekolah, DPL, Guru Pamong) |
| Verifikasi/tolak pendaftar, reset kata sandi | Profil & ganti kata sandi |
| Penempatan sekolah mitra (cek kuota), DPL, Guru Pamong | Unggah berkas persyaratan, logbook, laporan |
| Periksa berkas (Diterima / Perlu Revisi + catatan) | Unduh sertifikat PLP-II |
| Terbitkan sertifikat (nomor, tanggal, PDF, URL verifikasi SIM-PLP) | |
| Kelola sekolah mitra dan pembimbing | |

## Cara cepat: pemasang sekali klik (Windows + Laragon)
1. Buka Laragon, klik **Start All**.
2. Unduh `pasang-simplp2.bat`, simpan di `C:\laragon\www`.
3. Klik **Terminal** di Laragon, ketik `cd C:\laragon\www` lalu `pasang-simplp2.bat`.
4. Masukkan email admin saat diminta, tunggu sampai muncul **SELESAI**, catat kata sandi admin.
5. Klik **Reload** di Laragon, buka `http://simplp2.test`.

## Instalasi manual di Laragon (Windows)
```bash
# 1. Buat proyek Laravel baru (Laravel 11 atau 12)
cd C:\laragon\www
composer create-project laravel/laravel simplp2
cd simplp2

# 2. Salin isi folder laravel-app/ ini ke dalam simplp2/ (timpa file yang sama):
#    app/, bootstrap/app.php, config/plp.php, database/, resources/views/, routes/web.php

# 3. Buat database "simplp2" di HeidiSQL/phpMyAdmin, lalu atur .env (lihat .env.contoh)

# 4. Migrasi dan buat akun admin
php artisan migrate
php artisan db:seed

# 5. Jalankan
php artisan serve        # atau buka http://simplp2.test lewat Laragon
```
Login admin memakai `ADMIN_EMAIL`. Bila `ADMIN_PASSWORD` dikosongkan, kata sandi awal tampil di
terminal saat `db:seed` dan wajib diganti saat login pertama.

## Sinkronisasi Google Form
1. Isi `PLP_FORM_TOKEN` di `.env` dengan token acak.
2. Buka Google Form → Editor skrip, tempel `google-apps-script/Kode.gs`,
   isi `URL_API` (alamat sistem yang **sudah online/hosting**, bukan localhost) dan `FORM_TOKEN`.
3. Jalankan fungsi `pasangPemicu` sekali, lalu `kirimUlangSemua` untuk jawaban lama.

Selama sistem masih di komputer lokal (Laragon), gunakan **Impor CSV**.

## Keamanan
- Berkas dan sertifikat disimpan di `storage/app/private` (tidak dapat diakses langsung lewat URL);
  peserta hanya bisa mengunduh berkas miliknya sendiri.
- Kata sandi disimpan dalam bentuk hash; kata sandi awal hanya tampil sekali.
- Login dibatasi 10 percobaan per menit; endpoint Google Form memakai token rahasia.
- Jangan unggah file `.env` ke GitHub.

## Uji coba online di InfinityFree

Folder `infinityfree/` (disalin otomatis ke `C:\laragon\www\simplp2\infinityfree\` oleh `perbarui-simplp2.bat`):

- `buat-paket-infinityfree.bat` — membuat paket unggah awal (`C:\laragon\paket-infinityfree\htdocs` + `database-simplp2.sql`).
- `buat-pembaruan-infinityfree.bat` — mengumpulkan hanya file yang berubah sejak paket terakhir beserta `DAFTAR-FILE.txt`.
- `PANDUAN-INFINITYFREE.html` — panduan langkah demi langkah.

Di hosting tanpa SSH, gunakan menu admin **Pemeliharaan Sistem** (`/admin/pemeliharaan`) untuk membersihkan cache, menjalankan migrasi, dan melihat log kesalahan.
