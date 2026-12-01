<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SertifikatPembimbing extends Model
{
    protected $table = 'sertifikat_pembimbings';
    protected $fillable = ['pembimbing_id', 'nomor', 'tanggal_terbit', 'path', 'url_verifikasi'];
    protected $casts = ['tanggal_terbit' => 'date'];

    public function pembimbing(): BelongsTo { return $this->belongsTo(Pembimbing::class); }
}
