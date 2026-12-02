<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembimbing;
use App\Models\SekolahMitra;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PembimbingController extends Controller
{
    private function aturan(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'nip' => ['nullable', 'string', 'max:30'],
            'peran' => ['required', Rule::in(array_keys(Pembimbing::PERAN))],
            'sekolah_mitra_id' => ['nullable', 'exists:sekolah_mitras,id'],
            'no_hp' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function index(\Illuminate\Http\Request $request)
    {
        $cari = trim((string) $request->input('q'));
        return view('admin.pembimbing.index', [
            'daftar' => Pembimbing::with(['sekolahMitra', 'sekolahDpl'])
                ->when(in_array($request->peran, array_keys(Pembimbing::PERAN), true), fn ($q) => $q->where('peran', $request->peran))
                ->when($request->filled('sekolah'), fn ($q) => $q->where(fn ($x) => $x->where('sekolah_mitra_id', $request->sekolah)
                    ->orWhereHas('sekolahDpl', fn ($y) => $y->where('sekolah_mitras.id', $request->sekolah))))
                ->when($cari !== '', fn ($q) => $q->where(fn ($x) => $x->where('nama', 'like', "%$cari%")->orWhere('nip', 'like', "%$cari%")))
                ->orderBy('peran')->orderBy('nama')->get(),
            'sekolah' => SekolahMitra::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Pembimbing::create($request->validate($this->aturan()));
        return back()->with('success', 'Pembimbing ditambahkan.');
    }

    public function update(Request $request, Pembimbing $pembimbing)
    {
        $pembimbing->update($request->validate($this->aturan()));
        return back()->with('success', 'Pembimbing diperbarui.');
    }

    public function destroy(Pembimbing $pembimbing)
    {
        if ($pembimbing->sertifikat?->path) \Illuminate\Support\Facades\Storage::disk('local')->delete($pembimbing->sertifikat->path);
        $pembimbing->delete();
        return back()->with('success', 'Pembimbing dihapus.');
    }

    private const JUDUL = ['Nama', 'NIP/NIDN', 'Peran', 'Sekolah', 'HP'];

    public function template()
    {
        $isi = \App\Support\XlsxWriter::buat([
            self::JUDUL,
            ['Dr. Contoh Dosen, S.Pd., M.Pd', '197901012005011001', 'DPL', 'SD NEGERI 1 KOTA TERNATE', '081234567890'],
            ['Contoh Guru, S.Pd', '198502022010012002', 'Guru Pamong', 'SD NEGERI 1 KOTA TERNATE', '082345678901'],
        ], 'Pembimbing', [38, 22, 16, 38, 18]);

        return response($isi, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template-Impor-DPL-Guru-Pamong.xlsx"',
        ]);
    }

    public function ekspor(\Illuminate\Http\Request $request)
    {
        $daftar = Pembimbing::with(['sekolahMitra', 'sekolahDpl'])
            ->when(in_array($request->peran, array_keys(Pembimbing::PERAN), true), fn ($q) => $q->where('peran', $request->peran))
            ->orderBy('peran')->orderBy('nama')->get();

        $baris = [array_merge(self::JUDUL, ['Sekolah DPL (semua)'])];
        foreach ($daftar as $p) {
            $baris[] = [
                $p->nama, $p->nip, $p->peran === 'dpl' ? 'DPL' : 'Guru Pamong',
                $p->sekolahMitra->nama ?? ($p->peran === 'dpl' ? $p->sekolahDpl->first()?->nama : ''),
                $p->no_hp, $p->peran === 'dpl' ? $p->sekolahDpl->pluck('nama')->join('; ') : '',
            ];
        }

        return response(\App\Support\XlsxWriter::buat($baris, 'Pembimbing', [38, 22, 16, 38, 18, 50]), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="DPL-Guru-Pamong-'.date('Y-m-d').'.xlsx"',
        ]);
    }

    public function impor(\Illuminate\Http\Request $request, \App\Services\SpreadsheetReader $pembaca)
    {
        $request->validate(['berkas_impor' => ['required', 'file', 'max:10240']], ['berkas_impor.required' => 'Pilih file Excel (.xlsx) atau CSV.']);
        $file = $request->file('berkas_impor');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->withErrors(['berkas_impor' => 'Gunakan file Excel (.xlsx) atau CSV. Unduh template bila perlu.']);
        }
        try {
            $semua = $pembaca->baca($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->withErrors(['berkas_impor' => $e->getMessage()]);
        }
        if (count($semua) < 2) return back()->withErrors(['berkas_impor' => 'File kosong.']);

        // Kenali kolom dari judulnya
        $judul = array_map(fn ($h) => mb_strtolower(trim((string) $h)), array_shift($semua));
        $idx = [];
        foreach ($judul as $i => $h) {
            if (! isset($idx['nama']) && preg_match('/^nama/', $h)) $idx['nama'] = $i;
            elseif (! isset($idx['nip']) && preg_match('/(nip|nidn|nuptk)/', $h)) $idx['nip'] = $i;
            elseif (! isset($idx['peran']) && preg_match('/(peran|jabatan|status|jenis)/', $h)) $idx['peran'] = $i;
            elseif (! isset($idx['sekolah']) && preg_match('/^sekolah($|\s|\/|\()|nama sekolah|satuan pendidikan|lokasi/', $h)) $idx['sekolah'] = $i;
            elseif (! isset($idx['hp']) && preg_match('/(hp|wa|whatsapp|telepon|telp|kontak)/', $h)) $idx['hp'] = $i;
        }
        if (! isset($idx['nama'], $idx['peran'])) {
            return back()->withErrors(['berkas_impor' => 'Kolom wajib "Nama" dan "Peran" tidak ditemukan. Judul terbaca: '.implode(' | ', array_filter($judul)).'. Gunakan template.']);
        }

        $norm = fn ($s) => trim(preg_replace('/\s+/', ' ', mb_strtolower((string) $s)));
        $sekolah = SekolahMitra::with('dpls')->get();
        $cariSekolah = function ($nama) use ($sekolah, $norm) {
            $n = $norm($nama);
            if ($n === '') return null;
            return $sekolah->first(fn ($s) => $norm($s->nama) === $n)
                ?? (($c = $sekolah->filter(fn ($s) => str_contains($norm($s->nama), $n) || str_contains($n, $norm($s->nama))))->count() === 1 ? $c->first() : null);
        };

        $baru = $diperbarui = $dplDipasang = 0;
        $catatan = [];
        foreach ($semua as $no => $r) {
            $ambil = fn ($k) => isset($idx[$k]) ? trim((string) ($r[$idx[$k]] ?? '')) : '';
            $nama = $ambil('nama');
            if ($nama === '') continue;
            $pr = mb_strtolower($ambil('peran'));
            $peran = str_contains($pr, 'pamong') || str_contains($pr, 'guru') ? 'guru_pamong'
                : (str_contains($pr, 'dpl') || str_contains($pr, 'dosen') ? 'dpl' : null);
            $baris = $no + 2;
            if (! $peran) { $catatan[] = "Baris $baris ($nama): peran \"{$ambil('peran')}\" tidak dikenali (isi DPL atau Guru Pamong)."; continue; }

            $sk = $cariSekolah($ambil('sekolah'));
            if ($ambil('sekolah') !== '' && ! $sk) $catatan[] = "Baris $baris ($nama): sekolah \"{$ambil('sekolah')}\" tidak ditemukan di Sekolah Mitra.";

            $nip = preg_replace('/\s+/', '', $ambil('nip'));
            $p = $nip !== '' ? Pembimbing::where('nip', $nip)->first() : null;
            $p ??= Pembimbing::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->where('peran', $peran)->first();

            $isi = ['nama' => $nama, 'peran' => $peran, 'nip' => $nip ?: ($p->nip ?? null), 'no_hp' => $ambil('hp') ?: ($p->no_hp ?? null)];
            if ($peran === 'guru_pamong') $isi['sekolah_mitra_id'] = $sk->id ?? ($p->sekolah_mitra_id ?? null);
            if ($p) {
                $p->update($isi);
                $diperbarui++;
            } else {
                $p = Pembimbing::create($isi);
                $baru++;
            }

            if ($peran === 'dpl' && $sk && ! $sk->dpls->contains('id', $p->id)) {
                if ($sk->dpls->count() >= 2) {
                    $catatan[] = "Baris $baris ($nama): {$sk->nama} sudah memiliki 2 DPL, tidak dipasang.";
                } else {
                    $sk->dpls()->attach($p->id, ['urutan' => $sk->dpls->count() + 1]);
                    $sk->load('dpls');
                    $dplDipasang++;
                }
            }
        }

        return back()->with('success', "Impor selesai: $baru pembimbing baru, $diperbarui diperbarui, $dplDipasang DPL dipasang ke sekolah.")
            ->with('gagal_impor', array_slice($catatan, 0, 40));
    }
}
