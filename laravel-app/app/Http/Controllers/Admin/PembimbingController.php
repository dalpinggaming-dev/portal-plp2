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

    public function index()
    {
        return view('admin.pembimbing.index', [
            'daftar' => Pembimbing::with('sekolahMitra')->orderBy('peran')->orderBy('nama')->get(),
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
}
