<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Pemeliharaan Sistem: bersihkan cache, jalankan migrasi tertunda, dan lihat log
 * langsung dari browser. Dibuat untuk hosting tanpa SSH/artisan (mis. InfinityFree).
 */
class PemeliharaanController extends Controller
{
    private const BARIS_LOG = 15;

    public function index()
    {
        return view('admin.pemeliharaan', [
            'info' => $this->infoSistem(),
            'folder' => $this->cekFolder(),
            'migrasi' => $this->statusMigrasi(),
            'log' => $this->ekorLog(),
        ]);
    }

    public function bersihkanCache()
    {
        try {
            Artisan::call('optimize:clear');
            $hasil = trim(Artisan::output());
        } catch (Throwable $e) {
            return back()->with('warning', 'Gagal membersihkan cache: '.$e->getMessage());
        }

        // Langsung susun ulang cache konfigurasi, rute, event, dan tampilan agar halaman lebih cepat.
        try {
            Artisan::call('optimize');
            $hasil .= "\n".trim(Artisan::output());
            Artisan::call('view:cache');
            $hasil .= "\n".trim(Artisan::output());
            $pesan = 'Cache dibersihkan dan aplikasi dioptimalkan. Tampilan, rute, dan konfigurasi terbaru sudah dimuat.';
        } catch (Throwable $e) {
            @Artisan::call('optimize:clear');
            $pesan = 'Cache dibersihkan (optimasi dilewati: '.$e->getMessage().').';
        }

        return back()->with('success', $pesan)->with('keluaran', $hasil);
    }

    public function migrasi(Request $request)
    {
        $request->validate(['sudah_backup' => 'accepted'], [
            'sudah_backup.accepted' => 'Centang pernyataan bahwa database sudah dicadangkan (ekspor phpMyAdmin) sebelum menjalankan migrasi.',
        ]);

        try {
            Artisan::call('migrate', ['--force' => true]);
            $hasil = trim(Artisan::output());
            Artisan::call('optimize:clear');
        } catch (Throwable $e) {
            return back()->with('warning', 'Migrasi gagal: '.$e->getMessage());
        }

        return back()->with('success', 'Migrasi database selesai dijalankan.')->with('keluaran', $hasil);
    }

    public function kosongkanLog()
    {
        $f = storage_path('logs/laravel.log');
        if (is_file($f)) {
            @file_put_contents($f, '');
        }

        return back()->with('success', 'Log kesalahan sudah dikosongkan.');
    }

    private function infoSistem(): array
    {
        try {
            $db = DB::connection()->getPdo() ? 'Terhubung ('.DB::connection()->getDatabaseName().')' : 'Tidak terhubung';
            $dbVersi = DB::selectOne('select version() as v')->v ?? '-';
        } catch (Throwable $e) {
            $db = 'GAGAL: '.$e->getMessage();
            $dbVersi = '-';
        }

        return [
            'Alamat aplikasi' => config('app.url'),
            'Lingkungan' => app()->environment().(config('app.debug') ? ' (mode debug AKTIF)' : ''),
            'Versi PHP' => PHP_VERSION,
            'Versi Laravel' => app()->version(),
            'Database' => $db,
            'Versi server database' => $dbVersi,
            'Zona waktu' => config('app.timezone').' — '.now()->format('d-m-Y H:i'),
            'Batas unggah PHP' => ini_get('upload_max_filesize').' per file, '.ini_get('post_max_size').' per kiriman',
            'Optimasi (cache konfigurasi & rute)' => is_file(base_path('bootstrap/cache/config.php')) && is_file(base_path('bootstrap/cache/routes-v7.php')) ? 'Aktif ✓' : 'Belum aktif — klik Bersihkan Cache Sekarang',
            'Penyimpanan sesi / cache' => config('session.driver').' / '.config('cache.default'),
            'Ekstensi zip / gd' => (class_exists(\ZipArchive::class) ? 'zip ✓' : 'zip ✗').' / '.(function_exists('imagecreatetruecolor') ? 'gd ✓' : 'gd ✗'),
        ];
    }

    private function cekFolder(): array
    {
        $daftar = [
            'storage/app' => storage_path('app'),
            'storage/framework/cache' => storage_path('framework/cache'),
            'storage/framework/sessions' => storage_path('framework/sessions'),
            'storage/framework/views' => storage_path('framework/views'),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];

        $hasil = [];
        foreach ($daftar as $nama => $path) {
            $hasil[$nama] = is_dir($path) && is_writable($path);
        }

        return $hasil;
    }

    private function statusMigrasi(): array
    {
        try {
            $migrator = app('migrator');
            if (! $migrator->repositoryExists()) {
                return ['galat' => 'Tabel migrations belum ada. Impor file SQL awal terlebih dahulu.', 'tertunda' => [], 'jumlah' => 0];
            }
            $berkas = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
            $sudah = $migrator->getRepository()->getRan();
            $tertunda = array_values(array_diff($berkas, $sudah));
            sort($tertunda);

            return ['galat' => null, 'tertunda' => $tertunda, 'jumlah' => count($berkas)];
        } catch (Throwable $e) {
            return ['galat' => $e->getMessage(), 'tertunda' => [], 'jumlah' => 0];
        }
    }

    private function ekorLog(): string
    {
        $f = storage_path('logs/laravel.log');
        if (! is_file($f) || filesize($f) === 0) {
            return '';
        }

        // Baca maksimal ~64 KB terakhir agar ringan di hosting gratis.
        $ukuran = filesize($f);
        $h = fopen($f, 'r');
        fseek($h, max(0, $ukuran - 65536));
        $isi = stream_get_contents($h);
        fclose($h);

        // Ambil hanya baris inti tiap galat (tanpa jejak stacktrace yang panjang).
        $baris = preg_grep('/^\[\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}/', preg_split('/\R/', rtrim($isi)));
        $baris = array_map(fn ($b) => mb_strimwidth($b, 0, 600, ' …'), array_slice($baris, -self::BARIS_LOG));

        return implode("\n\n", $baris);
    }
}
