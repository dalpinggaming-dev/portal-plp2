<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Services\PendaftaranService;
use App\Services\SpreadsheetReader;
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

        if ($request->has('gsheet_sejak')) {
            $tgl = trim((string) $request->input('gsheet_sejak'));
            if ($tgl !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
                return back()->withErrors(['gsheet_sejak' => 'Format tanggal tidak valid.']);
            }
            Pengaturan::simpan(['gsheet_sejak' => $tgl !== '' ? $tgl : null]);

            return back()->with('success', $tgl !== ''
                ? 'Batas tanggal disimpan: hanya jawaban sejak '.\Illuminate\Support\Carbon::parse($tgl)->translatedFormat('d F Y').' yang akan ditarik.'
                : 'Batas tanggal dihapus: semua jawaban akan ditarik.');
        }

        if ($request->has('gsheet_url')) {
            $url = trim((string) $request->input('gsheet_url'));
            if ($url !== '' && ! self::idSheet($url)) {
                return back()->withErrors(['gsheet_url' => 'Link Google Sheets tidak dikenali. Salin link dari tombol Bagikan pada Spreadsheet jawaban (diawali https://docs.google.com/spreadsheets/d/...).'])->withInput();
            }
            Pengaturan::simpan(['gsheet_url' => $url]);

            return back()->with('success', $url === '' ? 'Link Google Sheets dihapus.' : 'Link Google Sheets disimpan. Klik "Tarik dari Google Form" untuk mengambil data.');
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

    /** Ambil ID spreadsheet (dan gid lembar) dari link Google Sheets. */
    public static function idSheet(string $url): ?array
    {
        if (! preg_match('#docs\.google\.com/spreadsheets/d/([A-Za-z0-9_-]{20,})#', $url, $m)) {
            return null;
        }
        preg_match('#[?&\#]gid=(\d+)#', $url, $g);

        return ['id' => $m[1], 'gid' => $g[1] ?? '0'];
    }

    public function tarik(PendaftaranService $layanan, SpreadsheetReader $pembaca)
    {
        @set_time_limit(120);
        $atur = Pengaturan::semua();
        if (trim((string) ($atur['gsheet_url'] ?? '')) !== '') {
            return $this->tarikSheet($atur['gsheet_url'], $layanan, $pembaca);
        }
        $url = trim((string) ($atur['gform_webapp_url'] ?? ''));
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

        $hasil = ['baru' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'gagal' => []];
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
            .($hasil['dilewati'] ? ", {$hasil['dilewati']} sudah diverifikasi/ditolak (tidak diubah)" : '')
            .($hasil['gagal'] ? ', '.count($hasil['gagal']).' tidak lengkap.' : '.');
        Pengaturan::simpan(['gform_tarik_terakhir' => now()->toDateTimeString(), 'gform_tarik_hasil' => $pesan]);

        return back()->with('success', $pesan)->with('gagal_impor', array_slice($hasil['gagal'], 0, 30));
    }

    /** Tarik jawaban dari Spreadsheet jawaban Form (CSV lewat docs.google.com). */
    private function tarikSheet(string $link, PendaftaranService $layanan, SpreadsheetReader $pembaca)
    {
        $id = self::idSheet($link);
        if (! $id) {
            return back()->with('warning', 'Link Google Sheets tidak dikenali. Perbarui di bagian "Sambungan Google Form".');
        }
        $csv = "https://docs.google.com/spreadsheets/d/{$id['id']}/export?format=csv&gid={$id['gid']}";

        try {
            $res = Http::timeout(90)->withHeaders(['Accept' => 'text/csv,*/*'])->get($csv);
        } catch (Throwable $e) {
            return back()->with('warning', 'Gagal mengambil Google Sheets: '.$e->getMessage());
        }

        $isi = $res->body();
        $jenis = strtolower((string) $res->header('Content-Type'));
        if (! $res->successful() || str_contains($jenis, 'text/html') || str_starts_with(ltrim($isi), '<')) {
            return back()->with('warning', 'Google Sheets tidak bisa dibaca (HTTP '.$res->status().'). Pastikan Spreadsheet jawaban dibagikan "Siapa saja yang memiliki link: Pelihat", lalu coba lagi.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'gsheet');
        file_put_contents($tmp, $isi);
        try {
            $semua = $pembaca->baca($tmp, 'csv');
        } catch (Throwable $e) {
            return back()->with('warning', 'Isi Google Sheets tidak bisa dibaca: '.$e->getMessage());
        } finally {
            @unlink($tmp);
        }

        $sejak = Pengaturan::semua()['gsheet_sejak'] ?? null;
        $dilewati = 0;
        if ($sejak && count($semua) > 1) {
            $judul = array_map(fn ($x) => trim((string) $x), $semua[0]);
            $kol = null;
            foreach ($judul as $j => $t) {
                if (preg_match('/^(timestamp|stempel waktu|cap waktu|waktu pengisian)$/i', $t)) {
                    $kol = $j;
                    break;
                }
            }
            if ($kol === null) {
                return back()->with('warning', 'Batas tanggal aktif, tetapi kolom Timestamp/Stempel waktu tidak ditemukan di Google Sheets. Kosongkan batas tanggal atau periksa Spreadsheet jawaban.');
            }
            $awal = \Illuminate\Support\Carbon::parse($sejak)->startOfDay();
            $saring = [$semua[0]];
            foreach (array_slice($semua, 1) as $baris) {
                $waktu = self::waktu((string) ($baris[$kol] ?? ''));
                if ($waktu && $waktu->lt($awal)) {
                    $dilewati++;
                    continue;
                }
                $saring[] = $baris;
            }
            $semua = $saring;
        }

        $h = $layanan->imporTabel($semua, 'google_form');
        if ($h['kurang']) {
            return back()->with('warning', 'Kolom wajib tidak ditemukan di Google Sheets: '.str_replace('nim', 'NIM/NPM', implode(', ', $h['kurang']))
                .'. Judul kolom yang terbaca: '.implode(' | ', $h['judul']).'.');
        }

        $jumlah = max(0, count($semua) - 1);
        $pesan = "Tarik Google Sheets selesai: $jumlah baris diproses, {$h['baru']} pendaftar baru, {$h['diperbarui']} diperbarui"
            .($h['dilewati'] ? ", {$h['dilewati']} sudah diverifikasi/ditolak (tidak diubah)" : '')
            .($h['gagal'] ? ', '.count($h['gagal']).' tidak lengkap' : '')
            .($dilewati ? ", $dilewati jawaban sebelum ".\Illuminate\Support\Carbon::parse($sejak)->format('d-m-Y').' dilewati' : '').'.';
        Pengaturan::simpan(['gform_tarik_terakhir' => now()->toDateTimeString(), 'gform_tarik_hasil' => $pesan]);

        return back()->with('success', $pesan)->with('gagal_impor', array_slice($h['gagal'], 0, 30));
    }

    /** Baca Timestamp Google Sheets (format Indonesia d/m/Y H:i:s, atau Y-m-d). */
    public static function waktu(string $t): ?\Illuminate\Support\Carbon
    {
        $t = trim($t);
        if ($t === '') {
            return null;
        }
        if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})(?:\s+(\d{1,2})[:.](\d{2})(?:[:.](\d{2}))?)?#', $t, $m)) {
            [$a, $b] = [(int) $m[1], (int) $m[2]];
            [$hari, $bulan] = $b > 12 ? [$b, $a] : [$a, $b]; // bawaan d/m/Y; bila bagian kedua > 12 berarti m/d/Y
            if (! checkdate($bulan, $hari, (int) $m[3])) {
                return null;
            }

            return \Illuminate\Support\Carbon::create((int) $m[3], $bulan, $hari, (int) ($m[4] ?? 0), (int) ($m[5] ?? 0), (int) ($m[6] ?? 0));
        }
        try {
            return \Illuminate\Support\Carbon::parse($t);
        } catch (\Throwable) {
            return null;
        }
    }
}
