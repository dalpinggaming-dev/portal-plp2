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
            'nim' => '/\b(nim|npm|nomor induk mahasiswa|nomor pokok mahasiswa)\b/u',
            'nama' => '/^(nama|nama lengkap|nama mahasiswa|nama lengkap mahasiswa)\b(?!.*(sekolah|dosen|guru|orang tua|ibu|ayah))/u',
            'prodi' => '/\b(program studi|prodi|jurusan)\b/u',
            'semester' => '/^semester\b/u',
            'no_hp' => '/\b(hp|no\.? ?hp|whatsapp|wa|telepon|telp|nomor handphone|kontak)\b/u',
            'sekolah_pilihan' => '/\bsekolah\b.*\b(praktik|praktek|pilihan|diinginkan|tujuan)\b/u',
            'alamat' => '/^alamat\b(?!.*e-?mail)/u',
        ];
        $abaikan = '/^(timestamp|cap waktu|stempel waktu)$/u';

        $hasil = ['_lain' => []];
        foreach ($baris as $kunci => $nilai) {
            $judul = trim((string) $kunci);
            $k = Str::lower($judul);
            $nilai = is_array($nilai) ? implode(', ', $nilai) : trim((string) $nilai);
            $cocok = false;
            foreach ($peta as $field => $pola) {
                if (! isset($hasil[$field]) && preg_match($pola, $k)) {
                    $hasil[$field] = $nilai;
                    $cocok = true;
                    break;
                }
            }
            if (! $cocok && $judul !== '' && $nilai !== '' && ! preg_match($abaikan, $k)) {
                $hasil['_lain'][$judul] = $nilai;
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
            'sekolah_pilihan' => $data['sekolah_pilihan'] ?? null,
            'alamat' => $data['alamat'] ?? null,
            'data_form' => ! empty($data['_lain']) ? $data['_lain'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        if ($peserta) {
            $peserta->fill($isi)->save();
            return [$peserta, 'diperbarui'];
        }

        $peserta = Peserta::create($isi + ['status' => 'menunggu', 'sumber' => $sumber]);
        return [$peserta, 'baru'];
    }
}
