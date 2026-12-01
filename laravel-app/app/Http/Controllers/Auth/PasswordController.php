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
        ], [], ['sandi_lama' => 'kata sandi lama', 'password' => 'kata sandi baru']);

        $user = $request->user();
        $user->forceFill(['password' => $request->password, 'sandi_awal' => null, 'must_change_password' => false])->save();

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'peserta.dashboard')
            ->with('success', 'Kata sandi berhasil diganti.');
    }
}
