<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    private function peserta(Request $request)
    {
        return $request->user()->peserta()->with(['sekolahMitra.dpls', 'guruPamong', 'sertifikat'])->firstOrFail();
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
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'ipk' => ['nullable', 'regex:/^[0-4]([.,][0-9]{1,2})?$/'],
            'jenis_kelamin' => ['nullable', \Illuminate\Validation\Rule::in(\App\Models\Peserta::JENIS_KELAMIN)],
        ], ['ipk.regex' => 'IPK harus berupa angka 0,00 sampai 4,00 (contoh 3,45).'], ['no_hp' => 'nomor HP', 'ipk' => 'IPK']);

        $data['ipk'] = \App\Services\PendaftaranService::ipk($data['ipk'] ?? null);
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

    public function unggahFoto(Request $request, \App\Services\FotoPesertaService $foto)
    {
        $request->validate(['foto' => ['required', 'image', 'max:5120']], [], ['foto' => 'pas foto']);
        $foto->simpan($request->user()->peserta, $request->file('foto'));

        return back()->with('success', 'Pas foto berhasil diunggah.');
    }

    public function foto(Request $request)
    {
        $p = $request->user()->peserta;
        abort_unless($p?->foto_path && Storage::disk('local')->exists($p->foto_path), 404);

        return response()->file(Storage::disk('local')->path($p->foto_path));
    }
}
