<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peserta;
use App\Services\FotoPesertaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FotoController extends Controller
{
    public function index()
    {
        $peserta = Peserta::with('sekolahMitra')->where('status', 'terverifikasi')->orderBy('nama')->get();

        return view('admin.foto.index', [
            'peserta' => $peserta,
            'adaFoto' => $peserta->whereNotNull('foto_path')->count(),
        ]);
    }

    /** Unggah satu file (dipanggil berulang oleh halaman unggah massal). */
    public function unggahMassal(Request $request, FotoPesertaService $foto)
    {
        $request->validate(['foto' => ['required', 'image', 'max:10240']]);
        $file = $request->file('foto');
        $daftar = Peserta::where('status', 'terverifikasi')->get(['id', 'nim', 'nama', 'foto_path']);
        [$p, $cara] = $foto->cocokkan($file->getClientOriginalName(), $daftar);

        if (! $p) {
            return response()->json(['ok' => false, 'file' => $file->getClientOriginalName(), 'pesan' => 'Tidak cocok dengan peserta mana pun']);
        }
        $p = Peserta::find($p->id);
        $timpa = (bool) $p->foto_path;
        if ($timpa && ! $request->boolean('timpa')) {
            return response()->json(['ok' => false, 'file' => $file->getClientOriginalName(), 'pesan' => "Dilewati: {$p->nama} sudah punya foto"]);
        }
        $foto->simpan($p, $file);

        return response()->json(['ok' => true, 'file' => $file->getClientOriginalName(), 'pesan' => "{$p->nama} ({$p->nim}) — cocok berdasarkan $cara".($timpa ? ', foto lama diganti' : '')]);
    }

    public function unggah(Request $request, Peserta $peserta, FotoPesertaService $foto)
    {
        $request->validate(['foto' => ['required', 'image', 'max:10240']], [], ['foto' => 'pas foto']);
        $foto->simpan($peserta, $request->file('foto'));

        return back()->with('success', "Pas foto {$peserta->nama} disimpan.");
    }

    public function hapus(Peserta $peserta)
    {
        if ($peserta->foto_path) Storage::disk('local')->delete($peserta->foto_path);
        $peserta->update(['foto_path' => null]);

        return back()->with('success', 'Pas foto dihapus.');
    }

    public function tampil(Peserta $peserta)
    {
        abort_unless($peserta->foto_path && Storage::disk('local')->exists($peserta->foto_path), 404);

        return response()->file(Storage::disk('local')->path($peserta->foto_path), ['Cache-Control' => 'private, max-age=86400']);
    }
}
