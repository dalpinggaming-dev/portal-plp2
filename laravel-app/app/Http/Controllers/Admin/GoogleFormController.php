<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Services\PendaftaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menarik jawaban Google Form melalui Web App Google Apps Script.
 * Arah data dibalik (situs mengambil ke Google), sehingga tetap berjalan di hosting
 * yang memblokir kiriman otomatis dari luar (mis. InfinityFree).
 */
class GoogleFormController extends Controller
{
    /** Token untuk Apps Script; dibuat otomatis bila belum ada. */
    public static function token(): string
    {
        $token = (string) (Pengaturan::semua()['gform_token'] ?? '');
        if ($token === '') {
            $token = Str::random(40);
            Pengaturan::simpan(['gform_token' => $token]);
        }

        return $token;
    }

    public function atur(Request $request)
    {
        if ($request->boolean('token_baru')) {
            Pengaturan::simpan(['gform_token' => Str::random(40)]);

            return back()->with('warning', 'Token baru dibuat. Salin token baru ke Apps Script (FORM_TOKEN), lalu buat ulang deployment Web App.');
        }

        $data = $request->validate([
            'gform_webapp_url' => ['required', 'url', 'regex:#^https://script\.google(usercontent)?\.com/#'],
        ], [
            'gform_webapp_url.required' => 'Isi URL Web App dari Apps Script.',
            'gform_webapp_url.url' => 'URL Web App tidak valid.',
            'gform_webapp_url.regex' => 'URL Web App harus diawali https://script.google.com/ (salin dari Deploy > Kelola deployment).',
        ]);
        Pengaturan::simpan(['gform_webapp_url' => trim($data['gform_webapp_url'])]);

        return back()->with('success', 'URL Web App Google Form disimpan. Klik "Tarik dari Google Form" untuk mengambil data.');
    }

    public function tarik(PendaftaranService $layanan)
    {
        @set_time_limit(120);
        $url = trim((string) (Pengaturan::semua()['gform_webapp_url'] ?? ''));
        if ($url === '') {
            return back()->with('warning', 'URL Web App Google Form belum diisi. Buka bagian "Sambungan Google Form" terlebih dahulu.');
        }

        try {
            $res = Http::timeout(90)->acceptJson()->get($url, ['token' => self::token()]);
        } catch (Throwable $e) {
            return back()->with('warning', 'Gagal menghubungi Google: '.$e->getMessage());
        }

        $json = $res->json();
        if (! is_array($json)) {
            $petunjuk = str_contains($res->body(), 'accounts.google.com') || str_contains($res->body(), 'ServiceLogin')
                ? ' Web App meminta login: saat Deploy, pilih "Siapa yang memiliki akses: Siapa saja".'
                : ' Pastikan URL yang disalin adalah URL Web App (berakhiran /exec).';

            return back()->with('warning', 'Jawaban dari Google bukan data yang dikenali (HTTP '.$res->status().').'.$petunjuk);
        }
        if (empty($json['ok'])) {
            return back()->with('warning', 'Google menolak permintaan: '.($json['pesan'] ?? 'tanpa keterangan').' Periksa FORM_TOKEN di Apps Script sama dengan token di halaman ini.');
        }

        $hasil = ['baru' => 0, 'diperbarui' => 0, 'gagal' => []];
        foreach ((array) ($json['data'] ?? []) as $i => $jawaban) {
            if (! is_array($jawaban)) {
                continue;
            }
            $jawaban = array_map(fn ($v) => is_array($v) ? implode(', ', $v) : (string) $v, $jawaban);
            [$p, $ket] = $layanan->simpan($layanan->normalisasi($jawaban), 'google_form');
            if ($p) {
                $hasil[$ket]++;
            } else {
                $nama = $jawaban['Nama Lengkap'] ?? $jawaban['Nama'] ?? ('jawaban ke-'.($i + 1));
                $hasil['gagal'][] = "$nama: $ket";
            }
        }

        $jumlah = count((array) ($json['data'] ?? []));
        $pesan = "Tarik Google Form selesai: $jumlah jawaban dibaca, {$hasil['baru']} pendaftar baru, {$hasil['diperbarui']} diperbarui"
            .($hasil['gagal'] ? ', '.count($hasil['gagal']).' dilewati.' : '.');
        Pengaturan::simpan(['gform_tarik_terakhir' => now()->toDateTimeString(), 'gform_tarik_hasil' => $pesan]);

        return back()->with('success', $pesan)->with('gagal_impor', array_slice($hasil['gagal'], 0, 30));
    }
}
