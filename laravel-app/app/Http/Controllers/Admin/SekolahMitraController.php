<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SekolahMitra;
use Illuminate\Http\Request;

class SekolahMitraController extends Controller
{
    private array $aturan = [
        'nama' => ['required', 'string', 'max:150'],
        'wilayah' => ['nullable', 'string', 'max:100'],
        'alamat' => ['nullable', 'string', 'max:255'],
        'kuota' => ['required', 'integer', 'min:0', 'max:999'],
    ];

    public function index()
    {
        return view('admin.sekolah.index', ['daftar' => SekolahMitra::withCount('pesertas')->orderBy('nama')->get()]);
    }

    public function store(Request $request)
    {
        SekolahMitra::create($request->validate($this->aturan));
        return back()->with('success', 'Sekolah mitra ditambahkan.');
    }

    public function update(Request $request, SekolahMitra $sekolah)
    {
        $sekolah->update($request->validate($this->aturan));
        return back()->with('success', 'Sekolah mitra diperbarui.');
    }

    public function destroy(SekolahMitra $sekolah)
    {
        abort_if($sekolah->pesertas()->exists(), 422, 'Sekolah masih memiliki peserta. Pindahkan peserta terlebih dahulu.');
        $sekolah->delete();
        return back()->with('success', 'Sekolah mitra dihapus.');
    }
}
