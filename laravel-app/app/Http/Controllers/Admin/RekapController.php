<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembimbing;
use App\Models\Pengaturan;
use App\Models\Peserta;
use App\Models\SekolahMitra;
use App\Support\FormatPlp;
use App\Support\XlsxWriter;
use Illuminate\Http\Request;

class RekapController extends Controller
{
    /** Rekapan biodata (format file rekapan UPT): mahasiswa, DPL, Kepsek/Wakasek/GP, dan satu lembar per sekolah. */
    public function biodata(Request $request)
    {
        $atur = Pengaturan::semua();
        $periode = 'SEMESTER '.strtoupper($atur['semester']).' TAHUN AKADEMIK '.$atur['tahun_akademik'];
        $fkip = 'FAKULTAS KEGURUAN DAN ILMU PENDIDIKAN';
        $plp = 'PRAKTEK PENGENALAN LAPANG II (PLP II) '.$fkip;
        $romawi = fn ($s) => explode(' (', FormatPlp::semester($s))[0];
        $peranUrut = ['kepala_sekolah' => 1, 'wakasek' => 2, 'guru_pamong' => 3];

        $sekolah = SekolahMitra::with(['dpls', 'pesertas' => fn ($q) => $q->where('status', 'terverifikasi')])
            ->orderByRaw("FIELD(jenjang, 'TK', 'SD', 'SMP', 'SMA', 'SMK') = 0, FIELD(jenjang, 'TK', 'SD', 'SMP', 'SMA', 'SMK')")->orderBy('nama')->get();
        $staf = Pembimbing::withCount('bimbingan')->with(['sekolahMitra', 'bimbingan' => fn ($q) => $q->orderBy('nama')])->where('peran', '!=', 'dpl')->get();

        // ---------- 1. FORM REKAPAN (mahasiswa) ----------
        $lampiran = function (?array $form, string $pola) {
            foreach ($form ?? [] as $k => $v) if (preg_match($pola, mb_strtolower($k))) return $v;
            return '';
        };
        $mhs = Peserta::with('sekolahMitra')
            ->when($request->input('mahasiswa') === 'terverifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
            ->orderBy('prodi')->orderBy('nama')->get();
        $barisMhs = [];
        foreach ($mhs as $i => $p) {
            $barisMhs[] = [
                $i + 1, $p->nim, $p->nama, ['Laki-laki' => 'L', 'Perempuan' => 'P'][$p->jenis_kelamin] ?? '', FormatPlp::prodi($p->prodi),
                $p->ipk ? FormatPlp::ipk($p->ipk) : '', $romawi($p->semester), $p->alamat, $p->no_hp, $p->email,
                $lampiran($p->data_form, '/status mahasiswa/'), $lampiran($p->data_form, '/(pas )?foto/'),
                $lampiran($p->data_form, '/\bkrs\b/'), $lampiran($p->data_form, '/(khs|transkrip)/'), $lampiran($p->data_form, '/rekomendasi/'),
                $p->sekolah_pilihan, $p->sekolahMitra->nama ?? '', Peserta::STATUS[$p->status] ?? $p->status,
            ];
        }

        // ---------- 2. DPL ----------
        $barisDpl = [];
        $no = 0;
        $dplTerpasang = [];
        foreach ($sekolah as $s) {
            foreach ($s->dpls as $d) {
                $barisDpl[] = [++$no, $d->nama, $d->nip, strtoupper($s->nama), $d->no_hp, $s->pesertas->count().' Mahasiswa'];
                $dplTerpasang[$d->id] = true;
            }
        }
        foreach (Pembimbing::where('peran', 'dpl')->orderBy('nama')->get() as $d) {
            if (! isset($dplTerpasang[$d->id])) $barisDpl[] = [++$no, $d->nama, $d->nip, '(belum ditetapkan)', $d->no_hp, ''];
        }

        // ---------- 3. KEPSEK, WAKASEK & GP ----------
        $barisStaf = function ($daftar, $totalSekolah) use ($peranUrut) {
            $hasil = [];
            foreach ($daftar->sortBy(fn ($p) => [$p->sekolahMitra->nama ?? 'zzz', $peranUrut[$p->peran] ?? 9, $p->nama])->values() as $i => $p) {
                $jumlah = match ($p->peran) {
                    'kepala_sekolah' => ($totalSekolah[$p->sekolah_mitra_id] ?? 0).' Mahasiswa',
                    default => $p->bimbingan_count ? $p->bimbingan_count.' Mahasiswa' : ($p->peran === 'wakasek' ? 'Tidak Membimbing' : '0 Mahasiswa'),
                };
                $nama = $p->bimbingan->map(fn ($m, $k) => ($k + 1).'. '.$m->nama.' ('.$m->nim.')')->join("\n");
                $hasil[] = [$i + 1, $p->nama, $p->nip, $p->pangkat_gol, $p->nik, $p->npwp, Pembimbing::PERAN[$p->peran] ?? $p->peran,
                    strtoupper($p->sekolahMitra->nama ?? '(belum ditetapkan)'), $jumlah, $nama];
            }
            return $hasil;
        };
        $totalSekolah = $sekolah->mapWithKeys(fn ($s) => [$s->id => $s->pesertas->count()])->all();
        $kepalaStaf = ['No', 'Nama Lengkap Serta Gelar', 'NIP', 'PANGKAT/GOL', 'NIK', 'NPWP', 'Kepsek, Wakasek, dan Guru Pamong', 'Lokasi Sekolah Praktik', 'Jumlah Mahasiswa Bimbingan', 'Nama Mahasiswa Bimbingan'];
        $lebarStaf = [5, 36, 22, 26, 20, 20, 22, 36, 18, 44];

        $lembar = [
            ['nama' => 'FORM REKAPAN', 'judul' => ['DAFTAR MAHASISWA PRAKTEK PENGENALAN LAPANG II (PLP II)', $fkip, 'UNIVERSITAS KHAIRUN', $periode],
                'kepala' => ['No', 'NPM', 'Nama Lengkap', 'L/P', 'Prodi', 'IPK', 'Semester', 'Alamat Mahasiswa', 'Nomor Kontak', 'Email',
                    'Status Mahasiswa', 'Pas Foto', 'Bukti KRS', 'Bukti KHS / Transkrip Nilai', 'Surat Rekomendasi KAPRODI',
                    'Sekolah Praktik yang diinginkan', 'Sekolah Penempatan', 'Status Verifikasi'],
                'baris' => $barisMhs, 'lebar' => [5, 15, 30, 5, 16, 6, 9, 24, 15, 28, 14, 22, 22, 22, 22, 30, 32, 18]],
            ['nama' => 'DPL PPL II', 'judul' => ['DAFTAR DOSEN PEMBIMBING LAPANGAN (DPL)', $plp, 'UNIVERSITAS KHAIRUN', $periode],
                'kepala' => ['NO', 'NAMA', 'NIP', 'SEKOLAH OBSERVASI', 'NOMOR HP', 'JUMLAH MAHASISWA'],
                'baris' => $barisDpl, 'lebar' => [5, 38, 22, 38, 16, 18]],
            ['nama' => 'KEPSEK WAKASEK & GP', 'judul' => ['DAFTAR KEPSEK, WAKASEK KURIKULUM DAN GURU PAMONG', $plp, 'UNIVERSITAS KHAIRUN', $periode],
                'kepala' => $kepalaStaf, 'baris' => $barisStaf($staf, $totalSekolah), 'lebar' => $lebarStaf],
        ];

        // ---------- 4. Satu lembar per sekolah ----------
        foreach ($sekolah as $s) {
            $isi = $staf->where('sekolah_mitra_id', $s->id);
            if ($isi->isEmpty() && $s->pesertas->isEmpty()) continue;
            $lembar[] = ['nama' => strtoupper($s->nama), 'judul' => ['DAFTAR KEPSEK, WAKASEK KURIKULUM DAN GURU PAMONG', $plp, 'UNIVERSITAS KHAIRUN', $periode, strtoupper($s->nama).' — DPL: '.($s->dpls->pluck('nama')->join(' & ') ?: '-')],
                'kepala' => $kepalaStaf, 'baris' => $barisStaf($isi, $totalSekolah), 'lebar' => $lebarStaf];
        }

        $nama = 'REKAPAN DAFTAR PESERTA - DPL dan GP PLP II SEMESTER '.strtoupper($atur['semester']).' '.str_replace('/', '-', $atur['tahun_akademik']).'.xlsx';

        return response(XlsxWriter::buatBanyak($lembar), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
        ]);
    }
}
