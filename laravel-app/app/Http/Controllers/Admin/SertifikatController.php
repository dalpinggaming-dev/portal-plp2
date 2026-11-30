<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peserta;
use App\Models\Sertifikat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SertifikatController extends Controller
{
    public function store(Request $request, Peserta $peserta)
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:100'],
            'tanggal_terbit' => ['required', 'date'],
            'url_verifikasi' => ['nullable', 'url', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ], [], ['file' => 'file sertifikat']);

        $lama = $peserta->sertifikat;
        if ($request->hasFile('file')) {
            if ($lama?->path) Storage::disk('local')->delete($lama->path);
            $data['path'] = $request->file('file')->store('sertifikat', 'local');
        }
        unset($data['file']);

        Sertifikat::updateOrCreate(['peserta_id' => $peserta->id], $data);

        return back()->with('success', 'Sertifikat disimpan dan tampil di akun peserta.');
    }

    public function download(Sertifikat $sertifikat)
    {
        abort_unless($sertifikat->path && Storage::disk('local')->exists($sertifikat->path), 404);

        return Storage::disk('local')->download($sertifikat->path, 'Sertifikat-'.$sertifikat->peserta->nim.'.pdf');
    }

    public function destroy(Sertifikat $sertifikat)
    {
        if ($sertifikat->path) Storage::disk('local')->delete($sertifikat->path);
        $sertifikat->delete();

        return back()->with('success', 'Sertifikat dihapus.');
    }
}
