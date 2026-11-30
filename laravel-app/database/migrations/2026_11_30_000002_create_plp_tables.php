<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sekolah_mitras', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('wilayah')->nullable();
            $table->string('alamat')->nullable();
            $table->unsignedInteger('kuota')->default(0);
            $table->timestamps();
        });

        Schema::create('pembimbings', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('nip')->nullable();
            $table->enum('peran', ['dpl', 'guru_pamong']);
            $table->foreignId('sekolah_mitra_id')->nullable()->constrained()->nullOnDelete();
            $table->string('no_hp', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('pesertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nim', 30)->unique();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('no_hp', 30)->nullable();
            $table->string('prodi')->nullable();
            $table->string('semester', 10)->nullable();
            $table->enum('status', ['menunggu', 'terverifikasi', 'ditolak'])->default('menunggu');
            $table->text('catatan')->nullable();
            $table->foreignId('sekolah_mitra_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('dpl_id')->nullable()->constrained('pembimbings')->nullOnDelete();
            $table->foreignId('guru_pamong_id')->nullable()->constrained('pembimbings')->nullOnDelete();
            $table->string('sumber', 20)->default('google_form');
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();
        });

        Schema::create('berkas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained()->cascadeOnDelete();
            $table->enum('jenis', ['persyaratan', 'logbook', 'laporan', 'lainnya']);
            $table->string('judul');
            $table->string('path');
            $table->string('nama_asli');
            $table->unsignedBigInteger('ukuran')->default(0);
            $table->enum('status', ['diunggah', 'diterima', 'revisi'])->default('diunggah');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('sertifikats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nomor');
            $table->date('tanggal_terbit');
            $table->string('path')->nullable();
            $table->string('url_verifikasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikats');
        Schema::dropIfExists('berkas');
        Schema::dropIfExists('pesertas');
        Schema::dropIfExists('pembimbings');
        Schema::dropIfExists('sekolah_mitras');
    }
};
