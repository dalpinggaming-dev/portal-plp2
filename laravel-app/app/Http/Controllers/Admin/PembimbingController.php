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
            'pangkat_gol' => ['nullable', 'string', 'max:100'],
            'nik' => ['nullable', 'string', 'max:30'],
            'npwp' => ['nullable', 'string', 'max:30'],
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

    private const JUDUL = ['Nama', 'NIP/NIDN', 'Pangkat/Gol', 'NIK', 'NPWP', 'Peran', 'Sekolah', 'HP'];

    public function template()
    {
        $isi = \App\Support\XlsxWriter::buat([
            self::JUDUL,
            ['Dr. Contoh Dosen, S.Pd., M.Pd', '197901012005011001', '', '', '', 'DPL', 'SD NEGERI 1 KOTA TERNATE', '081234567890'],
            ['Contoh Kepala, S.Pd., M.Pd', '197501012000011001', 'Pembina IV/a', '8271000000000001', '', 'Kepala Sekolah', 'SD NEGERI 1 KOTA TERNATE', ''],
            ['Contoh Wakasek, S.Pd', '198001012005012001', 'Penata III/c', '', '', 'Wakasek Kurikulum', 'SD NEGERI 1 KOTA TERNATE', ''],
            ['Contoh Guru, S.Pd', '198502022010012002', 'Penata Muda III/a', '', '', 'Guru Pamong', 'SD NEGERI 1 KOTA TERNATE', '082345678901'],
        ], 'Pembimbing', [38, 22, 24, 20, 20, 20, 38, 18]);

        return response($isi, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template-Impor-DPL-Kepsek-Guru-Pamong.xlsx"',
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
                $p->nama, $p->nip, $p->pangkat_gol, $p->nik, $p->npwp, Pembimbing::PERAN[$p->peran] ?? $p->peran,
                $p->sekolahMitra->nama ?? ($p->peran === 'dpl' ? $p->sekolahDpl->first()?->nama : ''),
                $p->no_hp, $p->peran === 'dpl' ? $p->sekolahDpl->pluck('nama')->join('; ') : '',
            ];
        }

        return response(\App\Support\XlsxWriter::buat($baris, 'Pembimbing', [38, 22, 24, 20, 20, 24, 38, 18, 50]), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="DPL-Kepsek-Guru-Pamong-'.date('Y-m-d').'.xlsx"',
        ]);
    }

    /**
     * Impor dari Excel: template sistem ATAU file rekapan UPT (banyak lembar, judul di baris atas,
     * sel sekolah digabung untuk 2 DPL). Lembar yang diproses: nama lembar mengandung DPL/Kepsek/Pamong/Pembimbing.
     */
    public function impor(\Illuminate\Http\Request $request, \App\Services\SpreadsheetReader $pembaca)
    {
        $request->validate(['berkas_impor' => ['required', 'file', 'max:20480']], ['berkas_impor.required' => 'Pilih file Excel (.xlsx) atau CSV.']);
        $file = $request->file('berkas_impor');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->withErrors(['berkas_impor' => 'Gunakan file Excel (.xlsx) atau CSV.']);
        }
        try {
            $lembar = $pembaca->bacaSemua($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->withErrors(['berkas_impor' => $e->getMessage()]);
        }

        $pilih = array_filter($lembar, fn ($n) => preg_match('/(dpl|kepsek|wakasek|pamong|pembimbing|dosen)/i', $n), ARRAY_FILTER_USE_KEY) ?: $lembar;
        $peranBawaan = in_array($request->peran_bawaan, array_keys(Pembimbing::PERAN), true) ? $request->peran_bawaan : null;

        $norm = fn ($x) => trim(preg_replace('/\s+/', ' ', mb_strtolower((string) $x)));
        $sekolah = SekolahMitra::with('dpls')->get();
        $cariSekolah = function ($nama) use ($sekolah, $norm) {
            $n = $norm($nama);
            if ($n === '') return null;
            return $sekolah->first(fn ($s) => $norm($s->nama) === $n)
                ?? (($c = $sekolah->filter(fn ($s) => str_contains($norm($s->nama), $n) || str_contains($n, $norm($s->nama))))->count() === 1 ? $c->first() : null);
        };

        $stat = ['baru' => 0, 'diperbarui' => 0, 'dpl' => 0];
        $catatan = [];
        $dipakai = [];
        foreach ($pilih as $namaLembar => $baris) {
            // Cari baris judul kolom (dalam 15 baris pertama)
            $hdr = null;
            foreach (array_slice($baris, 0, 15, true) as $i => $r) {
                $l = array_map($norm, $r);
                if (collect($l)->contains(fn ($h) => preg_match('/^nama/', $h)) && collect($l)->contains(fn ($h) => preg_match('/(nip|nidn|peran|sekolah|kepsek|pamong)/', $h))) {
                    $hdr = $i; break;
                }
            }
            if ($hdr === null) continue;
            $judul = array_map($norm, $baris[$hdr]);
            if (collect($judul)->contains(fn ($h) => preg_match('/\b(npm|nim)\b/', $h))) continue; // lembar mahasiswa

            $idx = [];
            foreach ($judul as $i => $h) {
                $cek = fn ($k, $pola) => ! isset($idx[$k]) && preg_match($pola, $h);
                if ($cek('nama', '/^nama/')) $idx['nama'] = $i;
                elseif ($cek('nip', '/^(nip|nidn|nuptk)/')) $idx['nip'] = $i;
                elseif ($cek('pangkat', '/(pangkat|gol)/')) $idx['pangkat'] = $i;
                elseif ($cek('nik', '/^nik\b/')) $idx['nik'] = $i;
                elseif ($cek('npwp', '/npwp/')) $idx['npwp'] = $i;
                elseif ($cek('peran', '/(peran|jabatan|kepsek|wakasek|guru pamong|status)/')) $idx['peran'] = $i;
                elseif ($cek('sekolah', '/(sekolah|satuan pendidikan|lokasi)/')) $idx['sekolah'] = $i;
                elseif ($cek('hp', '/\b(hp|wa|whatsapp|telepon|telp|kontak)\b/')) $idx['hp'] = $i;
            }
            if (! isset($idx['nama'])) continue;

            $atas = $norm(implode(' ', array_merge([$namaLembar], ...array_slice($baris, 0, $hdr))));
            $peranLembar = ! isset($idx['peran']) && (str_contains($atas, 'dpl') || str_contains($atas, 'dosen pembimbing')) ? 'dpl' : $peranBawaan;
            if (! isset($idx['peran']) && ! $peranLembar) {
                $catatan[] = "Lembar \"$namaLembar\": kolom peran tidak ada. Pilih \"Peran bawaan\" pada formulir impor.";
                continue;
            }
            $dipakai[] = $namaLembar;

            $sekolahTerakhir = '';
            foreach (array_slice($baris, $hdr + 1, null, true) as $no => $r) {
                $ambil = fn ($k) => isset($idx[$k]) ? trim((string) ($r[$idx[$k]] ?? '')) : '';
                $nama = $ambil('nama');
                $peran = isset($idx['peran']) ? (Pembimbing::peranDariTeks($ambil('peran')) ?? $peranLembar) : $peranLembar;
                $nip = preg_replace('/\D+/', '', $ambil('nip'));
                if ($nama === '' || preg_match('/^(mengetahui|ternate|ketua|kepala upt|nip)/i', $nama)) continue;
                if (! $peran) {
                    if ($nip !== '' || $ambil('sekolah') !== '') $catatan[] = "Lembar \"$namaLembar\" baris ".($no + 1)." ($nama): peran \"{$ambil('peran')}\" tidak dikenali.";
                    continue;
                }

                // Sel sekolah digabung (2 DPL satu sekolah): pakai sekolah baris sebelumnya
                $namaSekolah = $ambil('sekolah');
                if ($namaSekolah === '' && $peran === 'dpl') $namaSekolah = $sekolahTerakhir;
                if ($ambil('sekolah') !== '') $sekolahTerakhir = $ambil('sekolah');
                $sk = $cariSekolah($namaSekolah);
                if ($namaSekolah !== '' && ! $sk) $catatan[] = "\"$namaLembar\" baris ".($no + 1)." ($nama): sekolah \"$namaSekolah\" belum ada di Sekolah Mitra.";

                $p = strlen($nip) >= 8 ? Pembimbing::where('nip', $nip)->first() : null;
                $p ??= Pembimbing::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->where('peran', $peran)->first();
                $isi = array_filter([
                    'nama' => $nama, 'peran' => $peran, 'nip' => strlen($nip) >= 8 ? $nip : null,
                    'pangkat_gol' => $ambil('pangkat') ?: null, 'nik' => preg_replace('/\D+/', '', $ambil('nik')) ?: null,
                    'npwp' => $ambil('npwp') ?: null, 'no_hp' => $ambil('hp') ?: null,
                ], fn ($v) => $v !== null);
                if ($peran !== 'dpl' && $sk) $isi['sekolah_mitra_id'] = $sk->id;

                if ($p) { $p->update($isi); $stat['diperbarui']++; } else { $p = Pembimbing::create($isi); $stat['baru']++; }

                if ($peran === 'dpl' && $sk && ! $sk->dpls->contains('id', $p->id)) {
                    if ($sk->dpls->count() >= 2) {
                        $catatan[] = "$nama: {$sk->nama} sudah memiliki 2 DPL, tidak dipasang.";
                    } else {
                        $sk->dpls()->attach($p->id, ['urutan' => $sk->dpls->count() + 1]);
                        $sk->load('dpls');
                        $stat['dpl']++;
                    }
                }
            }
        }

        if (! $dipakai) {
            return back()->withErrors(['berkas_impor' => 'Tidak ada lembar berisi data pembimbing yang dikenali (perlu kolom Nama dan NIP/Peran/Sekolah).'])
                ->with('gagal_impor', $catatan);
        }

        return back()->with('success', 'Impor selesai dari lembar: '.implode(', ', $dipakai).". {$stat['baru']} baru, {$stat['diperbarui']} diperbarui, {$stat['dpl']} DPL dipasang ke sekolah.")
            ->with('gagal_impor', array_slice(array_values(array_unique($catatan)), 0, 60));
    }
}
