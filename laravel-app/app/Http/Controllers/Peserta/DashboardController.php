<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    private function peserta(Request $request)
    {
        return $request->user()->peserta()->with(['sekolahMitra', 'dpl', 'guruPamong', 'sertifikat'])->firstOrFail();
    }

    public function index(Request $request)
    {
        $peserta = $this->peserta($request);
        $rekap = $peserta->berkas()->reorder()->selectRaw('status, count(*) as jml')->groupBy('status')->pluck('jml', 'status');

        return view('peserta.dashboard', compact('peserta', 'rekap'));
    }

    public function profil(Request $request)
    {
        return view('peserta.profil', ['peserta' => $this->peserta($request)]);
    }

    public function updateProfil(Request $request)
    {
        $peserta = $this->peserta($request);
        // NIM, nama, dan email mengikuti data verifikasi; perubahan diajukan ke admin.
        $data = $request->validate([
            'no_hp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'semester' => ['nullable', 'string', 'max:10'],
        ], [], ['no_hp' => 'nomor HP']);

        $peserta->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function sertifikat(Request $request)
    {
        return view('peserta.sertifikat', ['peserta' => $this->peserta($request)]);
    }

    public function unduhSertifikat(Request $request)
    {
        $s = $this->peserta($request)->sertifikat;
        abort_unless($s && $s->path && Storage::disk('local')->exists($s->path), 404, 'Sertifikat belum tersedia.');

        return Storage::disk('local')->download($s->path, 'Sertifikat-PLP-II-'.$request->user()->peserta->nim.'.pdf');
    }
}
