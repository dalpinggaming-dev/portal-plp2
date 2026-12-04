<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembimbing;
use App\Models\Peserta;
use App\Models\SekolahMitra;
use App\Services\AkunPesertaService;
use App\Services\PendaftaranService;
use App\Services\SpreadsheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PesertaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $daftar = Peserta::with('sekolahMitra')
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->status))
            ->when($request->filled('prodi'), fn ($w) => $w->where('prodi', $request->prodi))
            ->when($request->filled('jk'), fn ($w) => $w->where('jenis_kelamin', $request->jk))
            ->when($request->input('sekolah') === 'belum', fn ($w) => $w->whereNull('sekolah_mitra_id'))
            ->when(ctype_digit((string) $request->input('sekolah')), fn ($w) => $w->where('sekolah_mitra_id', $request->sekolah))
            ->when($request->filled('semester'), fn ($w) => $w->where('semester', $request->semester))
            ->when($request->boolean('dobel'), fn ($w) => $w->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(nama))'), self::namaDobel())->orderByRaw('LOWER(TRIM(nama))'))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama', 'like', "%$q%")
                ->orWhere('nim', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderBy($request->input('urut') === 'nama' ? 'nama' : 'created_at', $request->input('urut') === 'nama' ? 'asc' : 'desc')
            ->paginate((int) $request->input('per', 25) === 100 ? 100 : 25)->withQueryString();

        return view('admin.peserta.index', [
            'daftar' => $daftar,
            'daftarProdi' => Peserta::whereNotNull('prodi')->where('prodi', '!=', '')->distinct()->orderBy('prodi')->pluck('prodi'),
            'daftarSemester' => Peserta::whereNotNull('semester')->where('semester', '!=', '')->distinct()->orderByRaw('CAST(semester AS UNSIGNED)')->pluck('semester'),
            'daftarSekolah' => SekolahMitra::orderBy('nama')->get(['id', 'nama']),
            'jumlahDobel' => Peserta::whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(nama))'), self::namaDobel())->count(),
        ]);
    }

    /** Nama (huruf kecil, tanpa spasi tepi) yang dipakai lebih dari satu peserta. */
    private static function namaDobel()
    {
        // Tabel turunan tanpa HAVING agar aman untuk MySQL (only_full_group_by) maupun MariaDB.
        $hitung = Peserta::query()->selectRaw('LOWER(TRIM(nama)) AS kunci, COUNT(*) AS jumlah')->groupByRaw('LOWER(TRIM(nama))');

        return \Illuminate\Support\Facades\DB::query()->fromSub($hitung, 'd')->where('jumlah', '>', 1)->select('kunci');
    }

    public function create()
    {
        return view('admin.peserta.create', [
            'daftarProdi' => array_values(array_unique(array_merge(self::PRODI_FKIP,
                Peserta::whereNotNull('prodi')->distinct()->pluck('prodi')->all()))),
        ]);
    }

    public const PRODI_FKIP = [
        'Pendidikan Biologi', 'Pendidikan Fisika', 'Pendidikan Kimia', 'Pendidikan Matematika', 'Pendidikan IPA (S-1)',
        'Pendidikan Geografi', 'Pendidikan Bahasa Inggris', 'Pendidikan Bahasa dan Sastra Indonesia',
        'Pendidikan Pancasila dan Kewarganegaraan (PPKn)', 'Pendidikan Guru Sekolah Dasar (PGSD)', 'Pendidikan Guru PAUD (PG-PAUD)',
    ];

    public function store(Request $request, AkunPesertaService $akun)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:30', 'unique:pesertas,nim'],
            'email' => ['required', 'email', 'max:150', 'unique:pesertas,email', 'unique:users,email'],
            'jenis_kelamin' => ['nullable', \Illuminate\Validation\Rule::in(Peserta::JENIS_KELAMIN)],
            'prodi' => ['required', 'string', 'max:150'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'ipk' => ['nullable', 'regex:/^[0-4]([.,][0-9]{1,2})?$/'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'sekolah_pilihan' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'nim.unique' => 'NIM/NPM ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah dipakai peserta atau akun lain.',
            'ipk.regex' => 'IPK harus berupa angka 0,00 sampai 4,00 (contoh 3,45).',
        ], ['nim' => 'NIM/NPM', 'ipk' => 'IPK', 'prodi' => 'program studi']);

        $data['email'] = strtolower($data['email']);
        $data['ipk'] = PendaftaranService::ipk($data['ipk'] ?? null);
        $peserta = Peserta::create($data + ['status' => 'menunggu', 'sumber' => 'manual']);

        if ($request->boolean('langsung_verifikasi')) {
            $sandi = $akun->aktifkan($peserta);
            return redirect()->route('admin.peserta.show', $peserta)
                ->with('akun', ['email' => $peserta->email, 'sandi' => $sandi, 'nama' => $peserta->nama])
                ->with('success', 'Peserta ditambahkan, diverifikasi, dan akunnya dibuat.');
        }

        return redirect()->route('admin.peserta.show', $peserta)->with('success', 'Peserta ditambahkan dengan status Menunggu Verifikasi.');
    }

    public function show(Peserta $peserta)
    {
        $peserta->load(['user', 'sekolahMitra.dpls', 'guruPamong', 'berkas', 'sertifikat']);

        return view('admin.peserta.show', [
            'peserta' => $peserta,
            'sekolah' => SekolahMitra::orderBy('nama')->get(),
            'dpl' => Pembimbing::where('peran', 'dpl')->orderBy('nama')->get(),
            'pamong' => Pembimbing::whereIn('peran', Pembimbing::PERAN_PEMBIMBING_SEKOLAH)->with('sekolahMitra')->orderBy('nama')->get(),
        ]);
    }

    public function verifikasi(Peserta $peserta, AkunPesertaService $akun)
    {
        try {
            $sandi = $akun->aktifkan($peserta);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return back()->with('warning', 'Verifikasi '.$peserta->nama.' gagal: '.($e->getMessage() ?: 'akun tidak dapat dibuat.')
                .' Ubah email peserta ini (tombol Simpan perubahan di halaman Detail), lalu verifikasi lagi.');
        }

        return back()->with('akun', ['email' => $peserta->email, 'sandi' => $sandi, 'nama' => $peserta->nama])
            ->with('success', 'Peserta diverifikasi dan akun diaktifkan.');
    }

    public function verifikasiMassal(Request $request, AkunPesertaService $akun)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'exists:pesertas,id'],
        ], ['ids.required' => 'Centang minimal satu peserta terlebih dahulu.', 'ids.max' => 'Maksimal 200 peserta sekali proses.']);

        $berhasil = [];
        $dilewati = 0;
        $gagal = [];
        foreach (Peserta::whereIn('id', $data['ids'])->orderBy('nama')->get() as $p) {
            if ($p->status === 'terverifikasi') {
                $dilewati++;
                continue;
            }
            try {
                $akun->aktifkan($p);
                $berhasil[] = $p->id;
            } catch (\Throwable $e) {
                $gagal[] = $p->nama.': '.($e->getMessage() ?: 'gagal membuat akun');
            }
        }

        $pesan = count($berhasil).' peserta diverifikasi dan akunnya dibuat.'
            .($dilewati ? " $dilewati sudah terverifikasi sebelumnya (dilewati)." : '')
            .(count($berhasil) ? ' Kirim info akun lewat tombol WhatsApp/Salin di bawah.' : '');

        return redirect()->route('admin.peserta.akun')
            ->with('success', $pesan)
            ->with('baru_diverifikasi', $berhasil)
            ->with('gagal_impor', $gagal);
    }

    public function resetSandi(Request $request, Peserta $peserta, AkunPesertaService $akun)
    {
        abort_unless($peserta->status === 'terverifikasi', 422, 'Peserta belum terverifikasi.');
        $request->validate(['sandi_baru' => ['nullable', 'string', 'min:8', 'max:50']], [], ['sandi_baru' => 'kata sandi baru']);
        $sandi = $akun->aktifkan($peserta, $request->input('sandi_baru'));

        return back()->with('akun', ['email' => $peserta->email, 'sandi' => $sandi, 'nama' => $peserta->nama])
            ->with('success', 'Kata sandi peserta direset.');
    }

    public function akun(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $daftar = Peserta::with('user')->where('status', 'terverifikasi')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama', 'like', "%$q%")
                ->orWhere('nim', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderBy('nama')->paginate(50)->withQueryString();

        return view('admin.peserta.akun', compact('daftar'));
    }

    public function tolak(Request $request, Peserta $peserta)
    {
        $data = $request->validate(['catatan' => ['required', 'string', 'max:500']], [], ['catatan' => 'alasan penolakan']);
        $peserta->update(['status' => 'ditolak', 'catatan' => $data['catatan']]);

        return back()->with('success', 'Pendaftaran ditolak. Peserta tidak dapat masuk ke sistem.');
    }

    public function update(Request $request, Peserta $peserta)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:30', 'unique:pesertas,nim,'.$peserta->id],
            'jenis_kelamin' => ['nullable', \Illuminate\Validation\Rule::in(Peserta::JENIS_KELAMIN)],
            'prodi' => ['nullable', 'string', 'max:150'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'ipk' => ['nullable', 'regex:/^[0-4]([.,][0-9]{1,2})?$/'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ], ['ipk.regex' => 'IPK harus berupa angka 0,00 sampai 4,00 (contoh 3,45).'], ['ipk' => 'IPK', 'nim' => 'NIM/NPM']);

        $data['ipk'] = PendaftaranService::ipk($data['ipk'] ?? null);
        $peserta->update($data);
        $peserta->user?->update(['name' => $peserta->nama]);

        return back()->with('success', 'Data peserta diperbarui.');
    }

    public function penempatan(Request $request, Peserta $peserta)
    {
        $data = $request->validate([
            'sekolah_mitra_id' => ['nullable', 'exists:sekolah_mitras,id'],
            'guru_pamong_id' => ['nullable', 'exists:pembimbings,id'],
        ]);

        if (! empty($data['sekolah_mitra_id']) && (int) $data['sekolah_mitra_id'] !== (int) $peserta->sekolah_mitra_id) {
            $s = SekolahMitra::withCount('pesertas')->find($data['sekolah_mitra_id']);
            if ($s->kuota > 0 && $s->pesertas_count >= $s->kuota) {
                return back()->withErrors(['sekolah_mitra_id' => "Kuota {$s->nama} sudah penuh ({$s->kuota})."]);
            }
        }

        if ((int) ($data['sekolah_mitra_id'] ?? 0) !== (int) $peserta->sekolah_mitra_id && ! $request->filled('guru_pamong_id')) {
            $data['guru_pamong_id'] = null;
        }
        $peserta->update($data);

        return back()->with('success', 'Penempatan disimpan. DPL mengikuti sekolah.');
    }

    public function impor(Request $request, PendaftaranService $layanan, SpreadsheetReader $pembaca)
    {
        $request->validate(['berkas_impor' => ['required', 'file', 'max:10240']], [
            'berkas_impor.required' => 'Pilih file Excel (.xlsx) atau CSV terlebih dahulu.',
            'berkas_impor.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $file = $request->file('berkas_impor');
        $ekstensi = strtolower($file->getClientOriginalExtension());
        if (! in_array($ekstensi, ['xlsx', 'csv', 'txt'], true)) {
            return back()->withErrors(['berkas_impor' => "Format .$ekstensi tidak didukung. Gunakan file Excel (.xlsx) atau CSV dari jawaban Google Form."]);
        }

        try {
            $semua = $pembaca->baca($file->getRealPath(), $ekstensi);
        } catch (\Throwable $e) {
            return back()->withErrors(['berkas_impor' => $e->getMessage()]);
        }

        if (count($semua) < 2) {
            return back()->withErrors(['berkas_impor' => 'File kosong atau hanya berisi judul kolom.']);
        }

        $header = array_shift($semua);
        $cek = $layanan->normalisasi(array_fill_keys($header, 'x'));
        $kurang = array_diff(['email', 'nim', 'nama'], array_keys(array_filter($cek, fn ($v, $k) => $k !== '_lain', ARRAY_FILTER_USE_BOTH)));
        if ($kurang) {
            return back()->withErrors(['berkas_impor' => 'Kolom wajib tidak ditemukan: '.str_replace('nim', 'NIM/NPM', implode(', ', $kurang))
                .'. Judul kolom yang terbaca: '.implode(' | ', array_filter($header)).'.']);
        }

        $hasil = ['baru' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'gagal' => []];
        foreach ($semua as $i => $kolom) {
            if (count(array_filter($kolom, fn ($v) => $v !== '')) === 0) {
                continue;
            }
            $kolom = array_pad(array_slice($kolom, 0, count($header)), count($header), '');
            $baris = [];
            foreach ($header as $j => $judul) {
                if ($judul !== '' && ! array_key_exists($judul, $baris)) {
                    $baris[$judul] = $kolom[$j];
                }
            }
            [$p, $ket] = $layanan->simpan($layanan->normalisasi($baris), $ekstensi === 'xlsx' ? 'excel' : 'csv');
            if ($p) {
                $hasil[$ket]++;
            } else {
                $hasil['gagal'][] = 'Baris '.($i + 2).": $ket";
            }
        }

        $pesan = "Impor selesai: {$hasil['baru']} pendaftar baru, {$hasil['diperbarui']} diperbarui"
            .($hasil['dilewati'] ? ", {$hasil['dilewati']} sudah diverifikasi/ditolak (tidak diubah)" : '')
            .($hasil['gagal'] ? ', '.count($hasil['gagal']).' baris tidak lengkap.' : '.');

        return back()->with('success', $pesan)->with('gagal_impor', array_slice($hasil['gagal'], 0, 30));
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
