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
    public function aktifkan(Peserta $peserta, ?string $sandiManual = null): string
    {
        $sandi = $sandiManual ?: $this->sandiAcak();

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
                'sandi_awal' => $sandi,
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

    /** Teks info akun siap kirim (WhatsApp/email). */
    public static function teksInfo(Peserta $peserta, string $sandi): string
    {
        return "Yth. {$peserta->nama},\nAkun Sistem PLP-II FKIP Unkhair Anda:\n"
            ."Alamat: ".route('login')."\nEmail: {$peserta->email}\nKata sandi awal: {$sandi}\n"
            ."Silakan ganti kata sandi saat pertama masuk. Terima kasih.\n- UPT PPL FKIP Unkhair";
    }

    /** Tautan WhatsApp ke nomor peserta (08xx -> 628xx), atau null bila nomor tidak ada. */
    public static function tautanWa(Peserta $peserta, string $sandi): ?string
    {
        $no = preg_replace('/\D+/', '', (string) $peserta->no_hp);
        if ($no === '') return null;
        if (str_starts_with($no, '0')) $no = '62'.substr($no, 1);
        return 'https://wa.me/'.$no.'?text='.rawurlencode(self::teksInfo($peserta, $sandi));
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
