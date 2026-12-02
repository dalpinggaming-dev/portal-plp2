<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berkas;
use App\Models\Peserta;
use App\Models\SekolahMitra;
use App\Models\Sertifikat;

class DashboardController extends Controller
{
    public function index()
    {
        $status = Peserta::selectRaw('status, count(*) as jml')->groupBy('status')->pluck('jml', 'status');

        return view('admin.dashboard', [
            'status' => $status,
            'total' => $status->sum(),
            'belumDitempatkan' => Peserta::where('status', 'terverifikasi')->whereNull('sekolah_mitra_id')->count(),
            'berkasBaru' => Berkas::where('status', 'diunggah')->count(),
            'sertifikat' => Sertifikat::count(),
            'sekolah' => SekolahMitra::withCount('pesertas')->orderBy('nama')->get(),
            'terbaru' => Peserta::latest()->take(8)->get(),
        ]);
    }

    public function kontenPortal()
    {
        return view('admin.konten-portal', ['atur' => \App\Models\Pengaturan::semua()]);
    }

    public function simpanKontenPortal(\Illuminate\Http\Request $request)
    {
        $data = $request->validate([
            'portal_salam' => ['nullable', 'string', 'max:120'],
            'portal_form_url' => ['nullable', 'url', 'max:500'],
            'portal_simplp_url' => ['nullable', 'url', 'max:500'],
            'portal_jadwal' => ['nullable', 'string', 'max:5000'],
            'portal_pengumuman' => ['nullable', 'string', 'max:10000'],
            'portal_dokumen' => ['nullable', 'string', 'max:5000'],
            'alur' => ['nullable', 'image', 'max:5120'],
            'portal_wa' => ['nullable', 'string', 'max:30'],
            'portal_email' => ['nullable', 'email', 'max:120'],
            'portal_laman' => ['nullable', 'string', 'max:200'],
            'galeri' => ['nullable', 'array', 'max:20'],
            'galeri.*' => ['image', 'max:5120'],
            'galeri_judul' => ['nullable', 'string', 'max:120'],
            'hapus_galeri' => ['nullable', 'array'],
        ]);
        unset($data['alur'], $data['galeri'], $data['galeri_judul'], $data['hapus_galeri']);

        // Galeri: hapus yang dicentang, tambah unggahan baru (paling depan)
        $gal = json_decode(\App\Models\Pengaturan::semua()['portal_galeri'] ?: '[]', true) ?: [];
        foreach (array_map('intval', (array) $request->input('hapus_galeri', [])) as $i) {
            if (isset($gal[$i])) { \Illuminate\Support\Facades\Storage::disk('local')->delete($gal[$i]['path']); unset($gal[$i]); }
        }
        $baru = [];
        foreach ((array) $request->file('galeri', []) as $f) {
            $baru[] = ['path' => $f->store('galeri', 'local'), 'judul' => $request->input('galeri_judul') ?: 'Kegiatan PLP-II'];
        }
        $data['portal_galeri'] = json_encode(array_values(array_merge($baru, $gal)));
        $data = array_map(fn ($v) => $v ?? '', $data);
        if ($request->hasFile('alur')) {
            $lama = \App\Models\Pengaturan::semua()['portal_alur_path'];
            if ($lama) \Illuminate\Support\Facades\Storage::disk('local')->delete($lama);
            $data['portal_alur_path'] = $request->file('alur')->store('portal', 'local');
        }
        \App\Models\Pengaturan::simpan($data);

        return back()->with('success', 'Konten portal disimpan.');
    }
}
