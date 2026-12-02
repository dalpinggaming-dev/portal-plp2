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
    /** Beranda (halaman utama) bergaya modern dengan statistik otomatis. */
    public function beranda()
    {
        $atur = Pengaturan::semua();
        $baris = fn (?string $teks, int $kolom) => collect(preg_split('/\r?\n/', (string) $teks))
            ->map(fn ($l) => array_map('trim', explode('|', $l)))
            ->filter(fn ($b) => ($b[0] ?? '') !== '')
            ->map(fn ($b) => array_pad(array_slice($b, 0, $kolom), $kolom, ''))->values()->all();
        $pengumuman = $baris($atur['portal_pengumuman'], 3);

        $galeri = [];
        foreach (json_decode($atur['portal_galeri'] ?: '[]', true) ?: [] as $i => $g) {
            $galeri[] = ['url' => route('portal.galeri', $i), 'judul' => $g['judul'] ?? 'Kegiatan PLP-II'];
        }
        $berkas = array_filter(glob(public_path('img/portal/galeri/*')) ?: [], fn ($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f));
        sort($berkas);
        foreach ($berkas as $f) {
            $nama = pathinfo($f, PATHINFO_FILENAME);
            $galeri[] = ['url' => asset('img/portal/galeri/'.basename($f)), 'judul' => ucfirst(str_replace('-', ' ', preg_replace('/^\d+-/', '', $nama)))];
        }

        $wa = $atur['portal_wa'];
        $waLink = preg_replace('/\D+/', '', (string) $wa);
        if (str_starts_with($waLink, '0')) $waLink = '62'.substr($waLink, 1);
        $laman = $atur['portal_laman'];

        $ikon = [
            'pendaftaran' => '<path d="M9 4h6v3H9z"/><path d="M7 6H5v15h14V6h-2"/><path d="M9 13h6M9 17h4"/>',
            'jadwal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'sekolah' => '<path d="M3 21h18M5 21V10l7-5 7 5v11"/><path d="M9 21v-6h6v6"/>',
            'pembimbing' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14a5 5 0 0 1 6 5"/>',
            'unduhan' => '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M4 19h16"/>',
            'sertifikat' => '<rect x="3" y="4" width="18" height="12" rx="2"/><circle cx="12" cy="17" r="3"/><path d="M10 19.5V22l2-1 2 1v-2.5M7 8h10M7 11h6"/>',
            'pengumuman' => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21h4"/>',
        ];
        $judulMenu = ['pendaftaran' => 'Pendaftaran PLP-II', 'jadwal' => 'Jadwal Kegiatan', 'sekolah' => 'Sekolah Mitra',
            'pembimbing' => 'Dosen & Guru Pamong', 'unduhan' => 'Unduhan Dokumen', 'sertifikat' => 'Sertifikat PLP-II', 'pengumuman' => 'Pengumuman'];

        $data = [
            'semester' => 'SEMESTER '.strtoupper($atur['semester']).' · TAHUN AKADEMIK '.$atur['tahun_akademik'],
            'form' => $atur['portal_form_url'] ?: '#',
            'statistik' => [
                ['angka' => Peserta::count(), 'label' => 'Pendaftar PLP-II'],
                ['angka' => Peserta::where('status', 'terverifikasi')->count(), 'label' => 'Peserta terverifikasi'],
                ['angka' => SekolahMitra::count(), 'label' => 'Sekolah mitra'],
                ['angka' => Pembimbing::where('peran', 'dpl')->count(), 'label' => 'Dosen pembimbing (DPL)'],
            ],
            'layanan' => collect($judulMenu)->map(fn ($t, $id) => ['id' => $id, 'judul' => $t, 'ikon' => $ikon[$id]])->values()->all(),
            'alur' => [
                ['Unduh berkas pendukung', 'Buka laman UPT PPL, menu Berkas Pendukung: Surat Rekomendasi, Surat Pernyataan, Persyaratan, dan Biodata sesuai program studi.'],
                ['Isi formulir online', 'Klik Form Pendaftaran Mahasiswa, masuk dengan akun Google, lalu isi data diri lengkap sesuai KTM/KRS.'],
                ['Unggah 4 berkas (wajib)', 'KRS, KHS, pas foto 3×4 latar merah berjas almamater, dan Surat Rekomendasi Koordinator Program Studi.'],
                ['Gabung grup WhatsApp', 'Bergabung ke grup Peserta dan Panitia PLP-II untuk informasi pembekalan, penempatan, dan jadwal.'],
                ['Lapor ke TU program studi', 'Serahkan berkas fisik ke TU program studi masing-masing sesuai daftar pada infografis.'],
                ['Pantau pengumuman', 'Ikuti informasi pembekalan dan penempatan sekolah mitra melalui portal ini dan grup WhatsApp.'],
            ],
            'pengumuman' => array_slice($pengumuman, 0, 3),
            'jumlahPengumuman' => count($pengumuman),
            'jadwal' => $baris($atur['portal_jadwal'], 2),
            'galeri' => $galeri,
            'wa' => $wa, 'waLink' => $waLink,
            'email' => $atur['portal_email'],
            'laman' => $laman, 'lamanUrl' => $laman ? (str_starts_with($laman, 'http') ? $laman : 'https://'.$laman) : null,
        ];

        return view('portal.beranda', compact('data'));
    }

    /** Foto galeri yang diunggah admin. */
    public function galeri(int $i)
    {
        $daftar = json_decode(Pengaturan::semua()['portal_galeri'] ?: '[]', true) ?: [];
        $path = $daftar[$i]['path'] ?? null;
        abort_unless($path && \Illuminate\Support\Facades\Storage::disk('local')->exists($path), 404);

        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($path), ['Cache-Control' => 'public, max-age=86400']);
    }

    /** Menu layanan bergaya lingkaran. */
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
