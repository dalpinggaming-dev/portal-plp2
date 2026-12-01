<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SekolahMitra extends Model
{
    protected $table = 'sekolah_mitras';
    protected $fillable = ['nama', 'jenjang', 'wilayah', 'alamat', 'kuota'];

    public const JENJANG = ['TK', 'SD', 'SMP', 'SMA', 'SMK'];

    public function pesertas(): HasMany { return $this->hasMany(Peserta::class); }
    public function pembimbings(): HasMany { return $this->hasMany(Pembimbing::class); }

    public function dpls(): BelongsToMany
    {
        return $this->belongsToMany(Pembimbing::class, 'dpl_sekolah')->withPivot('urutan')->withTimestamps()->orderByPivot('urutan');
    }

    /** Jenjang sekolah yang cocok untuk sebuah program studi (aturan di config/plp.php). */
    public static function jenjangUntukProdi(?string $prodi): array
    {
        foreach (config('plp.jenjang_prodi', []) as $pola => $jenjang) {
            if ($prodi && preg_match($pola, $prodi)) {
                return $jenjang;
            }
        }

        return config('plp.jenjang_default', ['SMP', 'SMA', 'SMK']);
    }
}
