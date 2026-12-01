<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pembimbing extends Model
{
    protected $table = 'pembimbings';
    protected $fillable = ['nama', 'nip', 'peran', 'sekolah_mitra_id', 'no_hp'];

    public const PERAN = ['dpl' => 'Dosen Pembimbing Lapangan', 'guru_pamong' => 'Guru Pamong'];

    public function sekolahMitra(): BelongsTo { return $this->belongsTo(SekolahMitra::class); }
    public function sekolahDpl(): BelongsToMany { return $this->belongsToMany(SekolahMitra::class, 'dpl_sekolah')->withTimestamps(); }
    public function sertifikat(): HasOne { return $this->hasOne(SertifikatPembimbing::class); }
}
