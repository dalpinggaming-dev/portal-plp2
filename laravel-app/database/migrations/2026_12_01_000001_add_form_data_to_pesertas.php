<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesertas', function (Blueprint $table) {
            $table->string('sekolah_pilihan')->nullable()->after('semester');
            $table->text('alamat')->nullable()->after('sekolah_pilihan');
            $table->json('data_form')->nullable()->after('catatan');
        });
    }

    public function down(): void
    {
        Schema::table('pesertas', function (Blueprint $table) {
            $table->dropColumn(['sekolah_pilihan', 'alamat', 'data_form']);
        });
    }
};
