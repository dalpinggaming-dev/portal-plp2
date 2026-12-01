<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sertifikat_pembimbings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembimbing_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nomor');
            $table->date('tanggal_terbit');
            $table->string('path')->nullable();
            $table->string('url_verifikasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikat_pembimbings');
    }
};
