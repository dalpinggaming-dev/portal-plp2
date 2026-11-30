<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SekolahMitra extends Model
{
    protected $table = 'sekolah_mitras';
    protected $fillable = ['nama', 'wilayah', 'alamat', 'kuota'];

    public function pesertas(): HasMany { return $this->hasMany(Peserta::class); }
    public function pembimbings(): HasMany { return $this->hasMany(Pembimbing::class); }
}
