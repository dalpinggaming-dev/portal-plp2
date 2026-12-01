<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sekolah_mitras', function (Blueprint $table) {
            $table->string('jenjang', 10)->nullable()->after('nama');
        });

        // DPL ditetapkan per sekolah (2 DPL per sekolah; satu DPL boleh di beberapa sekolah)
        Schema::create('dpl_sekolah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_mitra_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pembimbing_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->unique(['sekolah_mitra_id', 'pembimbing_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dpl_sekolah');
        Schema::table('sekolah_mitras', function (Blueprint $table) {
            $table->dropColumn('jenjang');
        });
    }
};
