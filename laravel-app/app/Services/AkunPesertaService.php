<?php

namespace App\Services;

use App\Mail\AkunPesertaMail;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AkunPesertaService
{
    /**
     * Membuat (atau mengaktifkan ulang) akun login peserta.
     * Mengembalikan kata sandi awal dalam bentuk teks biasa — hanya ditampilkan sekali kepada admin.
     */
    public function aktifkan(Peserta $peserta): string
    {
        $sandi = $this->sandiAcak();

        DB::transaction(function () use ($peserta, $sandi) {
            $user = $peserta->user ?? User::where('email', $peserta->email)->first();

            if ($user && $user->isAdmin()) {
                abort(422, 'Email peserta sama dengan email akun admin.');
            }

            $user ??= new User(['role' => 'peserta']);
            $user->fill([
                'name' => $peserta->nama,
                'email' => $peserta->email,
                'password' => $sandi,
                'role' => 'peserta',
                'must_change_password' => true,
            ])->save();

            $peserta->update([
                'user_id' => $user->id,
                'status' => 'terverifikasi',
                'diverifikasi_at' => $peserta->diverifikasi_at ?? now(),
            ]);
        });

        if (config('plp.kirim_email_akun')) {
            try {
                Mail::to($peserta->email)->send(new AkunPesertaMail($peserta, $sandi));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email akun peserta: '.$e->getMessage());
            }
        }

        return $sandi;
    }

    private function sandiAcak(): string
    {
        // Tanpa karakter yang mirip (0/O, 1/l/I) agar mudah diketik peserta.
        $karakter = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $sandi = '';
        for ($i = 0; $i < 10; $i++) {
            $sandi .= $karakter[random_int(0, strlen($karakter) - 1)];
        }
        return $sandi;
    }
}
