<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SekolahMitra;
use Illuminate\Http\Request;

class SekolahMitraController extends Controller
{
    private array $aturan = [
        'nama' => ['required', 'string', 'max:150'],
        'jenjang' => ['nullable', 'in:TK,SD,SMP,SMA,SMK'],
        'wilayah' => ['nullable', 'string', 'max:100'],
        'alamat' => ['nullable', 'string', 'max:255'],
        'kuota' => ['required', 'integer', 'min:0', 'max:999'],
    ];

    public function index()
    {
        return view('admin.sekolah.index', [
            'daftar' => SekolahMitra::withCount('pesertas')->with('dpls')->orderBy('jenjang')->orderBy('nama')->get(),
            'dpl' => \App\Models\Pembimbing::where('peran', 'dpl')->withCount('sekolahDpl')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $sekolah = SekolahMitra::create($request->validate($this->aturan));
        $this->simpanDpl($request, $sekolah);
        return back()->with('success', 'Sekolah mitra ditambahkan.');
    }

    public function update(Request $request, SekolahMitra $sekolah)
    {
        $sekolah->update($request->validate($this->aturan));
        $this->simpanDpl($request, $sekolah);
        return back()->with('success', "Sekolah {$sekolah->nama} diperbarui.");
    }

    /** Simpan 2 DPL sekolah (dpl_1, dpl_2). */
    private function simpanDpl(Request $request, SekolahMitra $sekolah): void
    {
        $request->validate([
            'dpl_1' => ['nullable', 'exists:pembimbings,id'],
            'dpl_2' => ['nullable', 'exists:pembimbings,id', 'different:dpl_1'],
        ], ['dpl_2.different' => 'DPL 1 dan DPL 2 harus orang yang berbeda.']);

        $sync = [];
        foreach (['dpl_1' => 1, 'dpl_2' => 2] as $f => $urut) {
            if ($request->filled($f)) $sync[(int) $request->input($f)] = ['urutan' => $urut];
        }
        $sekolah->dpls()->sync($sync);
    }

    public function destroy(SekolahMitra $sekolah)
    {
        abort_if($sekolah->pesertas()->exists(), 422, 'Sekolah masih memiliki peserta. Pindahkan peserta terlebih dahulu.');
        $sekolah->delete();
        return back()->with('success', 'Sekolah mitra dihapus.');
    }
}
