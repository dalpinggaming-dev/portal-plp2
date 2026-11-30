<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sertifikat extends Model
{
    protected $table = 'sertifikats';
    protected $fillable = ['peserta_id', 'nomor', 'tanggal_terbit', 'path', 'url_verifikasi'];
    protected $casts = ['tanggal_terbit' => 'date'];

    public function peserta(): BelongsTo { return $this->belongsTo(Peserta::class); }
}
