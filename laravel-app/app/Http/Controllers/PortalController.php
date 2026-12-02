<?php

namespace App\Http\Controllers;

use App\Models\Pembimbing;
use App\Models\Pengaturan;
use App\Models\Peserta;
use App\Models\SekolahMitra;
use Illuminate\Http\Request;

/** Halaman depan publik (sebelum login): Portal PLP-II dengan data langsung dari sistem. */
class PortalController extends Controller
{
    public function index()
    {
        $atur = Pengaturan::semua();
        $baris = fn (?string $teks, int $kolom) => collect(preg_split('/\r?\n/', (string) $teks))
            ->map(fn ($l) => array_map('trim', explode('|', $l)))
            ->filter(fn ($b) => ($b[0] ?? '') !== '')
            ->map(fn ($b) => array_pad(array_slice($b, 0, $kolom), $kolom, ''))->values()->all();

        $sekolah = SekolahMitra::withCount(['pesertas' => fn ($q) => $q->where('status', 'terverifikasi')])
            ->orderByRaw("FIELD(jenjang, 'TK', 'SD', 'SMP', 'SMA', 'SMK') = 0, FIELD(jenjang, 'TK', 'SD', 'SMP', 'SMA', 'SMK')")->orderBy('nama')->get();

        // Publik: hanya nama, peran, sekolah (tanpa NIP/NIK/NPWP/HP)
        $pembimbing = [];
        foreach (SekolahMitra::with('dpls')->orderBy('nama')->get() as $s) {
            foreach ($s->dpls as $d) $pembimbing[] = [$d->nama, 'DPL', $s->nama];
        }
        foreach (Pembimbing::with('sekolahMitra')->where('peran', '!=', 'dpl')->whereNotNull('sekolah_mitra_id')
            ->orderByRaw("FIELD(peran, 'kepala_sekolah', 'wakasek', 'guru_pamong')")->orderBy('nama')->get() as $p) {
            $pembimbing[] = [$p->nama, Pembimbing::PERAN[$p->peran] ?? $p->peran, $p->sekolahMitra->nama];
        }

        $cfg = [
            'salam' => $atur['portal_salam'] ?: 'Selamat Datang, Mahasiswa PLP-II',
            'formDaftar' => $atur['portal_form_url'] ?: '#',
            'loginUrl' => route('login'),
            'cekUrl' => route('portal.cek'),
            'simplp' => $atur['portal_simplp_url'] ?: '',
            'alurUrl' => $atur['portal_alur_path'] && \Illuminate\Support\Facades\Storage::disk('local')->exists($atur['portal_alur_path'])
                ? route('portal.alur') : asset('img/alur-pendaftaran-plp2.jpg'),
            'jadwal' => $baris($atur['portal_jadwal'], 2),
            'pengumuman' => $baris($atur['portal_pengumuman'], 3),
            'dokumen' => collect($baris($atur['portal_dokumen'], 3))->map(fn ($d) => ['n' => $d[0], 'k' => $d[1], 'u' => $d[2] ?: '#'])->all(),
            'sekolah' => $sekolah->map(fn ($s) => [$s->nama, $s->jenjang ?? '-', $s->wilayah ?? '-', $s->pesertas_count.($s->kuota ? ' / '.$s->kuota : '')])->all(),
            'pembimbing' => $pembimbing,
        ];

        return view('portal.index', compact('cfg'));
    }

    /** Gambar alur pendaftaran yang diunggah admin. */
    public function alur()
    {
        $path = Pengaturan::semua()['portal_alur_path'];
        abort_unless($path && \Illuminate\Support\Facades\Storage::disk('local')->exists($path), 404);

        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($path), ['Cache-Control' => 'public, max-age=3600']);
    }

    /** Cek status pendaftaran berdasarkan NPM (nama disamarkan sebagian). */
    public function cek(Request $request)
    {
        $npm = preg_replace('/\s+/', '', (string) $request->input('npm'));
        if (strlen($npm) < 6) {
            return response()->json(['ditemukan' => false, 'pesan' => 'Masukkan NPM lengkap.']);
        }
        $p = Peserta::with('sekolahMitra.dpls')->where('nim', $npm)->first();
        if (! $p) {
            return response()->json(['ditemukan' => false, 'pesan' => 'NPM belum terdaftar. Pastikan Anda sudah mengisi Formulir Pendaftaran; data diproses UPT PPL secara berkala.']);
        }
        $kata = preg_split('/\s+/', trim($p->nama));
        $nama = $kata[0].(count($kata) > 1 ? ' '.implode(' ', array_map(fn ($k) => mb_substr($k, 0, 1).'.', array_slice($kata, 1))) : '');

        return response()->json([
            'ditemukan' => true,
            'nama' => $nama,
            'status' => Peserta::STATUS[$p->status] ?? $p->status,
            'sekolah' => $p->status === 'terverifikasi' ? $p->sekolahMitra?->nama : null,
            'dpl' => $p->status === 'terverifikasi' ? $p->sekolahMitra?->dpls->pluck('nama')->join(' & ') : null,
            'catatan' => $p->status === 'ditolak' ? $p->catatan : null,
        ]);
    }
}
