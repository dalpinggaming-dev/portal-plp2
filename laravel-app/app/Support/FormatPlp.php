<?php

namespace App\Support;

class FormatPlp
{
    private const ANGKA = [1 => 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas', 'Dua Belas', 'Tiga Belas', 'Empat Belas'];
    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV'];

    /** "7" -> "VII (Tujuh)" ; nilai lain dikembalikan apa adanya. */
    public static function semester(?string $s): string
    {
        $n = (int) preg_replace('/\D+/', '', (string) $s);
        return isset(self::ROMAWI[$n]) ? self::ROMAWI[$n].' ('.self::ANGKA[$n].')' : (string) $s;
    }

    /** Singkatan prodi untuk tabel rekap (aturan di config/plp.php). */
    public static function prodi(?string $prodi): string
    {
        foreach (config('plp.singkatan_prodi', []) as $pola => $singkat) {
            if ($prodi && preg_match($pola, $prodi)) return $singkat;
        }
        return (string) preg_replace('/^Pendidikan\s+/i', 'Pend. ', (string) $prodi);
    }

    public static function ipk(?string $ipk): string
    {
        return $ipk === null || $ipk === '' ? '-' : (is_numeric($ipk) ? number_format((float) $ipk, 2, '.', '') : $ipk);
    }

    public static function tanggal(?string $tgl): string
    {
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $t = $tgl ? strtotime($tgl) : time();
        return date('j', $t).' '.$bulan[(int) date('n', $t)].' '.date('Y', $t);
    }
}
