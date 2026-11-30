<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Membuat akun admin dari ADMIN_EMAIL dan ADMIN_PASSWORD di .env.
     * Jika ADMIN_PASSWORD kosong, kata sandi acak dibuat dan ditampilkan sekali di terminal.
     */
    public function run(): void
    {
        $email = strtolower((string) env('ADMIN_EMAIL'));
        if ($email === '') {
            $this->command?->error('ADMIN_EMAIL belum diisi di file .env.');
            return;
        }

        $sandi = (string) env('ADMIN_PASSWORD');
        $acak = $sandi === '';
        if ($acak) $sandi = Str::password(12, symbols: false);

        User::updateOrCreate(['email' => $email], [
            'name' => env('ADMIN_NAME', 'Admin UPT PPL FKIP'),
            'password' => $sandi,
            'role' => 'admin',
            'must_change_password' => true,
        ]);

        $this->command?->info("Akun admin siap: $email");
        if ($acak) $this->command?->warn("Kata sandi awal: $sandi  (wajib diganti saat login pertama)");
    }
}
