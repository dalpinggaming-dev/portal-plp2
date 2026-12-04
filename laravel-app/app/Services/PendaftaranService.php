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
            'prodi' => '/^(program studi|prodi|jurusan)\b/u',
            'ipk' => '/\b(ipk|indeks prestasi)\b/u',
            'jenis_kelamin' => '/\b(jenis kelamin|kelamin|gender|l\/p)\b/u',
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
        if (isset($hasil['jenis_kelamin'])) {
            $hasil['jenis_kelamin'] = self::jenisKelamin($hasil['jenis_kelamin']);
        }
        if (isset($hasil['ipk'])) {
            $hasil['ipk'] = self::ipk($hasil['ipk']);
        }
        if (isset($hasil['semester'])) {
            $hasil['semester'] = preg_replace('/\D+/', '', $hasil['semester']) ?: $hasil['semester'];
        }

        return $hasil;
    }

    /** Menyeragamkan isian jenis kelamin: L/Laki-laki/Pria -> Laki-laki, P/Perempuan/Wanita -> Perempuan. */
    public static function jenisKelamin(?string $v): ?string
    {
        $k = Str::lower(trim((string) $v));
        if ($k === '') return null;
        if (preg_match('/^(l|laki|laki-laki|laki laki|pria|male)\b/u', $k)) return 'Laki-laki';
        if (preg_match('/^(p|perempuan|wanita|female)\b/u', $k)) return 'Perempuan';
        return trim((string) $v);
    }

    /** IPK dengan koma atau titik (3,45 / 3.45) disimpan seragam dengan titik, dua desimal. */
    public static function ipk(?string $v): ?string
    {
        $v = str_replace(',', '.', trim((string) $v));
        if ($v === '') return null;
        return is_numeric($v) && (float) $v >= 0 && (float) $v <= 4 ? number_format((float) $v, 2, '.', '') : $v;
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
            'ipk' => $data['ipk'] ?? null,
            'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
            'sekolah_pilihan' => $data['sekolah_pilihan'] ?? null,
            'alamat' => $data['alamat'] ?? null,
            'data_form' => ! empty($data['_lain']) ? $data['_lain'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        if ($peserta) {
            // Peserta yang sudah diverifikasi/ditolak tidak diubah, agar koreksi admin tidak tertimpa.
            if (in_array($peserta->status, ['terverifikasi', 'ditolak'], true)) {
                return [$peserta, 'dilewati'];
            }
            $peserta->fill($isi)->save();
            return [$peserta, 'diperbarui'];
        }

        $peserta = Peserta::create($isi + ['status' => 'menunggu', 'sumber' => $sumber]);
        return [$peserta, 'baru'];
    }

    /**
     * Impor tabel (baris pertama = judul kolom) dari Excel/CSV/Google Sheets.
     * @return array{baru:int, diperbarui:int, dilewati:int, gagal:array, kurang:array, judul:array}
     */
    public function imporTabel(array $semua, string $sumber): array
    {
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'gagal' => [], 'kurang' => [], 'judul' => []];
        if (count($semua) < 1) {
            return $hasil;
        }
        $header = array_map(fn ($h) => trim((string) $h), array_shift($semua));
        $hasil['judul'] = array_values(array_filter($header));
        $cek = $this->normalisasi(array_fill_keys($header, 'x'));
        $hasil['kurang'] = array_values(array_diff(['email', 'nim', 'nama'], array_keys(array_filter($cek, fn ($v, $k) => $k !== '_lain', ARRAY_FILTER_USE_BOTH))));
        if ($hasil['kurang']) {
            return $hasil;
        }
        foreach ($semua as $i => $kolom) {
            if (count(array_filter($kolom, fn ($v) => $v !== '' && $v !== null)) === 0) {
                continue;
            }
            $kolom = array_pad(array_slice($kolom, 0, count($header)), count($header), '');
            $baris = [];
            foreach ($header as $j => $judul) {
                if ($judul !== '' && ! array_key_exists($judul, $baris)) {
                    $baris[$judul] = (string) $kolom[$j];
                }
            }
            [$p, $ket] = $this->simpan($this->normalisasi($baris), $sumber);
            if ($p) {
                $hasil[$ket]++;
            } else {
                $hasil['gagal'][] = 'Baris '.($i + 2).": $ket";
            }
        }

        return $hasil;
    }
}
