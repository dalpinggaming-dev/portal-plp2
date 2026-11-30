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
        $daftar = Berkas::with('peserta')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis', $request->jenis))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.berkas.index', compact('daftar'));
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
