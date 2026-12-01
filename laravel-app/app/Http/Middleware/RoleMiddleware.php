<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }
        if ($request->user()->role !== $role) {
            // Arahkan ke dasbor sesuai peran, bukan halaman 403.
            return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'peserta.dashboard')
                ->with('warning', 'Halaman tersebut bukan untuk akun Anda. Anda diarahkan ke dasbor Anda.');
        }

        // Peserta yang statusnya dibatalkan/ditolak setelah login langsung dikeluarkan.
        if ($role === 'peserta' && $request->user()->peserta?->status !== 'terverifikasi') {
            auth()->logout();
            $request->session()->invalidate();
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda tidak aktif. Hubungi admin UPT PPL.']);
        }

        return $next($request);
    }
}
