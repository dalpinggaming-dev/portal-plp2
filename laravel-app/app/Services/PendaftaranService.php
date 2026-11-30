<?php

namespace App\Services;

use App\Models\Peserta;
use Illuminate\Support\Str;

class PendaftaranService
{
    /**
     * Mengubah satu baris jawaban Google Form (judul kolom bebas) menjadi field peserta.
     * Kolom dikenali dari kata kuncinya, misalnya "Alamat email", "Nama Lengkap", "NIM".
     */
    public function normalisasi(array $baris): array
    {
        // Pola dicocokkan per kata, agar "wa" tidak menangkap "mahasiswa".
        $peta = [
            'email' => '/\b(e-?mail|surel)\b/u',
            'nim' => '/\b(nim|nomor induk mahasiswa)\b/u',
            'nama' => '/^(nama|nama lengkap|nama mahasiswa|nama lengkap mahasiswa)\b(?!.*(sekolah|dosen|guru|orang tua|ibu|ayah))/u',
            'prodi' => '/\b(program studi|prodi|jurusan)\b/u',
            'semester' => '/\bsemester\b/u',
            'no_hp' => '/\b(hp|no\.? ?hp|whatsapp|wa|telepon|telp|nomor handphone)\b/u',
        ];

        $hasil = [];
        foreach ($baris as $kunci => $nilai) {
            $k = Str::lower(trim((string) $kunci));
            $nilai = is_array($nilai) ? implode(', ', $nilai) : trim((string) $nilai);
            foreach ($peta as $field => $pola) {
                if (! isset($hasil[$field]) && preg_match($pola, $k)) {
                    $hasil[$field] = $nilai;
                    break;
                }
            }
        }

        if (isset($hasil['email'])) {
            $hasil['email'] = Str::lower($hasil['email']);
        }

        return $hasil;
    }

    /**
     * Simpan atau perbarui data pendaftar. Peserta yang sudah terverifikasi tidak diubah statusnya.
     *
     * @return array{0: Peserta|null, 1: string} [peserta, keterangan]
     */
    public function simpan(array $data, string $sumber = 'google_form'): array
    {
        if (empty($data['email']) || empty($data['nim']) || empty($data['nama'])) {
            return [null, 'Data tidak lengkap (email, NIM, dan nama wajib).'];
        }
        if (! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return [null, 'Format email tidak valid: '.$data['email']];
        }

        $peserta = Peserta::where('nim', $data['nim'])->orWhere('email', $data['email'])->first();

        $isi = array_filter([
            'nim' => $data['nim'],
            'nama' => $data['nama'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'] ?? null,
            'prodi' => $data['prodi'] ?? null,
            'semester' => $data['semester'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        if ($peserta) {
            $peserta->fill($isi)->save();
            return [$peserta, 'diperbarui'];
        }

        $peserta = Peserta::create($isi + ['status' => 'menunggu', 'sumber' => $sumber]);
        return [$peserta, 'baru'];
    }
}
