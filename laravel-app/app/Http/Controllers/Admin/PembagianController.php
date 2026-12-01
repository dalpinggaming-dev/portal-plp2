<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peserta;
use App\Models\SekolahMitra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembagianController extends Controller
{
    public function index(Request $request)
    {
        $sekolah = SekolahMitra::with('dpls')->withCount('pesertas')->orderBy('jenjang')->orderBy('nama')->get();
        $rancangan = session('rancangan_pembagian');

        $data = [
            'sekolah' => $sekolah,
            'belum' => Peserta::where('status', 'terverifikasi')->whereNull('sekolah_mitra_id')->count(),
            'sudah' => Peserta::where('status', 'terverifikasi')->whereNotNull('sekolah_mitra_id')->count(),
            'tanpaJenjang' => $sekolah->whereNull('jenjang')->count(),
            'tanpaDpl' => $sekolah->filter(fn ($s) => $s->dpls->count() < 2)->count(),
            'rancangan' => null,
        ];

        if ($rancangan) {
            $peserta = Peserta::whereIn('id', array_keys($rancangan['tempat']))->get()->keyBy('id');
            $grup = [];
            foreach ($rancangan['tempat'] as $pid => $sid) {
                if ($p = $peserta->get($pid)) $grup[$sid][] = $p;
            }
            $tanpa = Peserta::whereIn('id', array_keys($rancangan['gagal']))->get()->keyBy('id');
            $data['rancangan'] = [
                'mode' => $rancangan['mode'],
                'grup' => $grup,
                'gagal' => collect($rancangan['gagal'])->map(fn ($alasan, $id) => ['peserta' => $tanpa->get($id), 'alasan' => $alasan])->filter(fn ($x) => $x['peserta']),
                'total' => count($rancangan['tempat']),
            ];
        }

        return view('admin.pembagian.index', $data);
    }

    /** Buat rancangan pembagian rata per jenjang (belum disimpan). */
    public function rancang(Request $request)
    {
        $mode = $request->validate(['mode' => ['required', 'in:belum,semua']])['mode'];

        $peserta = Peserta::where('status', 'terverifikasi')
            ->when($mode === 'belum', fn ($q) => $q->whereNull('sekolah_mitra_id'))
            ->get()->shuffle();

        $sekolah = SekolahMitra::whereNotNull('jenjang')->withCount('pesertas')->get();
        // Isi awal: mode "belum" menghitung peserta yang sudah ditempatkan; mode "semua" mulai dari nol.
        $isi = $sekolah->mapWithKeys(fn ($s) => [$s->id => $mode === 'belum' ? $s->pesertas_count : 0])->all();

        $tempat = [];
        $gagal = [];
        foreach ($peserta as $p) {
            $jenjang = SekolahMitra::jenjangUntukProdi($p->prodi);
            $calon = $sekolah->filter(fn ($s) => in_array($s->jenjang, $jenjang, true)
                && ($s->kuota == 0 || $isi[$s->id] < $s->kuota));

            if ($calon->isEmpty()) {
                $gagal[$p->id] = 'Tidak ada sekolah jenjang '.implode('/', $jenjang).' yang tersedia (atau kuota penuh).';
                continue;
            }
            // Rata: pilih sekolah dengan isi paling sedikit; bila sama, acak.
            $min = $calon->min(fn ($s) => $isi[$s->id]);
            $pilih = $calon->filter(fn ($s) => $isi[$s->id] === $min)->random();
            $tempat[$p->id] = $pilih->id;
            $isi[$pilih->id]++;
        }

        session(['rancangan_pembagian' => ['mode' => $mode, 'tempat' => $tempat, 'gagal' => $gagal]]);

        return redirect()->route('admin.pembagian.index')
            ->with('success', 'Rancangan dibuat untuk '.count($tempat).' peserta. Periksa dan ubah bila perlu, lalu klik "Simpan Pembagian".');
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'tempat' => ['required', 'array'],
            'tempat.*' => ['nullable', 'exists:sekolah_mitras,id'],
        ]);

        $n = 0;
        DB::transaction(function () use ($data, &$n) {
            foreach ($data['tempat'] as $pid => $sid) {
                $p = Peserta::where('status', 'terverifikasi')->find($pid);
                if (! $p || ! $sid) continue;
                if ((int) $p->sekolah_mitra_id !== (int) $sid) {
                    // Guru Pamong terikat sekolah; dikosongkan bila sekolah berubah.
                    $p->update(['sekolah_mitra_id' => $sid, 'guru_pamong_id' => null]);
                }
                $n++;
            }
        });

        session()->forget('rancangan_pembagian');

        return redirect()->route('admin.pembagian.index')->with('success', "Pembagian lokasi disimpan untuk $n peserta. DPL mengikuti sekolah masing-masing.");
    }

    public function batal()
    {
        session()->forget('rancangan_pembagian');

        return redirect()->route('admin.pembagian.index')->with('success', 'Rancangan dibatalkan. Tidak ada data yang diubah.');
    }
}
