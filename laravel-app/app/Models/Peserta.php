<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Peserta extends Model
{
    protected $table = 'pesertas';

    protected $fillable = [
        'user_id', 'nim', 'nama', 'email', 'no_hp', 'prodi', 'semester', 'ipk', 'jenis_kelamin', 'sekolah_pilihan', 'alamat', 'foto_path', 'status', 'catatan', 'data_form',
        'sekolah_mitra_id', 'dpl_id', 'guru_pamong_id', 'sumber', 'diverifikasi_at',
    ];

    protected $casts = ['diverifikasi_at' => 'datetime', 'data_form' => 'array'];

    public const JENIS_KELAMIN = ['Laki-laki', 'Perempuan'];

    public const STATUS = ['menunggu' => 'Menunggu Verifikasi', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function sekolahMitra(): BelongsTo { return $this->belongsTo(SekolahMitra::class); }
    public function dpl(): BelongsTo { return $this->belongsTo(Pembimbing::class, 'dpl_id'); }
    public function guruPamong(): BelongsTo { return $this->belongsTo(Pembimbing::class, 'guru_pamong_id'); }
    public function berkas(): HasMany { return $this->hasMany(Berkas::class)->latest(); }
    public function sertifikat(): HasOne { return $this->hasOne(Sertifikat::class); }

    public function statusLabel(): string { return self::STATUS[$this->status] ?? $this->status; }
}
