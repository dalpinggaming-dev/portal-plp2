<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\Peserta;
use App\Models\SekolahMitra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
            'filter' => in_array($request->input('f'), ['belum', 'sudah', 'semua'], true) ? $request->input('f') : 'belum',
        ];
        $q = trim((string) $request->input('q'));
        $data['daftar'] = Peserta::with('sekolahMitra')->where('status', 'terverifikasi')
            ->when($data['filter'] === 'belum', fn ($w) => $w->whereNull('sekolah_mitra_id'))
            ->when($data['filter'] === 'sudah', fn ($w) => $w->whereNotNull('sekolah_mitra_id'))
            ->when($request->filled('prodi'), fn ($w) => $w->where('prodi', $request->prodi))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama', 'like', "%$q%")->orWhere('nim', 'like', "%$q%")))
            ->orderBy('prodi')->orderBy('nama')->get();
        $data['daftarProdi'] = Peserta::where('status', 'terverifikasi')->whereNotNull('prodi')->distinct()->orderBy('prodi')->pluck('prodi');
        $data['stafSekolah'] = \App\Models\Pembimbing::whereIn('peran', \App\Models\Pembimbing::PERAN_PEMBIMBING_SEKOLAH)
            ->withCount('bimbingan')->orderByRaw("FIELD(peran, 'guru_pamong', 'wakasek', 'kepala_sekolah')")->orderBy('nama')->get()->groupBy('sekolah_mitra_id');
        $data['anggota'] = Peserta::with('guruPamong')->where('status', 'terverifikasi')->whereNotNull('sekolah_mitra_id')
            ->orderBy('nama')->get()->groupBy('sekolah_mitra_id');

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

    /** Penempatan manual: peserta yang dicentang ditempatkan/dipindah ke satu sekolah. */
    public function tempatkan(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pesertas,id'],
            'sekolah_mitra_id' => ['required', 'exists:sekolah_mitras,id'],
        ], ['ids.required' => 'Centang minimal satu mahasiswa.', 'sekolah_mitra_id.required' => 'Pilih sekolah tujuan.']);

        $sekolah = SekolahMitra::withCount('pesertas')->findOrFail($data['sekolah_mitra_id']);
        $peserta = Peserta::whereIn('id', $data['ids'])->where('status', 'terverifikasi')->get();
        $masuk = $peserta->filter(fn ($p) => (int) $p->sekolah_mitra_id !== $sekolah->id);

        if ($sekolah->kuota > 0 && $sekolah->pesertas_count + $masuk->count() > $sekolah->kuota) {
            $sisa = max(0, $sekolah->kuota - $sekolah->pesertas_count);
            return back()->withErrors(['sekolah_mitra_id' => "Kuota {$sekolah->nama} tidak cukup: sisa $sisa, dipilih {$masuk->count()}."])->withInput();
        }

        $tidakCocok = $sekolah->jenjang
            ? $masuk->filter(fn ($p) => ! in_array($sekolah->jenjang, SekolahMitra::jenjangUntukProdi($p->prodi), true))
            : collect();
        if ($tidakCocok->isNotEmpty() && ! $request->boolean('abaikan_jenjang')) {
            return back()->withErrors(['sekolah_mitra_id' => 'Jenjang tidak sesuai prodi untuk: '.$tidakCocok->pluck('nama')->join(', ')
                ." (sekolah {$sekolah->jenjang}). Centang \"Abaikan kecocokan jenjang\" bila memang disengaja."])->withInput();
        }

        $pindah = $masuk->filter(fn ($p) => $p->sekolah_mitra_id)->count();
        foreach ($masuk as $p) {
            $p->update(['sekolah_mitra_id' => $sekolah->id, 'guru_pamong_id' => null]);
        }

        return back()->with('success', "{$masuk->count()} mahasiswa ditempatkan di {$sekolah->nama}"
            .($pindah ? " ($pindah di antaranya dipindah dari sekolah lama)" : '').'.');
    }

    /** Pasang Guru Pamong (atau Wakasek/Kepsek) untuk beberapa mahasiswa satu sekolah sekaligus. */
    public function pasangPamong(Request $request)
    {
        $data = $request->validate([
            'sekolah_id' => ['required', 'exists:sekolah_mitras,id'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pesertas,id'],
            'pembimbing_id' => ['nullable', 'exists:pembimbings,id'],
        ], ['ids.required' => 'Centang minimal satu mahasiswa.']);

        $pamong = $data['pembimbing_id'] ? \App\Models\Pembimbing::find($data['pembimbing_id']) : null;
        if ($pamong && (! in_array($pamong->peran, \App\Models\Pembimbing::PERAN_PEMBIMBING_SEKOLAH, true) || (int) $pamong->sekolah_mitra_id !== (int) $data['sekolah_id'])) {
            return back()->withErrors(['pembimbing_id' => "{$pamong->nama} bukan pembimbing dari sekolah ini."])->withInput();
        }

        $n = Peserta::whereIn('id', $data['ids'])->where('sekolah_mitra_id', $data['sekolah_id'])
            ->update(['guru_pamong_id' => $pamong?->id]);

        return back()->withInput(['buka' => $data['sekolah_id']])
            ->with('success', $pamong ? "$n mahasiswa dipasangkan dengan {$pamong->nama}." : "Guru Pamong $n mahasiswa dikosongkan.");
    }

    public function keluarkan(Peserta $peserta)
    {
        $nama = $peserta->sekolahMitra?->nama;
        $peserta->update(['sekolah_mitra_id' => null, 'guru_pamong_id' => null]);

        return back()->with('success', "{$peserta->nama} dikeluarkan dari {$nama}.");
    }

    /** Halaman cetak rekap pembagian lokasi per sekolah (format UPT-PPL), siap Ctrl+P / Simpan PDF. */
    public function cetak(Request $request)
    {
        $sekolah = SekolahMitra::with(['dpls', 'pesertas' => fn ($q) => $q->where('status', 'terverifikasi')->orderBy('prodi')->orderBy('nama')])
            ->when($request->filled('sekolah'), fn ($q) => $q->where('id', $request->sekolah))
            ->orderBy('jenjang')->orderBy('nama')->get()
            ->filter(fn ($s) => $s->pesertas->isNotEmpty() || $request->filled('sekolah'));

        $atur = Pengaturan::semua();
        $logo = null;
        if ($atur['logo_path'] && Storage::disk('local')->exists($atur['logo_path'])) {
            $logo = 'data:'.Storage::disk('local')->mimeType($atur['logo_path']).';base64,'.base64_encode(Storage::disk('local')->get($atur['logo_path']));
        }

        return view('admin.pembagian.cetak', [
            'sekolah' => $sekolah,
            'atur' => $atur,
            'logo' => $logo,
            'semuaSekolah' => SekolahMitra::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function simpanPengaturan(Request $request)
    {
        $data = $request->validate([
            'semester' => ['required', 'in:Ganjil,Genap'],
            'tahun_akademik' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'kop_1' => ['nullable', 'string', 'max:150'],
            'kop_2' => ['nullable', 'string', 'max:150'],
            'kop_3' => ['nullable', 'string', 'max:150'],
            'kop_alamat' => ['nullable', 'string', 'max:255'],
            'kota' => ['required', 'string', 'max:60'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'jabatan_ttd' => ['required', 'string', 'max:100'],
            'nama_ttd' => ['nullable', 'string', 'max:150'],
            'nip_ttd' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'kop_panitia' => ['nullable', 'string', 'max:150'],
            'tahun_kegiatan' => ['nullable', 'digits:4'],
            'ketua_jabatan' => ['nullable', 'string', 'max:60'],
            'ketua_nama' => ['nullable', 'string', 'max:150'],
            'ketua_nip' => ['nullable', 'string', 'max:30'],
            'sekretaris_jabatan' => ['nullable', 'string', 'max:60'],
            'sekretaris_nama' => ['nullable', 'string', 'max:150'],
            'sekretaris_nip' => ['nullable', 'string', 'max:30'],
            'jurnal_baris' => ['nullable', 'integer', 'min:5', 'max:30'],
        ], ['tahun_akademik.regex' => 'Tahun akademik ditulis seperti 2026/2027.']);

        if ($request->hasFile('logo')) {
            $lama = Pengaturan::semua()['logo_path'];
            if ($lama) Storage::disk('local')->delete($lama);
            $data['logo_path'] = $request->file('logo')->store('pengaturan', 'local');
        }
        unset($data['logo']);
        Pengaturan::simpan($data);

        return back()->with('success', 'Pengaturan dokumen disimpan.');
    }
}
