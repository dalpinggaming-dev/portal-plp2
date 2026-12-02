<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BerkasController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->input('q'));
        $daftar = Berkas::with('peserta.sekolahMitra')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis', $request->jenis))
            ->when($request->filled('prodi') || $request->filled('sekolah') || $cari !== '', fn ($q) => $q->whereHas('peserta', fn ($p) => $p
                ->when($request->filled('prodi'), fn ($x) => $x->where('prodi', $request->prodi))
                ->when($request->filled('sekolah'), fn ($x) => $x->where('sekolah_mitra_id', $request->sekolah))
                ->when($cari !== '', fn ($x) => $x->where(fn ($y) => $y->where('nama', 'like', "%$cari%")->orWhere('nim', 'like', "%$cari%")))))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.berkas.index', [
            'daftar' => $daftar,
            'daftarProdi' => \App\Models\Peserta::whereNotNull('prodi')->where('prodi', '!=', '')->distinct()->orderBy('prodi')->pluck('prodi'),
            'daftarSekolah' => \App\Models\SekolahMitra::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(Request $request, Berkas $berkas)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Berkas::STATUS))],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);
        $berkas->update($data);

        return back()->with('success', 'Status berkas diperbarui.');
    }

    public function download(Berkas $berkas)
    {
        abort_unless(Storage::disk('local')->exists($berkas->path), 404);

        return Storage::disk('local')->download($berkas->path, $berkas->peserta->nim.'-'.$berkas->nama_asli);
    }
}
