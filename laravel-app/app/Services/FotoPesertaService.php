<?php

namespace App\Services;

use App\Models\Peserta;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FotoPesertaService
{
    /** Simpan pas foto peserta; diperkecil (maks 600 px, JPEG) bila ekstensi GD tersedia. */
    public function simpan(Peserta $peserta, UploadedFile $file): void
    {
        $tujuan = 'foto/'.$peserta->id.'-'.Str::random(6).'.jpg';
        $isi = $this->perkecil($file->getRealPath());

        if ($isi !== null) {
            Storage::disk('local')->put($tujuan, $isi);
        } else {
            $tujuan = $file->storeAs('foto', $peserta->id.'-'.Str::random(6).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg'), 'local');
        }

        if ($peserta->foto_path) {
            Storage::disk('local')->delete($peserta->foto_path);
        }
        $peserta->update(['foto_path' => $tujuan]);
    }

    /** Cari peserta dari nama file: NPM di nama file, atau nama mahasiswa (format unggahan Google Form "Nama - Pengunggah.jpg"). */
    public function cocokkan(string $namaFile, $daftar): array
    {
        $stem = preg_replace('/\.(jpe?g|png|webp|heic|gif|bmp)$/i', '', $namaFile);
        $stem = preg_replace('/\.(jpe?g|png|webp|heic)\b/i', '', $stem);

        if (preg_match_all('/\d{8,15}/', $stem, $m)) {
            foreach ($m[0] as $angka) {
                $hit = $daftar->first(fn ($p) => ltrim($p->nim, '0') === ltrim($angka, '0'));
                if ($hit) return [$hit, 'NPM'];
            }
        }

        $bagian = array_map('trim', explode(' - ', $stem));
        foreach ($bagian as $b) {
            $n = $this->normal($b);
            if (strlen($n) < 3) continue;
            $sama = $daftar->filter(fn ($p) => $this->normal($p->nama) === $n);
            if ($sama->count() === 1) return [$sama->first(), 'nama'];
        }
        // Nama file diawali nama lengkap peserta (unik)
        $n = $this->normal($bagian[0] ?? $stem);
        if (strlen($n) >= 5) {
            $awal = $daftar->filter(fn ($p) => strlen($this->normal($p->nama)) >= 5
                && (str_starts_with($n, $this->normal($p->nama)) || str_starts_with($this->normal($p->nama), $n)));
            if ($awal->count() === 1) return [$awal->first(), 'nama (mirip)'];
        }

        return [null, null];
    }

    private function normal(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z ]/', '', Str::lower(Str::ascii($s)))));
    }

    private function perkecil(string $path): ?string
    {
        if (! function_exists('imagecreatefromstring')) return null;
        $data = @file_get_contents($path);
        $img = $data ? @imagecreatefromstring($data) : false;
        if (! $img) return null;

        // Koreksi orientasi foto HP (EXIF)
        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $rot = ['3' => 180, '6' => -90, '8' => 90][(string) ($exif['Orientation'] ?? '')] ?? 0;
            if ($rot) $img = imagerotate($img, $rot, 0);
        }

        $w = imagesx($img); $h = imagesy($img);
        $skala = min(1, 600 / max($w, $h));
        $nw = max(1, (int) round($w * $skala)); $nh = max(1, (int) round($h * $skala));
        $baru = imagecreatetruecolor($nw, $nh);
        imagefill($baru, 0, 0, imagecolorallocate($baru, 255, 255, 255));
        imagecopyresampled($baru, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($baru, null, 85);
        return ob_get_clean() ?: null;
    }
}
