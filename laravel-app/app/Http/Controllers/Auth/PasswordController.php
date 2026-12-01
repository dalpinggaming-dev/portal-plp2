<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.password');
    }

    public function update(Request $request)
    {
        $request->validate([
            'sandi_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:sandi_lama', Password::min(8)->letters()->numbers()],
        ], [
            'sandi_lama.required' => 'Kata sandi lama/awal wajib diisi.',
            'sandi_lama.current_password' => 'Kata sandi lama/awal tidak sesuai dengan akun '.$request->user()->email.'.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Ulangan kata sandi baru tidak sama.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.letters' => 'Kata sandi baru harus mengandung huruf.',
            'password.numbers' => 'Kata sandi baru harus mengandung angka.',
        ], ['sandi_lama' => 'kata sandi lama', 'password' => 'kata sandi baru']);

        $user = $request->user();
        $user->forceFill(['password' => $request->password, 'sandi_awal' => null, 'must_change_password' => false])->save();

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'peserta.dashboard')
            ->with('success', 'Kata sandi berhasil diganti.');
    }
}
