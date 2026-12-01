<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], ['password' => 'kata sandi']);

        $kredensial['email'] = strtolower($kredensial['email']);

        if (! Auth::attempt($kredensial, $request->boolean('ingat'))) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        $request->session()->regenerate();
        $user = $request->user();

        if ($user->role === 'peserta' && $user->peserta?->status !== 'terverifikasi') {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun Anda belum aktif atau pendaftaran tidak diverifikasi.']);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        // Hanya kembali ke halaman tujuan sebelumnya bila sesuai peran; selain itu ke dasbor masing-masing.
        $beranda = $user->isAdmin() ? route('admin.dashboard') : route('peserta.dashboard');
        $tujuan = (string) $request->session()->pull('url.intended', '');
        $awalan = $user->isAdmin() ? url('/admin') : url('/peserta');

        return redirect(str_starts_with($tujuan, $awalan) ? $tujuan : $beranda);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar.');
    }
}
