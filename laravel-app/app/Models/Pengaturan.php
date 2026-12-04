<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturans';
    protected $primaryKey = 'kunci';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['kunci', 'nilai'];

    /** Nilai bawaan dokumen (dapat diubah admin di halaman Cetak Rekap). */
    public const BAWAAN = [
        'semester' => 'Ganjil',
        'tahun_akademik' => '2026/2027',
        'kop_1' => 'KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI',
        'kop_2' => 'UNIVERSITAS KHAIRUN',
        'kop_3' => 'UNIT PELAKSANA TEKNIS PPL (UPT-PPL)',
        'kop_alamat' => 'Jl. Bandara Babullah Telp (0921) 21550-23368-25790 Fax. 0921-23364 P.O.Box 53 Kode Pos 97728',
        'kota' => 'Ternate',
        'tanggal_dokumen' => null,
        'jabatan_ttd' => 'Ketua UPT-PPL',
        'nama_ttd' => '',
        'nip_ttd' => '',
        'logo_path' => null,
        'kop_panitia' => 'PANITIA PELAKSANA PENGENALAN LAPANG PERSEKOLAHAN II (PLP-II)',
        'tahun_kegiatan' => null,
        'ketua_jabatan' => 'KETUA',
        'ketua_nama' => '',
        'ketua_nip' => '',
        'sekretaris_jabatan' => 'SEKRETARIS',
        'sekretaris_nama' => '',
        'sekretaris_nip' => '',
        'jurnal_baris' => '16',
        'hadir_mulai' => null,
        'hadir_selesai' => null,
        'hadir_libur' => '0',
        'portal_salam' => 'Selamat Datang, Mahasiswa PLP-II',
        'portal_form_url' => 'https://docs.google.com/forms/d/1N5x41ilJp8b5FLv9Miwn5UVP9AhI8oy2Mfu84Eg-Hd8/viewform',
        'portal_simplp_url' => '',
        'portal_jadwal' => '',
        'portal_pengumuman' => '',
        'portal_dokumen' => '',
        'portal_alur_path' => null,
        'portal_wa' => '0821-8933-9819',
        'portal_email' => 'uptppl.fkip.unkhair@gmail.com',
        'portal_laman' => 'bit.ly/uptppl2',
        'portal_galeri' => '[]',
        'gform_webapp_url' => '',
        'gsheet_url' => '',
        'gsheet_sejak' => null,
        'gform_token' => '',
        'gform_tarik_terakhir' => null,
        'gform_tarik_hasil' => '',
    ];

    public static function semua(): array
    {
        $tersimpan = static::pluck('nilai', 'kunci')->all();

        return array_merge(self::BAWAAN, array_intersect_key($tersimpan, self::BAWAAN));
    }

    public static function simpan(array $data): void
    {
        foreach ($data as $k => $v) {
            if (array_key_exists($k, self::BAWAAN)) {
                static::updateOrCreate(['kunci' => $k], ['nilai' => $v]);
            }
        }
    }
}
