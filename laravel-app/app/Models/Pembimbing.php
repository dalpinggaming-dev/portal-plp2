<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pembimbing extends Model
{
    protected $table = 'pembimbings';
    protected $fillable = ['nama', 'nip', 'pangkat_gol', 'nik', 'npwp', 'peran', 'sekolah_mitra_id', 'no_hp'];

    public const PERAN = [
        'dpl' => 'Dosen Pembimbing Lapangan',
        'kepala_sekolah' => 'Kepala Sekolah',
        'wakasek' => 'Wakasek Kurikulum',
        'guru_pamong' => 'Guru Pamong',
    ];

    /** Peran yang boleh membimbing mahasiswa di sekolah (dipilih sebagai Guru Pamong). */
    public const PERAN_PEMBIMBING_SEKOLAH = ['guru_pamong', 'wakasek', 'kepala_sekolah'];

    /** Kenali peran dari teks bebas (isi sel Excel). */
    public static function peranDariTeks(?string $teks): ?string
    {
        $t = mb_strtolower(trim((string) $teks));
        return match (true) {
            $t === '' => null,
            str_contains($t, 'kepala') || str_contains($t, 'kepsek') => 'kepala_sekolah',
            str_contains($t, 'wakasek') || str_contains($t, 'wakil') || str_contains($t, 'kurikulum') => 'wakasek',
            str_contains($t, 'pamong') || str_contains($t, 'guru') => 'guru_pamong',
            str_contains($t, 'dpl') || str_contains($t, 'dosen') => 'dpl',
            default => null,
        };
    }

    public function sekolahMitra(): BelongsTo { return $this->belongsTo(SekolahMitra::class); }
    public function sekolahDpl(): BelongsToMany { return $this->belongsToMany(SekolahMitra::class, 'dpl_sekolah')->withTimestamps(); }
    /** Mahasiswa yang dibimbing sebagai Guru Pamong. */
    public function bimbingan(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Peserta::class, 'guru_pamong_id'); }
    public function sertifikat(): HasOne { return $this->hasOne(SertifikatPembimbing::class); }
}
