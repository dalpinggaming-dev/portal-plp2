<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembimbings', function (Blueprint $table) {
            // dpl, guru_pamong, kepala_sekolah, wakasek
            $table->string('peran', 20)->change();
            $table->string('pangkat_gol', 100)->nullable()->after('nip');
            $table->string('nik', 30)->nullable()->after('pangkat_gol');
            $table->string('npwp', 30)->nullable()->after('nik');
        });
    }

    public function down(): void
    {
        Schema::table('pembimbings', function (Blueprint $table) {
            $table->dropColumn(['pangkat_gol', 'nik', 'npwp']);
        });
    }
};
