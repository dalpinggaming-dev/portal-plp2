<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Berkas extends Model
{
    protected $table = 'berkas';
    protected $fillable = ['peserta_id', 'jenis', 'judul', 'path', 'nama_asli', 'ukuran', 'status', 'catatan'];

    public const JENIS = ['persyaratan' => 'Dokumen Persyaratan', 'logbook' => 'Logbook', 'laporan' => 'Laporan Akhir', 'lainnya' => 'Lainnya'];
    public const STATUS = ['diunggah' => 'Diunggah', 'diterima' => 'Diterima', 'revisi' => 'Perlu Revisi'];

    public function peserta(): BelongsTo { return $this->belongsTo(Peserta::class); }
}
