<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BerkasController extends Controller
{
    public function index(Request $request)
    {
        $peserta = $request->user()->peserta;

        return view('peserta.berkas', ['peserta' => $peserta, 'daftar' => $peserta->berkas()->get()]);
    }

    public function store(Request $request)
    {
        $peserta = $request->user()->peserta;
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(Berkas::JENIS))],
            'judul' => ['required', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:'.config('plp.mimes'), 'max:'.config('plp.max_upload_kb')],
        ], [], ['file' => 'berkas']);

        $file = $request->file('file');
        $path = $file->store('berkas/'.$peserta->id, 'local');

        $peserta->berkas()->create([
            'jenis' => $data['jenis'],
            'judul' => $data['judul'],
            'path' => $path,
            'nama_asli' => $file->getClientOriginalName(),
            'ukuran' => $file->getSize(),
        ]);

        return back()->with('success', 'Berkas berhasil diunggah.');
    }

    public function download(Request $request, Berkas $berkas)
    {
        $this->milikSendiri($request, $berkas);
        abort_unless(Storage::disk('local')->exists($berkas->path), 404);

        return Storage::disk('local')->download($berkas->path, $berkas->nama_asli);
    }

    public function destroy(Request $request, Berkas $berkas)
    {
        $this->milikSendiri($request, $berkas);
        abort_if($berkas->status === 'diterima', 422, 'Berkas yang sudah diterima tidak dapat dihapus.');

        Storage::disk('local')->delete($berkas->path);
        $berkas->delete();

        return back()->with('success', 'Berkas dihapus.');
    }

    private function milikSendiri(Request $request, Berkas $berkas): void
    {
        abort_unless($berkas->peserta_id === $request->user()->peserta?->id, 403);
    }
}
