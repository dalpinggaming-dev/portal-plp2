<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\SekolahMitra;
use App\Support\FormatPlp;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DokumenController extends Controller
{
    public const JENIS = [
        'matriks' => 'Matriks Pembagian Lokasi',
        'hadir' => 'Daftar Hadir Mahasiswa',
        'foto' => 'Daftar Peserta + Pas Foto',
        'jurnal' => 'Jurnal Kunjungan DPL',
    ];

    public function index(Request $request)
    {
        $jenis = array_key_exists($request->input('jenis'), self::JENIS) ? $request->input('jenis') : 'matriks';
        $atur = Pengaturan::semua();

        $sekolah = SekolahMitra::with(['dpls', 'pesertas' => fn ($q) => $q->where('status', 'terverifikasi')->orderBy('prodi')->orderBy('nama')])
            ->when($request->filled('sekolah'), fn ($q) => $q->where('id', $request->sekolah))
            ->orderByRaw("FIELD(jenjang, 'TK', 'SD', 'SMP', 'SMA', 'SMK') = 0, FIELD(jenjang, 'TK', 'SD', 'SMP', 'SMA', 'SMK')")
            ->orderBy('nama')->get();
        if ($jenis !== 'matriks' && ! $request->filled('sekolah')) {
            $sekolah = $sekolah->filter(fn ($s) => $s->pesertas->isNotEmpty())->values();
        }

        // Daftar hadir: rentang tanggal dibagi per bulan, tanpa hari libur mingguan
        $bulanHadir = [];
        if ($jenis === 'hadir') {
            // Periode pelaksanaan diingat (tersimpan di pengaturan) agar tidak perlu diisi ulang
            if ($request->filled('mulai') && $request->filled('selesai')) {
                Pengaturan::simpan([
                    'hadir_mulai' => $request->input('mulai'),
                    'hadir_selesai' => $request->input('selesai'),
                    'hadir_libur' => implode(',', array_map('intval', (array) $request->input('libur', []))),
                ]);
                $atur = Pengaturan::semua();
            }
            $mulai = Carbon::parse($atur['hadir_mulai'] ?: now()->startOfMonth()->toDateString());
            $selesai = Carbon::parse($atur['hadir_selesai'] ?: now()->endOfMonth()->toDateString());
            if ($selesai->lt($mulai)) [$mulai, $selesai] = [$selesai, $mulai];
            if ($mulai->diffInDays($selesai) > 186) $selesai = $mulai->copy()->addDays(186);
            $libur = $atur['hadir_libur'] === '' || $atur['hadir_libur'] === null ? [] : array_map('intval', explode(',', $atur['hadir_libur']));  // 0 = Minggu, 6 = Sabtu
            foreach (CarbonPeriod::create($mulai, $selesai) as $hari) {
                if (in_array($hari->dayOfWeek, $libur, true)) continue;
                $bulanHadir[$hari->format('Y-m')][] = $hari->day;
            }
        }

        // Matriks: kolom prodi (singkatan) yang benar-benar ada
        $kolomProdi = [];
        if ($jenis === 'matriks') {
            $kolomProdi = $sekolah->flatMap(fn ($s) => $s->pesertas->map(fn ($p) => FormatPlp::prodi($p->prodi)))
                ->filter()->unique()->sort()->values()->all();
        }

        $logo = null;
        if ($atur['logo_path'] && Storage::disk('local')->exists($atur['logo_path'])) {
            $logo = 'data:'.Storage::disk('local')->mimeType($atur['logo_path']).';base64,'.base64_encode(Storage::disk('local')->get($atur['logo_path']));
        }

        return view('admin.dokumen.index', [
            'jenis' => $jenis,
            'sekolah' => $sekolah,
            'semuaSekolah' => SekolahMitra::orderBy('nama')->get(['id', 'nama']),
            'atur' => $atur,
            'logo' => $logo,
            'bulanHadir' => $bulanHadir,
            'kolomProdi' => $kolomProdi,
            'hadirMulai' => isset($mulai) ? $mulai->toDateString() : null,
            'hadirSelesai' => isset($selesai) ? $selesai->toDateString() : null,
            'hadirLibur' => $libur ?? [0],
            'tahunKegiatan' => $atur['tahun_kegiatan'] ?: date('Y', strtotime($atur['tanggal_dokumen'] ?: 'now')),
        ]);
    }
}
