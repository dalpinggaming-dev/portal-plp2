<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembimbing;
use App\Models\Peserta;
use App\Models\SekolahMitra;
use App\Services\AkunPesertaService;
use App\Services\PendaftaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PesertaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $daftar = Peserta::with('sekolahMitra')
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama', 'like', "%$q%")
                ->orWhere('nim', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('prodi', 'like', "%$q%")))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.peserta.index', compact('daftar'));
    }

    public function show(Peserta $peserta)
    {
        $peserta->load(['user', 'sekolahMitra', 'dpl', 'guruPamong', 'berkas', 'sertifikat']);

        return view('admin.peserta.show', [
            'peserta' => $peserta,
            'sekolah' => SekolahMitra::orderBy('nama')->get(),
            'dpl' => Pembimbing::where('peran', 'dpl')->orderBy('nama')->get(),
            'pamong' => Pembimbing::where('peran', 'guru_pamong')->with('sekolahMitra')->orderBy('nama')->get(),
        ]);
    }

    public function verifikasi(Peserta $peserta, AkunPesertaService $akun)
    {
        $sandi = $akun->aktifkan($peserta);

        return back()->with('akun', ['email' => $peserta->email, 'sandi' => $sandi, 'nama' => $peserta->nama])
            ->with('success', 'Peserta diverifikasi dan akun diaktifkan.');
    }

    public function resetSandi(Peserta $peserta, AkunPesertaService $akun)
    {
        abort_unless($peserta->status === 'terverifikasi', 422, 'Peserta belum terverifikasi.');
        $sandi = $akun->aktifkan($peserta);

        return back()->with('akun', ['email' => $peserta->email, 'sandi' => $sandi, 'nama' => $peserta->nama])
            ->with('success', 'Kata sandi peserta direset.');
    }

    public function tolak(Request $request, Peserta $peserta)
    {
        $data = $request->validate(['catatan' => ['required', 'string', 'max:500']], [], ['catatan' => 'alasan penolakan']);
        $peserta->update(['status' => 'ditolak', 'catatan' => $data['catatan']]);

        return back()->with('success', 'Pendaftaran ditolak. Peserta tidak dapat masuk ke sistem.');
    }

    public function penempatan(Request $request, Peserta $peserta)
    {
        $data = $request->validate([
            'sekolah_mitra_id' => ['nullable', 'exists:sekolah_mitras,id'],
            'dpl_id' => ['nullable', 'exists:pembimbings,id'],
            'guru_pamong_id' => ['nullable', 'exists:pembimbings,id'],
        ]);

        if (! empty($data['sekolah_mitra_id']) && (int) $data['sekolah_mitra_id'] !== (int) $peserta->sekolah_mitra_id) {
            $s = SekolahMitra::withCount('pesertas')->find($data['sekolah_mitra_id']);
            if ($s->kuota > 0 && $s->pesertas_count >= $s->kuota) {
                return back()->withErrors(['sekolah_mitra_id' => "Kuota {$s->nama} sudah penuh ({$s->kuota})."]);
            }
        }

        $peserta->update($data);

        return back()->with('success', 'Penempatan disimpan.');
    }

    public function impor(Request $request, PendaftaranService $layanan)
    {
        $request->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120']], [], ['csv' => 'file CSV']);

        $fh = fopen($request->file('csv')->getRealPath(), 'r');
        $baris1 = fgets($fh);
        $pemisah = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
        $header = str_getcsv(preg_replace('/^\xEF\xBB\xBF/', '', $baris1), $pemisah);

        $hasil = ['baru' => 0, 'diperbarui' => 0, 'gagal' => []];
        $no = 1;
        while (($kolom = fgetcsv($fh, 0, $pemisah)) !== false) {
            $no++;
            if (count(array_filter($kolom)) === 0) continue;
            $baris = array_combine($header, array_pad(array_slice($kolom, 0, count($header)), count($header), ''));
            [$p, $ket] = $layanan->simpan($layanan->normalisasi($baris), 'csv');
            if ($p) {
                $hasil[$ket]++;
            } else {
                $hasil['gagal'][] = "Baris $no: $ket";
            }
        }
        fclose($fh);

        $pesan = "Impor selesai: {$hasil['baru']} pendaftar baru, {$hasil['diperbarui']} diperbarui.";

        return back()->with('success', $pesan)->with('gagal_impor', array_slice($hasil['gagal'], 0, 20));
    }

    public function destroy(Peserta $peserta)
    {
        foreach ($peserta->berkas as $b) Storage::disk('local')->delete($b->path);
        if ($peserta->sertifikat?->path) Storage::disk('local')->delete($peserta->sertifikat->path);
        $peserta->user?->delete();
        $peserta->delete();

        return redirect()->route('admin.peserta.index')->with('success', 'Data peserta dihapus.');
    }
}
