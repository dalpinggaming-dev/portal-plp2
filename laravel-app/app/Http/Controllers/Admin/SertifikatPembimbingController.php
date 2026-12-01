<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembimbing;
use App\Models\SertifikatPembimbing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SertifikatPembimbingController extends Controller
{
    public function index(Request $request)
    {
        $peran = $request->input('peran');
        $daftar = Pembimbing::with(['sekolahMitra', 'sertifikat'])
            ->when(in_array($peran, array_keys(Pembimbing::PERAN), true), fn ($q) => $q->where('peran', $peran))
            ->orderBy('peran')->orderBy('nama')->get();

        return view('admin.pembimbing.sertifikat', [
            'daftar' => $daftar,
            'jumlahTerbit' => $daftar->filter(fn ($p) => $p->sertifikat)->count(),
        ]);
    }

    /** Terbitkan satu nomor & tanggal untuk banyak pembimbing sekaligus (nomor sama untuk semua). */
    public function massal(Request $request)
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:100'],
            'tanggal_terbit' => ['required', 'date'],
            'untuk' => ['required', Rule::in(['semua', 'dpl', 'guru_pamong'])],
            'timpa' => ['nullable', 'boolean'],
        ], [], ['tanggal_terbit' => 'tanggal terbit']);

        $pembimbing = Pembimbing::with('sertifikat')
            ->when($data['untuk'] !== 'semua', fn ($q) => $q->where('peran', $data['untuk']))->get();

        $baru = $diperbarui = $dilewati = 0;
        foreach ($pembimbing as $p) {
            if ($p->sertifikat && ! $request->boolean('timpa')) {
                $dilewati++;
                continue;
            }
            $p->sertifikat ? $diperbarui++ : $baru++;
            SertifikatPembimbing::updateOrCreate(['pembimbing_id' => $p->id],
                ['nomor' => $data['nomor'], 'tanggal_terbit' => $data['tanggal_terbit']]);
        }

        return back()->with('success', "Sertifikat diterbitkan: $baru baru, $diperbarui diperbarui"
            .($dilewati ? ", $dilewati dilewati karena sudah punya sertifikat (centang \"Timpa\" untuk memperbarui)." : '.'));
    }

    public function store(Request $request, Pembimbing $pembimbing)
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:100'],
            'tanggal_terbit' => ['required', 'date'],
            'url_verifikasi' => ['nullable', 'url', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ], [], ['file' => 'file sertifikat', 'url_verifikasi' => 'URL verifikasi', 'tanggal_terbit' => 'tanggal terbit']);

        $lama = $pembimbing->sertifikat;
        if ($request->hasFile('file')) {
            if ($lama?->path) Storage::disk('local')->delete($lama->path);
            $data['path'] = $request->file('file')->store('sertifikat-pembimbing', 'local');
        }
        unset($data['file']);

        SertifikatPembimbing::updateOrCreate(['pembimbing_id' => $pembimbing->id], $data);

        return back()->with('success', "Sertifikat {$pembimbing->nama} disimpan.");
    }

    public function download(SertifikatPembimbing $sertifikat)
    {
        abort_unless($sertifikat->path && Storage::disk('local')->exists($sertifikat->path), 404, 'File sertifikat belum diunggah.');
        $p = $sertifikat->pembimbing;

        return Storage::disk('local')->download($sertifikat->path,
            'Sertifikat-'.($p->peran === 'dpl' ? 'DPL' : 'GuruPamong').'-'.Str::slug($p->nama).'.pdf');
    }

    public function destroy(SertifikatPembimbing $sertifikat)
    {
        if ($sertifikat->path) Storage::disk('local')->delete($sertifikat->path);
        $sertifikat->delete();

        return back()->with('success', 'Sertifikat dihapus.');
    }
}
